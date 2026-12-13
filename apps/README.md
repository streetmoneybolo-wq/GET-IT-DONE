# StockMarketLoop apps

The desktop app loads https://sml-platform-api.onrender.com/app/; the Android shell is currently configured to load https://stockmarketloop.com/. Confirm the intended Android destination and test sign-in and chart behavior before publishing a replacement APK.

| Where | What | How to get it |
|---|---|---|
| iPhone / iPad | Add to Home Screen (web app) | https://sml-platform-api.onrender.com/app/get shows the steps |
| Android | Install from the browser, or the APK | the same page; the APK comes from `apps/mobile` |
| Windows / Mac / Linux | Install from Chrome/Edge, or the installers | the same page; installers come from `apps/desktop` |

## Building the downloads
The reconciliation workflow builds test artifacts only; it does not update the rolling `app-latest` release. Download and install each artifact before promoting it. The Mac packages have separate `StockMarketLoop-mac-x64.dmg` and `StockMarketLoop-mac-arm64.dmg` filenames. The current download page has one Mac URL, so architecture selection or a verified universal build is needed before publishing both. After validation, configure the platform API's existing download URLs to point to the chosen published files:

```
SML_APP_ANDROID_URL=https://github.com/streetmoneybolo-wq/GET-IT-DONE/releases/download/app-latest/StockMarketLoop.apk
SML_APP_WINDOWS_URL=https://github.com/streetmoneybolo-wq/GET-IT-DONE/releases/download/app-latest/StockMarketLoop-win.exe
SML_APP_MAC_URL=https://github.com/streetmoneybolo-wq/GET-IT-DONE/releases/download/app-latest/StockMarketLoop-mac.dmg
SML_APP_LINUX_URL=https://github.com/streetmoneybolo-wq/GET-IT-DONE/releases/download/app-latest/StockMarketLoop-linux.AppImage
```

## What these builds are, and are not
- The Android APK is a debug-signed build for direct installs (the user allows "install unknown apps"). Google Play needs a release keystore and a Play Console account (one-time fee); add the keystore as a repository secret and switch the workflow to `bundleRelease`.
- The desktop installers are unsigned: Windows SmartScreen and macOS Gatekeeper warn on first run. Signing needs a code-signing certificate (Windows) and an Apple Developer ID (Mac).
- The App Store needs an Apple Developer account ($99/year) and a Mac with Xcode: `cd apps/mobile && npm i && npx cap add ios && npx cap open ios`. Apple rejects apps that are only a website in a frame (guideline 4.2), so a native feature (push notifications, biometric sign-in, widgets) is needed before submitting. Until then iPhone users use Add to Home Screen, which supports web push on iOS 16.4+.
- None of these builds have been run by the person who wrote the workflow. Run it once and install each file before sharing the links.
