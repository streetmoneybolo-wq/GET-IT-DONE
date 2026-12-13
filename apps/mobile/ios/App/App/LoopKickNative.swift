import Foundation
import Capacitor
import PushToTalk
import AVFoundation
import WatchConnectivity

/* LoopKickNative: the native side of Loop-Kick inside the StockMarketLoop app.
 *
 *  - The open line: one Push to Talk channel per group the member listens to. iOS keeps the channel alive while the app is
 *    locked or in a pocket, shows the system talk button and the speaker's name, and wakes us with a "pushtotalk" push
 *    (sent by the platform's /v1/app/push/ptt when a mic holder keys up on the site). Audio itself rides LineAudio.swift.
 *  - The watch: WatchConnectivity carries the line state, the alert feed and the Pulse beat to the Loop-Kick watch app, and
 *    carries hold-to-talk from the wrist back here.
 *  - The page: window.smlNativeApp (mu-plugins/sml-native-app.php) registers the PTT token and reports talk/end through
 *    WordPress as the member; this plugin only emits events and takes orders.
 *
 *  Built on Codemagic; not compiled on the machine this was written on. Keep the JS contract in sync with sml-native-app.php. */

@objc(LoopKickNativePlugin)
public class LoopKickNativePlugin: CAPPlugin, CAPBridgedPlugin {
    public let identifier = "LoopKickNativePlugin"
    public let jsName = "LoopKickNative"
    public let pluginMethods: [CAPPluginMethod] = [
        CAPPluginMethod(name: "ready", returnType: CAPPluginReturnPromise),
        CAPPluginMethod(name: "joinLine", returnType: CAPPluginReturnPromise),
        CAPPluginMethod(name: "leaveLine", returnType: CAPPluginReturnPromise),
        CAPPluginMethod(name: "setMic", returnType: CAPPluginReturnPromise),
        CAPPluginMethod(name: "setSession", returnType: CAPPluginReturnPromise),
        CAPPluginMethod(name: "pulseState", returnType: CAPPluginReturnPromise),
        CAPPluginMethod(name: "feed", returnType: CAPPluginReturnPromise),
        CAPPluginMethod(name: "status", returnType: CAPPluginReturnPromise)
    ]

    private let line = LineController.shared
    private let watch = WatchBridge.shared

    override public func load() {
        line.onEvent = { [weak self] name, data in self?.notifyListeners(name, data: data) }
        watch.onTalk = { [weak self] groupId, on in
            // hold-to-talk from the wrist: key the phone's channel; the site learns of it through the lineTalk event
            if on { self?.line.beginTransmit(groupId: groupId) } else { self?.line.endTransmit() }
        }
        watch.activate()
        line.start()
    }

    /// The page says the bridge is ready (and whether a member is signed in). We hand back the PTT token if we already hold one.
    @objc func ready(_ call: CAPPluginCall) {
        line.signedIn = call.getBool("signedIn") ?? false
        if let token = line.pttTokenHex { notifyListeners("pttToken", data: ["token": token]) }
        call.resolve(["ok": true, "ptt": line.channelManagerReady])
    }

    /// Join (or update) the open line of one group: name and image appear in the system PTT UI.
    @objc func joinLine(_ call: CAPPluginCall) {
        guard let groupId = call.getInt("groupId"), groupId > 0 else { call.reject("groupId required"); return }
        let name = call.getString("name") ?? "StockMarketLoop"
        let image = call.getString("image")
        line.join(groupId: groupId, name: name, imageURL: image) { ok, err in
            if ok { call.resolve(["ok": true]) } else { call.reject(err ?? "join_failed") }
        }
    }

    @objc func leaveLine(_ call: CAPPluginCall) {
        let groupId = call.getInt("groupId") ?? 0
        line.leave(groupId: groupId) { call.resolve(["ok": true]) }
    }

    /// Whether this member holds the mic in a group (the site decides; the plugin only shows or hides the talk button).
    @objc func setMic(_ call: CAPPluginCall) {
        guard let groupId = call.getInt("groupId") else { call.reject("groupId required"); return }
        line.setMic(groupId: groupId, allowed: call.getBool("allowed") ?? false)
        call.resolve(["ok": true])
    }

