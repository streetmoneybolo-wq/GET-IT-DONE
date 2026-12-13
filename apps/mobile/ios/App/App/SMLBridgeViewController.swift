import UIKit
import Capacitor

/* The app's own plugins live in the app target, so they are registered here instead of through a package (Capacitor 6). */
class SMLBridgeViewController: CAPBridgeViewController {
    override open func capacitorDidLoad() {
        bridge?.registerPluginInstance(LoopKickNativePlugin())
    }
}
