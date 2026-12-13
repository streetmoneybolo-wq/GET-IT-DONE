import Foundation
import AVFoundation
import WebRTC

/* LineAudio: the voice of the open line, natively. Speaks the exact protocol of js/chirp-live.js against the LOOP-KICK
 * voice service (Render): POST join {group, mode, client} -> {self, id, members}; GET poll?group&wait=1&client (long poll)
 * -> {signals[{from, type, payload}], members}; POST signal {group, to, type, payload, client}; POST leave; GET /api/ice.
 * Bearer = the member's LOOP-KICK session token (the page hands it over through LoopKickNative.setSession).
 *
 * A listener answers every speaker's offer and plays the remote track. A mic holder keeps one send-only connection per
 * member and swaps the microphone track in while the Push to Talk framework says we are transmitting. The audio session
 * itself is owned by Push to Talk (didActivate / didDeactivate); we only start and stop tracks inside it. */

final class LineAudio: NSObject {
    static let shared = LineAudio()

    private struct Peer { let pc: RTCPeerConnection; let outbound: Bool; var sender: RTCRtpSender?; var pending: [RTCIceCandidate] = [] }
    private struct Member: Decodable { let key: String; let id: Int?; let mode: String?; let talking: Double?; let channel: Int? }

    private var origin = "https://stockmarketloop-loop-kick.onrender.com"
    private var token = ""
    private var client = UUID().uuidString.lowercased().replacingOccurrences(of: "-", with: "").prefix(10).description
    private var factory: RTCPeerConnectionFactory?
    private var ice: RTCConfiguration?
    private var iceAt: Date = .distantPast
    private var groupId = 0
    private var mode = "listener"
    private var selfKey = ""
    private var joined = false
    private var polling = false
    private var peers: [String: Peer] = [:]
    private var members: [Member] = []
    private var micTrack: RTCAudioTrack?
    private var micSource: RTCAudioSource?
    private var talking = false
    private let queue = DispatchQueue(label: "com.stockmarketloop.line.audio")
    var onSpeaker: ((String?, Int) -> Void)? // who is talking (by member key) in which group, nil when silent

    func configure(origin: String, token: String, clientId: String) {
        if !origin.isEmpty, let u = URL(string: origin), u.scheme == "https" { self.origin = origin.trimmingCharacters(in: CharacterSet(charactersIn: "/")) }
        if !token.isEmpty { self.token = token }
        if !clientId.isEmpty { self.client = clientId }
    }

    // MARK: lifecycle

    /// Join as a listener (or keep the join) for a group whose Push to Talk channel is active.
    func listen(groupId: Int) {
        queue.async { if self.joined && self.groupId == groupId { return }; self.leaveAll(); self.groupId = groupId; self.mode = "listener"; self.join() }
    }
    /// The member keyed up (iOS granted the mic): become a speaker to the room and put the microphone on every connection.
    func talk(groupId: Int, on: Bool) {
        queue.async {
            if on {
                if !(self.joined && self.groupId == groupId && self.mode == "speaker") { self.leaveAll(); self.groupId = groupId; self.mode = "speaker"; self.join() }
                self.talking = true
                self.ensureMic()
                for (key, p) in self.peers where p.outbound { p.sender?.track = self.micTrack; _ = key }
                self.signal(to: "0", type: "talk", payload: ["on": true, "channel": 0])
            } else {
                self.talking = false
                for (_, p) in self.peers where p.outbound { p.sender?.track = nil }
                if self.joined { self.signal(to: "0", type: "talk", payload: ["on": false]) }
            }
        }
    }
    func stop(groupId: Int) { queue.async { if self.groupId == groupId { self.leaveAll() } } }
    func sessionActive(_ active: Bool) {
        // Push to Talk owns the AVAudioSession; WebRTC must not fight it
        RTCAudioSession.sharedInstance().lockForConfiguration()
        RTCAudioSession.sharedInstance().useManualAudio = true
        RTCAudioSession.sharedInstance().isAudioEnabled = active
        RTCAudioSession.sharedInstance().unlockForConfiguration()
    }

