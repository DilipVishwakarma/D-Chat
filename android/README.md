# D-Chat Android app

This Android Studio project wraps the existing Laravel site at `https://pathguard.cu.ma/dchat`. It uses the website for authentication, conversations, emoji, image uploads, and call signaling, so the existing Laravel deployment and database remain the backend.

The Android client adds native call audio routing and starts a microphone foreground service with a partial wake lock during calls. This helps keep an active call alive when the display turns off. Calls start on the phone earpiece when available. The in-call audio menu can switch to speaker or any communication device Android exposes, including a connected Bluetooth headset.

## Build

1. Install Android Studio and its Android SDK (API 35).
2. Open this `android` folder in Android Studio and allow Gradle sync.
3. Connect an Android phone or create an emulator, then run the `app` configuration.
4. To create an APK, choose **Build > Build APK(s)** in Android Studio.

The website URL is in `app/src/main/res/values/strings.xml` (`app_url`). Keep it on HTTPS. The app needs internet access; Android asks for microphone access when a call starts and Bluetooth access when audio routing is needed. During calls, the native output menu defaults to the phone earpiece and offers the speaker and available connected communication devices.

Chat screens and server behavior are provided by the existing website, not duplicated in a second backend. The app requires the hosted Laravel site to remain online.

Incoming calls use the website's existing polling, so the app must remain open to receive call prompts; this keep-alive service starts only after a call is answered or initiated. Background incoming-call notifications while the app is idle would require a separate push-notification integration.

Connection changes during a call are signaled through the existing `voice_calls.status` column (`reconnecting_caller`, `reconnecting_callee`, and `reconnecting_both`). The app also stores each participant's connection and microphone-mute state in four `voice_calls` columns. For an existing live database, run `database/calling_state_update.sql` once (or run the Laravel migration if your deployment supports Artisan) before deploying the updated `chat.blade.php`, `VoiceCallController.php`, and `routes/web.php` files together. For a fresh manual SQL install, use the updated `database/calling.sql` and do not also run the update script.