    /// The LOOP-KICK session token and the voice server origin the page already knows; the audio client speaks the same protocol.
    @objc func setSession(_ call: CAPPluginCall) {
        line.audioSession(origin: call.getString("origin") ?? "", token: call.getString("token") ?? "", clientId: call.getString("clientId") ?? "")
        call.resolve(["ok": true])
    }

    /// The Pulse beat for the watch and the Live Activity: forwarded as-is from the push payload the page or the app received.
    @objc func pulseState(_ call: CAPPluginCall) {
        let payload = call.options as? [String: Any] ?? [:]
        watch.sendPulse(payload)
        PulseActivity.shared.update(from: payload)
        call.resolve(["ok": true])
    }

    /// The member's alert feed (the page fetches it; the watch shows it).
    @objc func feed(_ call: CAPPluginCall) {
        let items = call.getArray("items") as? [[String: Any]] ?? []
        watch.sendFeed(items)
        call.resolve(["ok": true, "count": items.count])
    }

    @objc func status(_ call: CAPPluginCall) {
        call.resolve(["ok": true, "ptt": line.channelManagerReady, "joined": line.joinedGroups, "talking": line.talkingGroup ?? 0,
                      "watchPaired": watch.paired, "watchReachable": watch.reachable, "pttToken": line.pttTokenHex ?? ""])
    }
}

// MARK: - The open line (Push to Talk)

final class LineController: NSObject, PTChannelManagerDelegate, PTChannelRestorationDelegate {
    static let shared = LineController()
    var onEvent: ((String, [String: Any]) -> Void)?
    var signedIn = false
    private(set) var channelManagerReady = false
    private(set) var pttTokenHex: String?
    private(set) var joinedGroups: [Int] = []
    private(set) var talkingGroup: Int?
    private var manager: PTChannelManager?
    private var descriptors: [Int: PTChannelDescriptor] = [:]
    private var micAllowed: Set<Int> = []
    private var pendingJoin: [Int: (Bool, String?) -> Void] = [:]
    private let audio = LineAudio.shared

    func start() {
        guard manager == nil else { return }
        Task {
            do {
                let m = try await PTChannelManager.channelManager(delegate: self, restorationDelegate: self)
                await MainActor.run { self.manager = m; self.channelManagerReady = true }
                self.emit("ready", ["ptt": true])
            } catch {
                self.channelManagerReady = false
                self.emit("ready", ["ptt": false, "error": String(describing: error)])
            }
        }
    }

    /// One PTT channel per group. iOS allows one active channel at a time, so joining a second group replaces the first; the
    /// site keeps the member's full list and re-joins the group they are looking at.
    func join(groupId: Int, name: String, imageURL: String?, completion: @escaping (Bool, String?) -> Void) {
        guard let manager = manager else { completion(false, "ptt_unavailable"); return }
        let uuid = Self.uuid(for: groupId)
        let descriptor = PTChannelDescriptor(name: name, image: Self.image(from: imageURL))
        descriptors[groupId] = descriptor
        pendingJoin[groupId] = completion
        if let current = joinedGroups.first, current != groupId { manager.leaveChannel(channelUUID: Self.uuid(for: current)) }
        manager.requestJoinChannel(channelUUID: uuid, descriptor: descriptor)
    }

    func leave(groupId: Int, completion: @escaping () -> Void) {
        guard let manager = manager else { completion(); return }
        let ids = groupId > 0 ? [groupId] : joinedGroups
        for g in ids { manager.leaveChannel(channelUUID: Self.uuid(for: g)) }
        completion()
    }

    func setMic(groupId: Int, allowed: Bool) {
        if allowed { micAllowed.insert(groupId) } else { micAllowed.remove(groupId) }
        if let manager = manager, joinedGroups.contains(groupId) {
            manager.setTransmissionMode(allowed ? .halfDuplex : .listenOnly, channelUUID: Self.uuid(for: groupId))
        }
    }

    func audioSession(origin: String, token: String, clientId: String) { audio.configure(origin: origin, token: token, clientId: clientId) }