    // MARK: room

    private func join() {
        guard !token.isEmpty, groupId > 0 else { return }
        post("join", ["group": groupId, "mode": mode]) { [weak self] json in
            guard let self = self, let j = json else { return }
            self.selfKey = (j["self"] as? String) ?? self.selfKey
            self.joined = true
            self.sync(j["members"])
            self.poll()
        }
    }
    private func leaveAll() {
        let was = joined, g = groupId
        joined = false; talking = false
        for (k, _) in peers { closePeer(k) }
        members = []
        if was { post("leave", ["group": g]) { _ in } }
    }
    private func poll() {
        guard joined, !polling else { return }
        polling = true
        var req = URLRequest(url: URL(string: "\(origin)/api/chirp-live/poll?group=\(groupId)&wait=1&client=\(client)")!)
        req.timeoutInterval = 40
        req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        URLSession.shared.dataTask(with: req) { [weak self] data, resp, _ in
            guard let self = self else { return }
            self.queue.async {
                self.polling = false
                guard self.joined else { return }
                let status = (resp as? HTTPURLResponse)?.statusCode ?? 0
                let j = data.flatMap { try? JSONSerialization.jsonObject(with: $0) as? [String: Any] }
                if status == 409 || (j?["rejoin"] as? Bool) == true { self.join(); return }
                if status != 200 { self.queue.asyncAfter(deadline: .now() + 2.5) { self.poll() }; return }
                for sig in (j?["signals"] as? [[String: Any]]) ?? [] { self.handle(sig) }
                self.sync(j?["members"])
                self.poll()
            }
        }.resume()
    }
    private func sync(_ raw: Any?) {
        guard let arr = raw as? [[String: Any]], let data = try? JSONSerialization.data(withJSONObject: arr), let list = try? JSONDecoder().decode([Member].self, from: data) else { return }
        members = list
        if mode == "speaker" { for m in members where m.key != selfKey && peers[m.key] == nil { offer(to: m.key) } }
        let alive = Set(members.map { $0.key })
        for k in peers.keys where !alive.contains(k) { closePeer(k) }
        let speaking = members.first { $0.key != selfKey && ($0.talking ?? 0) > 0 }
        onSpeaker?(speaking?.key, groupId)
    }

    // MARK: peers

