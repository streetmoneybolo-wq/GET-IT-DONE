import SwiftUI
import WatchKit

/* Loop-Kick on the wrist. Three tabs: the open line (who is talking, hold to talk), the alert feed, and Pulse.
 * Everything arrives from the phone over WatchConnectivity (WatchBridge in the iOS app); the watch never talks to the
 * platform directly. Builds on Codemagic as its own watchOS target (ios/add-watch-target.rb). */
@main
struct LoopKickWatchApp: App {
    @StateObject private var store = WatchStore.shared
    var body: some Scene {
        WindowGroup {
            TabView {
                LineView().environmentObject(store).tag(0)
                PulseView().environmentObject(store).tag(1)
                FeedView().environmentObject(store).tag(2)
            }
            .tabViewStyle(.verticalPage)
            .onAppear { store.activate() }
        }
    }
}