    /// Hold-to-talk began (from the system UI, the watch or the page): iOS gives us the audio session, the audio client opens the mic.
    func beginTransmit(groupId: Int) {
        guard let manager = manager, joinedGroups.contains(groupId), micAllowed.contains(groupId) else { return }
        manager.requestBeginTransmitting(channelUUID: Self.uuid(for: groupId))
    }
    func endTransmit() {
        guard let manager = manager, let g = talkingGroup else { return }
        manager.stopTransmitting(channelUUID: Self.uuid(for: g))
    }

    // MARK: PTChannelManagerDelegate

    func channelManager(_ channelManager: PTChannelManager, didJoinChannel channelUUID: UUID, reason: PTChannelJoinReason) {
        let g = Self.groupId(for: channelUUID)
        if !joinedGroups.contains(g) { joinedGroups.append(g) }
        channelManager.setTransmissionMode(micAllowed.contains(g) ? .halfDuplex : .listenOnly, channelUUID: channelUUID)
        channelManager.setServiceStatus(.ready, channelUUID: channelUUID)
        pendingJoin.removeValue(forKey: g)?(true, nil)
        audio.listen(groupId: g)
        emit("lineJoined", ["groupId": g])
        WatchBridge.shared.sendLine(groupId: g, speaker: nil, talking: false, joined: true)
    }

    func channelManager(_ channelManager: PTChannelManager, didLeaveChannel channelUUID: UUID, reason: PTChannelLeaveReason) {
        let g = Self.groupId(for: channelUUID)
        joinedGroups.removeAll { $0 == g }
        audio.stop(groupId: g)
        emit("lineLeft", ["groupId": g])
        WatchBridge.shared.sendLine(groupId: g, speaker: nil, talking: false, joined: false)
    }

    func channelManager(_ channelManager: PTChannelManager, failedToJoinChannel channelUUID: UUID, error: Error) {
        let g = Self.groupId(for: channelUUID)
        pendingJoin.removeValue(forKey: g)?(false, String(describing: error))
        emit("lineError", ["groupId": g, "error": String(describing: error)])
    }

    func channelManager(_ channelManager: PTChannelManager, receivedEphemeralPushToken pushToken: Data) {
        pttTokenHex = pushToken.map { String(format: "%02x", $0) }.joined()
        emit("pttToken", ["token": pttTokenHex ?? ""])
    }

    /// The platform's pushtotalk push: who keyed up (or released) in which group. Returning the speaker shows them in the system UI.
    func incomingPushResult(channelManager: PTChannelManager, channelUUID: UUID, pushPayload: [String: Any]) -> PTPushResult {
        let action = (pushPayload["action"] as? String) ?? "talk"
        let g = Self.groupId(for: channelUUID)
        if action == "end" {
            // the platform does not send "end" pushes (the audio signal clears the speaker); if one arrives, keep the channel and clear right after
            WatchBridge.shared.sendLine(groupId: g, speaker: nil, talking: false, joined: true)
            let who = (pushPayload["speakerName"] as? String).flatMap { $0.isEmpty ? nil : $0 } ?? "Analyst"
            DispatchQueue.main.asyncAfter(deadline: .now() + 0.5) { channelManager.setActiveRemoteParticipant(nil, channelUUID: channelUUID) }
            return .activeRemoteParticipant(PTParticipant(name: who, image: nil))
        }
        let name = (pushPayload["speakerName"] as? String).flatMap { $0.isEmpty ? nil : $0 } ?? "Analyst"
        let image = Self.image(from: pushPayload["speakerImage"] as? String)
        audio.listen(groupId: g) // make sure the audio path is up before the voice arrives
        WatchBridge.shared.sendLine(groupId: g, speaker: name, talking: true, joined: true)
        emit("lineIncoming", ["groupId": g, "speaker": name])
        return .activeRemoteParticipant(PTParticipant(name: name, image: image))
    }

    func channelManager(_ channelManager: PTChannelManager, didBeginTransmittingFrom source: PTChannelTransmitRequestSource) {
        // iOS granted the mic. The page tells WordPress, WordPress wakes the listeners; the audio client sends the voice.
        guard let g = joinedGroups.first else { return }
        talkingGroup = g
        audio.talk(groupId: g, on: true)
        emit("lineTalk", ["groupId": g, "channelId": 0, "action": "talk", "source": Self.sourceName(source)])
        WatchBridge.shared.sendLine(groupId: g, speaker: "You", talking: true, joined: true)
    }