    private func rtcFactory() -> RTCPeerConnectionFactory {
        if let f = factory { return f }
        RTCInitializeSSL()
        let f = RTCPeerConnectionFactory(encoderFactory: RTCDefaultVideoEncoderFactory(), decoderFactory: RTCDefaultVideoDecoderFactory())
        factory = f; return f
    }
    private func iceConfig(_ done: @escaping (RTCConfiguration) -> Void) {
        if let c = ice, Date().timeIntervalSince(iceAt) < 240 { done(c); return }
        var req = URLRequest(url: URL(string: "\(origin)/api/ice")!); req.cachePolicy = .reloadIgnoringLocalCacheData
        URLSession.shared.dataTask(with: req) { [weak self] data, _, _ in
            let cfg = RTCConfiguration(); cfg.sdpSemantics = .unifiedPlan
            var servers: [RTCIceServer] = [RTCIceServer(urlStrings: ["stun:stun.l.google.com:19302"])]
            if let d = data, let j = try? JSONSerialization.jsonObject(with: d) as? [String: Any], let list = j["iceServers"] as? [[String: Any]] {
                servers = list.compactMap { s in
                    let urls = (s["urls"] as? [String]) ?? (s["urls"] as? String).map { [$0] } ?? []
                    return urls.isEmpty ? nil : RTCIceServer(urlStrings: urls, username: s["username"] as? String, credential: s["credential"] as? String)
                }
                if servers.isEmpty { servers = [RTCIceServer(urlStrings: ["stun:stun.l.google.com:19302"])] }
            }
            cfg.iceServers = servers
            self?.queue.async { self?.ice = cfg; self?.iceAt = Date(); done(cfg) }
        }.resume()
    }
    private func newPeer(_ key: String, outbound: Bool, _ done: @escaping (Peer) -> Void) {
        iceConfig { cfg in
            let constraints = RTCMediaConstraints(mandatoryConstraints: nil, optionalConstraints: nil)
            guard let pc = self.rtcFactory().peerConnection(with: cfg, constraints: constraints, delegate: nil) else { return }
            pc.delegate = PeerDelegate.shared
            PeerDelegate.shared.register(pc: pc, key: key, owner: self)
            var peer = Peer(pc: pc, outbound: outbound)
            if outbound {
                let init = RTCRtpTransceiverInit(); init.direction = .sendOnly
                let tr = pc.addTransceiver(of: .audio, init: init)
                peer.sender = tr?.sender
                if let params = tr?.sender.parameters { params.encodings.first?.maxBitrateBps = 128_000; tr?.sender.parameters = params }
                if self.talking { self.ensureMic(); tr?.sender.track = self.micTrack }
            }
            self.peers[key] = peer
            done(peer)
        }
    }
    private func closePeer(_ key: String) { if let p = peers.removeValue(forKey: key) { p.pc.close() } }
    private func offer(to key: String) {
        guard peers[key] == nil else { return }
        newPeer(key, outbound: true) { peer in
            peer.pc.offer(for: RTCMediaConstraints(mandatoryConstraints: nil, optionalConstraints: nil)) { sdp, _ in
                guard let sdp = sdp else { return }
                peer.pc.setLocalDescription(sdp) { _ in self.queue.async { self.signal(to: key, type: "offer", payload: ["type": "offer", "sdp": sdp.sdp]) } }
            }
        }
    }
    private func handle(_ sig: [String: Any]) {
        let from = String(describing: sig["from"] ?? ""), type = (sig["type"] as? String) ?? "", pl = (sig["payload"] as? [String: Any]) ?? [:]
        switch type {
        case "offer":
            closePeer(from)
            newPeer(from, outbound: false) { peer in
                let remote = RTCSessionDescription(type: .offer, sdp: (pl["sdp"] as? String) ?? "")
                peer.pc.setRemoteDescription(remote) { _ in
                    peer.pc.answer(for: RTCMediaConstraints(mandatoryConstraints: nil, optionalConstraints: nil)) { sdp, _ in
                        guard let sdp = sdp else { return }
                        peer.pc.setLocalDescription(sdp) { _ in self.queue.async { self.flush(from); self.signal(to: from, type: "answer", payload: ["type": "answer", "sdp": sdp.sdp]) } }
                    }
                }
            }
        case "answer":
            if let p = peers[from], p.pc.signalingState == .haveLocalOffer {
                p.pc.setRemoteDescription(RTCSessionDescription(type: .answer, sdp: (pl["sdp"] as? String) ?? "")) { _ in self.queue.async { self.flush(from) } }
            }
        case "candidate":
            guard var p = peers[from], let c = pl["candidate"] as? String else { return }
            let cand = RTCIceCandidate(sdp: c, sdpMLineIndex: Int32((pl["sdpMLineIndex"] as? Int) ?? 0), sdpMid: pl["sdpMid"] as? String)
            if p.pc.remoteDescription != nil { p.pc.add(cand) { _ in } } else { p.pending.append(cand); peers[from] = p }
        case "talk":
            if let i = members.firstIndex(where: { $0.key == from }) {
                let on = (pl["on"] as? Bool) ?? false
                let m = members[i]
                members[i] = Member(key: m.key, id: m.id, mode: m.mode, talking: on ? Date().timeIntervalSince1970 * 1000 : 0, channel: (pl["channel"] as? Int) ?? m.channel)
            }
            let speaking = members.first { $0.key != selfKey && ($0.talking ?? 0) > 0 }
            onSpeaker?(speaking?.key, groupId)
        case "hangup": closePeer(from)
        default: break
        }
    }
    private func flush(_ key: String) { guard var p = peers[key] else { return }; let q = p.pending; p.pending = []; peers[key] = p; for c in q { p.pc.add(c) { _ in } } }
    fileprivate func sendCandidate(_ c: RTCIceCandidate, for key: String) {
        signal(to: key, type: "candidate", payload: ["candidate": c.sdp, "sdpMLineIndex": Int(c.sdpMLineIndex), "sdpMid": c.sdpMid ?? ""])
    }
    fileprivate func peerFailed(_ key: String) { let was = peers[key]?.outbound ?? false; closePeer(key); if was { offer(to: key) } }
    private func ensureMic() {
        guard micTrack == nil else { return }
        let f = rtcFactory()
        let src = f.audioSource(with: RTCMediaConstraints(mandatoryConstraints: ["googEchoCancellation": "true", "googNoiseSuppression": "true", "googAutoGainControl": "true"], optionalConstraints: nil))
        micSource = src; micTrack = f.audioTrack(with: src, trackId: "mic0")
    }

