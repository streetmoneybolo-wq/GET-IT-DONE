import Foundation
#if canImport(ActivityKit)
import ActivityKit
#endif

/* Pulse on the Lock Screen and in the Dynamic Island: one Live Activity per symbol while it is pulsing or breached.
 * The attributes and content state are shared with the widget extension (PulseWidgets/PulseActivityAttributes.swift);
 * this file only starts, updates and ends the activity from the payload the platform pushed. */

struct PulseActivityAttributes: Codable, Hashable {
    var symbol: String
    var side: String
    var danger: Double
    struct ContentState: Codable, Hashable {
        var phase: String      // idle | pulsing | breach
        var beat: String       // idle | slow | steady | rising | urgent | critical
        var bpm: Int
        var price: Double?
        var toLine: Double?    // 1 at the start of the move, 0 at the line
        var recovered: Double? // 0..1 of the excursion given back
        var updatedAt: Date
    }
}

#if canImport(ActivityKit)
extension PulseActivityAttributes: ActivityAttributes {}
#endif

final class PulseActivity {
    static let shared = PulseActivity()
    #if canImport(ActivityKit)
    private var activities: [String: Activity<PulseActivityAttributes>] = [:]
    #endif

    /// `payload` is the push's data: kind pulse, symbol, side, danger, phase, beat, bpm, price, toLine, recovered.
    func update(from payload: [String: Any]) {
        guard (payload["kind"] as? String) == "pulse", let symbol = payload["symbol"] as? String, !symbol.isEmpty else { return }
        let phase = (payload["phase"] as? String) ?? "idle"
        let beat = (payload["beat"] as? String) ?? "idle"
        let num = { (k: String) -> Double? in if let d = payload[k] as? Double { return d }; if let s = payload[k] as? String { return Double(s) }; return nil }
        let state = PulseActivityAttributes.ContentState(phase: phase, beat: beat, bpm: Int(num("bpm") ?? 0), price: num("price"), toLine: num("toLine"), recovered: num("recovered"), updatedAt: Date())
        #if canImport(ActivityKit)
        guard #available(iOS 16.2, *), ActivityAuthorizationInfo().areActivitiesEnabled else { return }
        if phase == "idle" {
            if let a = activities.removeValue(forKey: symbol) { Task { await a.end(ActivityContent(state: state, staleDate: nil), dismissalPolicy: .after(.now + 60)) } }
            return
        }
        if let a = activities[symbol] {
            Task { await a.update(ActivityContent(state: state, staleDate: Date().addingTimeInterval(120))) }
        } else {
            let attrs = PulseActivityAttributes(symbol: symbol, side: (payload["side"] as? String) ?? "long", danger: num("danger") ?? 0)
            if let a = try? Activity.request(attributes: attrs, content: ActivityContent(state: state, staleDate: Date().addingTimeInterval(120)), pushType: nil) { activities[symbol] = a }
        }
        #endif
    }
}