    func channelManager(_ channelManager: PTChannelManager, didEndTransmittingFrom source: PTChannelTransmitRequestSource) {
        let g = talkingGroup ?? joinedGroups.first ?? 0
        talkingGroup = nil
        audio.talk(groupId: g, on: false)
        emit("lineTalk", ["groupId": g, "channelId": 0, "action": "end", "source": Self.sourceName(source)])
        WatchBridge.shared.sendLine(groupId: g, speaker: nil, talking: false, joined: true)
    }

    func channelManager(_ channelManager: PTChannelManager, didActivate audioSession: AVAudioSession) { audio.sessionActive(true) }
    func channelManager(_ channelManager: PTChannelManager, didDeactivate audioSession: AVAudioSession) { audio.sessionActive(false) }

    // MARK: PTChannelRestorationDelegate (iOS relaunched us into a channel we were in)
    func channelDescriptor(restoredChannelUUID channelUUID: UUID) -> PTChannelDescriptor {
        let g = Self.groupId(for: channelUUID)
        return descriptors[g] ?? PTChannelDescriptor(name: "StockMarketLoop", image: nil)
    }

    // MARK: helpers
    private func emit(_ name: String, _ data: [String: Any]) { DispatchQueue.main.async { self.onEvent?(name, data) } }
    private static func sourceName(_ s: PTChannelTransmitRequestSource) -> String {
        switch s { case .programmaticRequest: return "app"; case .userRequest: return "system"; case .audioAccessory: return "accessory"; @unknown default: return "other" }
    }
    /// Group ids become stable UUIDs so a restored channel maps back to its group.
    static func uuid(for groupId: Int) -> UUID {
        UUID(uuidString: String(format: "5a110000-0000-4000-8000-%012d", groupId)) ?? UUID()
    }
    static func groupId(for uuid: UUID) -> Int { Int(uuid.uuidString.suffix(12)) ?? 0 }
    static func image(from url: String?) -> UIImage? {
        guard let s = url, let u = URL(string: s), u.scheme == "https", let d = try? Data(contentsOf: u), let img = UIImage(data: d) else { return nil }
        return img
    }
}

// MARK: - Watch bridge

final class WatchBridge: NSObject, WCSessionDelegate {
    static let shared = WatchBridge()
    var onTalk: ((Int, Bool) -> Void)?
    var paired: Bool { WCSession.isSupported() && WCSession.default.isPaired }
    var reachable: Bool { WCSession.isSupported() && WCSession.default.isReachable }

    func activate() {
        guard WCSession.isSupported() else { return }
        WCSession.default.delegate = self
        WCSession.default.activate()
    }
    func sendLine(groupId: Int, speaker: String?, talking: Bool, joined: Bool) {
        push(["kind": "line", "groupId": groupId, "speaker": speaker ?? "", "talking": talking, "joined": joined, "at": Date().timeIntervalSince1970])
    }
    func sendPulse(_ payload: [String: Any]) {
        var p = payload; p["kind"] = "pulse"; p["at"] = Date().timeIntervalSince1970
        push(p)
    }
    func sendFeed(_ items: [[String: Any]]) {
        guard WCSession.isSupported() else { return }
        try? WCSession.default.updateApplicationContext(["kind": "feed", "items": Array(items.prefix(40)), "at": Date().timeIntervalSince1970])
    }
    private func push(_ message: [String: Any]) {
        guard WCSession.isSupported() else { return }
        let s = WCSession.default
        if s.isReachable { s.sendMessage(message, replyHandler: nil, errorHandler: nil) }
        else { s.transferUserInfo(message) } // queued until the watch wakes; the beat is still right when it arrives
    }

    func session(_ session: WCSession, activationDidCompleteWith activationState: WCSessionActivationState, error: Error?) {}
    func sessionDidBecomeInactive(_ session: WCSession) {}
    func sessionDidDeactivate(_ session: WCSession) { session.activate() }
    func session(_ session: WCSession, didReceiveMessage message: [String: Any]) {
        if (message["kind"] as? String) == "talk", let g = message["groupId"] as? Int { onTalk?(g, (message["on"] as? Bool) ?? false) }
    }
}