    // MARK: transport
    private func signal(to: String, type: String, payload: [String: Any]) { post("signal", ["group": groupId, "to": to == "0" ? 0 : to, "type": type, "payload": payload]) { _ in } }
    private func post(_ path: String, _ body: [String: Any], _ done: @escaping ([String: Any]?) -> Void) {
        var b = body; b["client"] = client
        var req = URLRequest(url: URL(string: "\(origin)/api/chirp-live/\(path)")!)
        req.httpMethod = "POST"; req.timeoutInterval = 15
        req.setValue("application/json", forHTTPHeaderField: "Content-Type")
        req.setValue("Bearer \(token)", forHTTPHeaderField: "Authorization")
        req.httpBody = try? JSONSerialization.data(withJSONObject: b)
        URLSession.shared.dataTask(with: req) { [weak self] data, resp, _ in
            let ok = ((resp as? HTTPURLResponse)?.statusCode ?? 0) == 200
            let j = data.flatMap { try? JSONSerialization.jsonObject(with: $0) as? [String: Any] }
            self?.queue.async { done(ok ? (j ?? [:]) : nil) }
        }.resume()
    }
}

/* One delegate for every peer connection: candidates go back through the owner's signal path, failures reconnect. */
private final class PeerDelegate: NSObject, RTCPeerConnectionDelegate {
    static let shared = PeerDelegate()
    private var keys: [ObjectIdentifier: (String, LineAudio)] = [:]
    func register(pc: RTCPeerConnection, key: String, owner: LineAudio) { keys[ObjectIdentifier(pc)] = (key, owner) }
    func peerConnection(_ pc: RTCPeerConnection, didGenerate candidate: RTCIceCandidate) { if let (k, o) = keys[ObjectIdentifier(pc)] { o.sendCandidate(candidate, for: k) } }
    func peerConnection(_ pc: RTCPeerConnection, didChange newState: RTCPeerConnectionState) { if newState == .failed, let (k, o) = keys[ObjectIdentifier(pc)] { o.peerFailed(k) } }
    func peerConnection(_ pc: RTCPeerConnection, didChange stateChanged: RTCSignalingState) {}
    func peerConnection(_ pc: RTCPeerConnection, didAdd stream: RTCMediaStream) {}
    func peerConnection(_ pc: RTCPeerConnection, didRemove stream: RTCMediaStream) {}
    func peerConnectionShouldNegotiate(_ pc: RTCPeerConnection) {}
    func peerConnection(_ pc: RTCPeerConnection, didChange newState: RTCIceConnectionState) {}
    func peerConnection(_ pc: RTCPeerConnection, didChange newState: RTCIceGatheringState) {}
    func peerConnection(_ pc: RTCPeerConnection, didRemove candidates: [RTCIceCandidate]) {}
    func peerConnection(_ pc: RTCPeerConnection, didOpen dataChannel: RTCDataChannel) {}
    func peerConnection(_ pc: RTCPeerConnection, didAdd rtpReceiver: RTCRtpReceiver, streams: [RTCMediaStream]) { (rtpReceiver.track as? RTCAudioTrack)?.isEnabled = true } // remote audio plays through the active session
}
