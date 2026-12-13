import Foundation
import WatchKit
import HealthKit

/* The rhythm. The phone sends a beat per symbol (idle 0, slow 4, steady 10, rising 20, urgent 40, critical 60 beats a minute,
 * owner's spec: faster toward the danger line, slower on the way back, never stopping until settled or muted). The watch
 * plays the fastest active beat as taps. One burst marks a crossing.
 *
 * watchOS will not tap the wrist from the background on its own. Two things keep the beat going with the screen off:
 *  - a workout session (HealthKit) while the member is working out: full haptics for as long as the session runs;
 *  - otherwise the phone's notifications carry a tap per beat change (lower ceiling, still a rhythm).
 * The member starts the workout mode from the Pulse tab; it is a plain "other" workout and records nothing but time. */
final class PulseHaptics: NSObject, HKWorkoutSessionDelegate {
    private var timer: Timer?
    private var bpm = 0
    private var pattern: WKHapticType = .click
    private var session: HKWorkoutSession?
    private let store = HKHealthStore()
    private(set) var workoutOn = false

    func sync(_ pulses: [PulseState], enabled: Bool) {
        let top = enabled ? (pulses.max { $0.bpm < $1.bpm }) : nil
        let next = top?.bpm ?? 0
        pattern = (top?.beat == "critical") ? .retry : (top?.beat == "urgent" ? .directionUp : (top?.beat == "slow" ? .click : .directionDown))
        if next == bpm { return }
        bpm = next
        timer?.invalidate(); timer = nil
        guard bpm > 0 else { return }
        let interval = 60.0 / Double(bpm)
        timer = Timer.scheduledTimer(withTimeInterval: interval, repeats: true) { [weak self] _ in self?.tap() }
        tap()
    }
    private func tap() { WKInterfaceDevice.current().play(pattern) }
    /// The line was crossed: three hard taps nobody can confuse with the beat.
    func burst() {
        let d = WKInterfaceDevice.current()
        d.play(.failure); DispatchQueue.main.asyncAfter(deadline: .now() + 0.35) { d.play(.failure) }; DispatchQueue.main.asyncAfter(deadline: .now() + 0.7) { d.play(.failure) }
    }

    /// Workout mode: keeps the app alive in the background so the beat keeps tapping with the screen off.
    func setWorkout(_ on: Bool) {
        if on {
            guard HKHealthStore.isHealthDataAvailable(), session == nil else { return }
            let cfg = HKWorkoutConfiguration(); cfg.activityType = .other; cfg.locationType = .unknown
            store.requestAuthorization(toShare: [HKObjectType.workoutType()], read: []) { ok, _ in
                guard ok else { return }
                do { let s = try HKWorkoutSession(healthStore: self.store, configuration: cfg); s.delegate = self; self.session = s; s.startActivity(with: Date()); self.workoutOn = true } catch { self.workoutOn = false }
            }
        } else {
            session?.end(); session = nil; workoutOn = false
        }
    }
    func workoutSession(_ workoutSession: HKWorkoutSession, didChangeTo toState: HKWorkoutSessionState, from fromState: HKWorkoutSessionState, date: Date) { if toState == .ended { session = nil; workoutOn = false } }
    func workoutSession(_ workoutSession: HKWorkoutSession, didFailWithError error: Error) { session = nil; workoutOn = false }
}
