import Foundation
import Combine
import WatchConnectivity
import WatchKit

struct LineState: Equatable { var groupId = 0; var joined = false; var talking = false; var speaker = ""; var at = Date() }
struct PulseState: Identifiable, Equatable {
    var id: String { symbol }
    var symbol: String; var side: String; var danger: Double
    var phase: String; var beat: String; var bpm: Int
    var price: Double?; var toLine: Double?; var recovered: Double?; var burst: Bool; var at: Date
}
struct FeedItem: Identifiable, Equatable { var id: String; var title: String; var body: String; var kind: String; var at: Date }

/* The watch's one source of truth, fed by the phone. Pulse states drive the haptic engine; the line state drives the top tab. */
final class WatchStore: NSObject, ObservableObject, WCSessionDelegate {
    static let shared = WatchStore()
    @Published var line = LineState()
    @Published var pulses: [PulseState] = []
    @Published var feed: [FeedItem] = []
    @Published var phoneReachable = false
    @Published var pulseOn = true
    let haptics = PulseHaptics()

    func activate() {
        guard WCSession.isSupported() else { return }
        WCSession.default.delegate = self
        WCSession.default.activate()
        if let ctx = WCSession.default.receivedApplicationContext as [String: Any]?, !ctx.isEmpty { apply(ctx) }
    }

    /// Hold-to-talk from the wrist: the phone keys its Push to Talk channel; the audio rides the phone.
    func talk(groupId: Int, on: Bool) {
        guard WCSession.isSupported(), WCSession.default.isReachable else { WKInterfaceDevice.current().play(.failure); return }
        WCSession.default.sendMessage(["kind": "talk", "groupId": groupId, "on": on], replyHandler: nil, errorHandler: nil)
        WKInterfaceDevice.current().play(on ? .start : .stop)
    }

    func mute(symbol: String) {
        pulses.removeAll { $0.symbol == symbol }
        haptics.sync(pulses, enabled: pulseOn)
    }

    // MARK: incoming
    func session(_ session: WCSession, activationDidCompleteWith activationState: WCSessionActivationState, error: Error?) { DispatchQueue.main.async { self.phoneReachable = session.isReachable } }
    func sessionReachabilityDidChange(_ session: WCSession) { DispatchQueue.main.async { self.phoneReachable = session.isReachable } }
    func session(_ session: WCSession, didReceiveMessage message: [String: Any]) { DispatchQueue.main.async { self.apply(message) } }
    func session(_ session: WCSession, didReceiveUserInfo userInfo: [String: Any] = [:]) { DispatchQueue.main.async { self.apply(userInfo) } }
    func session(_ session: WCSession, didReceiveApplicationContext applicationContext: [String: Any]) { DispatchQueue.main.async { self.apply(applicationContext) } }

    private func apply(_ m: [String: Any]) {
        switch (m["kind"] as? String) ?? "" {
        case "line":
            let g = (m["groupId"] as? Int) ?? 0
            let talking = (m["talking"] as? Bool) ?? false
            let speaker = (m["speaker"] as? String) ?? ""
            let wasTalking = line.talking
            line = LineState(groupId: g, joined: (m["joined"] as? Bool) ?? false, talking: talking, speaker: speaker, at: Date())
            if talking && !wasTalking && speaker != "You" { WKInterfaceDevice.current().play(.notification) } // someone keyed up: one tap, then the voice
        case "pulse":
            let num = { (k: String) -> Double? in if let d = m[k] as? Double { return d }; if let s = m[k] as? String { return Double(s) }; return nil }
            guard let symbol = m["symbol"] as? String, !symbol.isEmpty else { return }
            let phase = (m["phase"] as? String) ?? "idle"
            let st = PulseState(symbol: symbol, side: (m["side"] as? String) ?? "long", danger: num("danger") ?? 0, phase: phase, beat: (m["beat"] as? String) ?? "idle", bpm: Int(num("bpm") ?? 0),
                                price: num("price"), toLine: num("toLine"), recovered: num("recovered"), burst: ((m["burst"] as? String) == "1") || ((m["burst"] as? Bool) == true), at: Date())
            pulses.removeAll { $0.symbol == symbol }
            if phase != "idle" { pulses.append(st) }
            pulses.sort { $0.bpm > $1.bpm }
            if st.burst { haptics.burst() }
            haptics.sync(pulses, enabled: pulseOn)
        case "feed":
            let items = (m["items"] as? [[String: Any]]) ?? []
            feed = items.prefix(40).enumerated().map { i, it in
                FeedItem(id: (it["id"] as? String) ?? String(i), title: (it["title"] as? String) ?? "", body: (it["body"] as? String) ?? "", kind: (it["kind"] as? String) ?? "alert",
                         at: Date(timeIntervalSince1970: (it["at"] as? Double) ?? Date().timeIntervalSince1970))
            }
        default: break
        }
    }
}
