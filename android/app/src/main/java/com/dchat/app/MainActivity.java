package com.dchat.app;

import android.Manifest;
import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.media.AudioDeviceInfo;
import android.media.AudioManager;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.webkit.CookieManager;
import android.webkit.JavascriptInterface;
import android.webkit.PermissionRequest;
import android.webkit.SslErrorHandler;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.net.http.SslError;
import android.widget.Toast;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;

public class MainActivity extends Activity {
    private static final int REQUEST_MICROPHONE = 100;
    private static final int REQUEST_BLUETOOTH_CONNECT = 101;
    private static final int REQUEST_IMAGE = 102;

    private WebView webView;
    private ValueCallback<Uri[]> filePathCallback;
    private PermissionRequest pendingWebPermissionRequest;
    private String trustedHost;
    private int trustedPort;
    private boolean bluetoothPermissionRequestPending;
    private CallAudioRouter callAudioRouter;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        getWindow().setStatusBarColor(android.graphics.Color.WHITE);
        getWindow().setNavigationBarColor(android.graphics.Color.WHITE);
        getWindow().getDecorView().setSystemUiVisibility(
                android.view.View.SYSTEM_UI_FLAG_LIGHT_STATUS_BAR
        );

        String appUrl = getString(R.string.app_url);
        Uri siteUri = Uri.parse(appUrl);
        if (!"https".equalsIgnoreCase(siteUri.getScheme()) || siteUri.getHost() == null) {
            Toast.makeText(this, "The app website URL must use HTTPS.", Toast.LENGTH_LONG).show();
            finish();
            return;
        }
        trustedHost = siteUri.getHost();
        trustedPort = siteUri.getPort() == -1 ? 443 : siteUri.getPort();

        callAudioRouter = new CallAudioRouter();
        webView = new WebView(this);
        webView.setOverScrollMode(WebView.OVER_SCROLL_NEVER);
        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setLoadsImagesAutomatically(true);
        settings.setMediaPlaybackRequiresUserGesture(false);
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(true);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        settings.setCacheMode(WebSettings.LOAD_NO_CACHE);
        CookieManager.getInstance().setAcceptCookie(true);
        WebView.setWebContentsDebuggingEnabled(BuildConfig.DEBUG);

        webView.addJavascriptInterface(new AndroidCallAudio(), "AndroidCallAudio");
        webView.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                Uri uri = request.getUrl();
                if (isTrustedSite(uri)) return false;
                openExternalUrl(uri);
                return true;
            }

            @Override
            public void onReceivedSslError(WebView view, SslErrorHandler handler, SslError error) {
                handler.cancel();
                Toast.makeText(MainActivity.this, "Secure connection failed. Check your internet connection.", Toast.LENGTH_LONG).show();
            }
        });
        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onPermissionRequest(PermissionRequest request) {
                runOnUiThread(() -> handleWebPermissionRequest(request));
            }

            @Override
            public void onPermissionRequestCanceled(PermissionRequest request) {
                if (pendingWebPermissionRequest == request) pendingWebPermissionRequest = null;
            }

            @Override
            public boolean onShowFileChooser(
                    WebView view,
                    ValueCallback<Uri[]> callback,
                    FileChooserParams fileChooserParams
            ) {
                if (filePathCallback != null) filePathCallback.onReceiveValue(null);
                filePathCallback = callback;

                Intent intent = new Intent(Intent.ACTION_OPEN_DOCUMENT);
                intent.addCategory(Intent.CATEGORY_OPENABLE);
                intent.setType("image/*");
                try {
                    startActivityForResult(intent, REQUEST_IMAGE);
                    return true;
                } catch (ActivityNotFoundException error) {
                    filePathCallback = null;
                    Toast.makeText(MainActivity.this, "No image picker is available.", Toast.LENGTH_SHORT).show();
                    return false;
                }
            }
        });

        setContentView(webView);
        webView.loadUrl(appUrl);
        callAudioRouter.registerDeviceListener();
    }

    private boolean isTrustedSite(Uri uri) {
        return "https".equalsIgnoreCase(uri.getScheme())
                && trustedHost.equalsIgnoreCase(uri.getHost())
                && (uri.getPort() == -1 ? 443 : uri.getPort()) == trustedPort;
    }

    private void openExternalUrl(Uri uri) {
        if (!"http".equalsIgnoreCase(uri.getScheme()) && !"https".equalsIgnoreCase(uri.getScheme())) return;
        try {
            startActivity(new Intent(Intent.ACTION_VIEW, uri));
        } catch (ActivityNotFoundException error) {
            Toast.makeText(this, "No browser is available to open this link.", Toast.LENGTH_SHORT).show();
        }
    }

    private void handleWebPermissionRequest(PermissionRequest request) {
        if (!isTrustedSite(Uri.parse(request.getOrigin().toString()))) {
            request.deny();
            return;
        }

        List<String> permittedResources = new ArrayList<>();
        for (String resource : request.getResources()) {
            if (PermissionRequest.RESOURCE_AUDIO_CAPTURE.equals(resource)) {
                permittedResources.add(resource);
            }
        }
        if (permittedResources.isEmpty()) {
            request.deny();
            return;
        }

        if (checkSelfPermission(Manifest.permission.RECORD_AUDIO) == PackageManager.PERMISSION_GRANTED) {
            request.grant(permittedResources.toArray(new String[0]));
            return;
        }

        pendingWebPermissionRequest = request;
        requestPermissions(new String[]{Manifest.permission.RECORD_AUDIO}, REQUEST_MICROPHONE);
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, String[] permissions, int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        if (requestCode == REQUEST_MICROPHONE) {
            PermissionRequest request = pendingWebPermissionRequest;
            pendingWebPermissionRequest = null;
            if (request == null) return;
            if (grantResults.length > 0 && grantResults[0] == PackageManager.PERMISSION_GRANTED) {
                request.grant(new String[]{PermissionRequest.RESOURCE_AUDIO_CAPTURE});
                if (callAudioRouter.isCallActive()) requestBluetoothPermissionIfNeeded();
            } else {
                request.deny();
                Toast.makeText(this, "Microphone access is needed for voice calls.", Toast.LENGTH_LONG).show();
            }
        } else if (requestCode == REQUEST_BLUETOOTH_CONNECT) {
            bluetoothPermissionRequestPending = false;
            if (grantResults.length > 0 && grantResults[0] == PackageManager.PERMISSION_GRANTED) {
                callAudioRouter.selectDefaultEarpiece();
            }
            callAudioRouter.notifyRoutesChanged();
        }
    }

    private void requestBluetoothPermissionIfNeeded() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.S
                || checkSelfPermission(Manifest.permission.BLUETOOTH_CONNECT) == PackageManager.PERMISSION_GRANTED
                || bluetoothPermissionRequestPending) return;
        bluetoothPermissionRequestPending = true;
        runOnUiThread(() -> requestPermissions(
                new String[]{Manifest.permission.BLUETOOTH_CONNECT},
                REQUEST_BLUETOOTH_CONNECT
        ));
    }

    @Override
    protected void onActivityResult(int requestCode, int resultCode, Intent data) {
        super.onActivityResult(requestCode, resultCode, data);
        if (requestCode != REQUEST_IMAGE || filePathCallback == null) return;
        Uri[] results = resultCode == RESULT_OK && data != null && data.getData() != null
                ? new Uri[]{data.getData()}
                : null;
        filePathCallback.onReceiveValue(results);
        filePathCallback = null;
    }

    @Override
    public void onBackPressed() {
        if (webView != null && webView.canGoBack()) {
            webView.goBack();
        } else {
            super.onBackPressed();
        }
    }

    @Override
    protected void onDestroy() {
        if (pendingWebPermissionRequest != null) {
            pendingWebPermissionRequest.deny();
            pendingWebPermissionRequest = null;
        }
        if (filePathCallback != null) {
            filePathCallback.onReceiveValue(null);
            filePathCallback = null;
        }
        if (callAudioRouter != null) {
            callAudioRouter.endCall();
            callAudioRouter.unregisterDeviceListener();
        }
        if (webView != null) {
            webView.removeJavascriptInterface("AndroidCallAudio");
            webView.destroy();
            webView = null;
        }
        super.onDestroy();
    }

    private final class AndroidCallAudio {
        @JavascriptInterface
        public boolean startCall() {
            boolean started = callAudioRouter.startCall();
            if (started && checkSelfPermission(Manifest.permission.RECORD_AUDIO) == PackageManager.PERMISSION_GRANTED) {
                requestBluetoothPermissionIfNeeded();
            }
            return started;
        }

        @JavascriptInterface
        public void endCall() {
            callAudioRouter.endCall();
        }

        @JavascriptInterface
        public String getAvailableRoutes() {
            return callAudioRouter.getAvailableRoutes();
        }

        @JavascriptInterface
        public boolean setAudioRoute(String routeId) {
            return callAudioRouter.setAudioRoute(routeId);
        }

        @JavascriptInterface
        public boolean reapplyAudioRoute() {
            return callAudioRouter.reapplyPreferredRoute();
        }
    }

    private final class CallAudioRouter {
        private final AudioManager audioManager = (AudioManager) getSystemService(AUDIO_SERVICE);
        private int previousAudioMode = AudioManager.MODE_NORMAL;
        private boolean previousSpeakerphoneState;
        private boolean previousBluetoothScoState;
        private boolean callActive;
        private boolean deviceListenerRegistered;
        private String requestedRouteId = "earpiece";
        private final AudioManager.OnCommunicationDeviceChangedListener deviceChangedListener =
                device -> new android.os.Handler(getMainLooper()).postDelayed(() -> {
                    reapplyPreferredRoute();
                    notifyRoutesChanged();
                }, 250);

        synchronized boolean startCall() {
            try {
                Intent serviceIntent = new Intent(MainActivity.this, CallKeepAliveService.class);
                serviceIntent.setAction(CallKeepAliveService.ACTION_START);
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                    startForegroundService(serviceIntent);
                } else {
                    startService(serviceIntent);
                }

                if (!callActive) {
                    previousAudioMode = audioManager.getMode();
                    previousSpeakerphoneState = audioManager.isSpeakerphoneOn();
                    previousBluetoothScoState = Build.VERSION.SDK_INT < Build.VERSION_CODES.S
                            && audioManager.isBluetoothScoOn();
                    callActive = true;
                }
                audioManager.setMode(AudioManager.MODE_IN_COMMUNICATION);
                requestedRouteId = "earpiece";
                if (!setAudioRoute("earpiece")) {
                    if (!setAudioRoute("speaker")) audioManager.setSpeakerphoneOn(false);
                }
                return true;
            } catch (SecurityException | IllegalStateException error) {
                audioManager.setSpeakerphoneOn(false);
                MainActivity.this.stopService(new Intent(MainActivity.this, CallKeepAliveService.class));
                return false;
            }
        }

        synchronized void endCall() {
            if (!callActive) return;
            try {
                if (Build.VERSION.SDK_INT < Build.VERSION_CODES.S && audioManager.isBluetoothScoOn()) {
                    audioManager.stopBluetoothSco();
                    audioManager.setBluetoothScoOn(false);
                }
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                    audioManager.clearCommunicationDevice();
                }
                audioManager.setSpeakerphoneOn(previousSpeakerphoneState);
                audioManager.setMode(previousAudioMode);
                if (previousBluetoothScoState) {
                    audioManager.startBluetoothSco();
                    audioManager.setBluetoothScoOn(true);
                }
            } catch (SecurityException | IllegalStateException error) {
                android.util.Log.w("DChatAudio", "Could not fully restore the previous audio route.", error);
            } finally {
                callActive = false;
                requestedRouteId = "earpiece";
                notifyRoutesChanged();
                MainActivity.this.stopService(new Intent(MainActivity.this, CallKeepAliveService.class));
            }
        }

        synchronized boolean setAudioRoute(String routeId) {
            if (routeId == null) return false;
            try {
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                    AudioDeviceInfo device = findCommunicationDevice(routeId);
                    boolean selected = device != null && audioManager.setCommunicationDevice(device);
                    if (selected) requestedRouteId = routeId;
                    return selected;
                }

                audioManager.setMode(AudioManager.MODE_IN_COMMUNICATION);
                if ("speaker".equals(routeId)) {
                    audioManager.stopBluetoothSco();
                    audioManager.setBluetoothScoOn(false);
                    audioManager.setSpeakerphoneOn(true);
                    requestedRouteId = routeId;
                    return true;
                }
                if ("earpiece".equals(routeId)) {
                    audioManager.stopBluetoothSco();
                    audioManager.setBluetoothScoOn(false);
                    audioManager.setSpeakerphoneOn(false);
                    requestedRouteId = routeId;
                    return true;
                }
                if ("bluetooth".equals(routeId) && audioManager.isBluetoothScoAvailableOffCall()) {
                    audioManager.setSpeakerphoneOn(false);
                    audioManager.startBluetoothSco();
                    audioManager.setBluetoothScoOn(true);
                    requestedRouteId = routeId;
                    return true;
                }
            } catch (SecurityException | IllegalStateException error) {
                android.util.Log.w("DChatAudio", "Could not change the call audio route.", error);
            }
            return false;
        }

        synchronized void selectDefaultEarpiece() {
            if (!callActive) return;
            requestedRouteId = "earpiece";
            if (!setAudioRoute("earpiece")) setAudioRoute("speaker");
        }

        synchronized boolean isCallActive() {
            return callActive;
        }

        synchronized boolean reapplyPreferredRoute() {
            if (!callActive) return false;
            if (setAudioRoute(requestedRouteId)) return true;
            if (!"earpiece".equals(requestedRouteId)) {
                requestedRouteId = "earpiece";
                return setAudioRoute(requestedRouteId);
            }
            return false;
        }

        synchronized String getAvailableRoutes() {
            JSONArray routes = new JSONArray();
            String selectedId = "earpiece";
            try {
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                    List<AudioDeviceInfo> devices = audioManager.getAvailableCommunicationDevices();
                    for (AudioDeviceInfo device : devices) {
                        String id = routeId(device);
                        if (id == null) continue;
                        JSONObject route = new JSONObject();
                        route.put("id", id);
                        route.put("label", routeLabel(device));
                        routes.put(route);
                    }
                    AudioDeviceInfo selected = audioManager.getCommunicationDevice();
                    if (selected != null) selectedId = routeId(selected);
                } else {
                    addLegacyRoute(routes, "earpiece", "Phone earpiece");
                    addLegacyRoute(routes, "speaker", "Speaker");
                    if (audioManager.isBluetoothScoAvailableOffCall()) {
                        addLegacyRoute(routes, "bluetooth", "Bluetooth headset");
                    }
                    if (audioManager.isBluetoothScoOn()) selectedId = "bluetooth";
                    else if (audioManager.isSpeakerphoneOn()) selectedId = "speaker";
                }
            } catch (SecurityException | JSONException error) {
                android.util.Log.w("DChatAudio", "Could not list call audio routes.", error);
            }

            JSONObject result = new JSONObject();
            try {
                result.put("routes", routes);
                result.put("selectedId", selectedId == null ? "earpiece" : selectedId);
            } catch (JSONException error) {
                android.util.Log.e("DChatAudio", "Could not encode call audio routes.", error);
            }
            return result.toString();
        }

        private AudioDeviceInfo findCommunicationDevice(String routeId) {
            for (AudioDeviceInfo device : audioManager.getAvailableCommunicationDevices()) {
                if (routeId.equals(routeId(device))) return device;
            }
            return null;
        }

        private String routeId(AudioDeviceInfo device) {
            if (device == null) return null;
            if (device.getType() == AudioDeviceInfo.TYPE_BUILTIN_EARPIECE) return "earpiece";
            if (device.getType() == AudioDeviceInfo.TYPE_BUILTIN_SPEAKER) return "speaker";
            return "device:" + device.getId();
        }

        private String routeLabel(AudioDeviceInfo device) {
            if (device.getType() == AudioDeviceInfo.TYPE_BUILTIN_EARPIECE) return "Phone earpiece";
            if (device.getType() == AudioDeviceInfo.TYPE_BUILTIN_SPEAKER) return "Speaker";
            CharSequence productName = device.getProductName();
            String name = productName == null ? "" : productName.toString().trim();
            if (!name.isEmpty()) return name;
            return "Bluetooth or connected audio device";
        }

        private void addLegacyRoute(JSONArray routes, String id, String label) throws JSONException {
            JSONObject route = new JSONObject();
            route.put("id", id);
            route.put("label", label);
            routes.put(route);
        }

        void registerDeviceListener() {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S && !deviceListenerRegistered) {
                audioManager.addOnCommunicationDeviceChangedListener(
                        getMainExecutor(),
                        deviceChangedListener
                );
                deviceListenerRegistered = true;
            }
        }

        void unregisterDeviceListener() {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S && deviceListenerRegistered) {
                audioManager.removeOnCommunicationDeviceChangedListener(deviceChangedListener);
                deviceListenerRegistered = false;
            }
        }

        void notifyRoutesChanged() {
            runOnUiThread(() -> {
                if (webView != null) {
                    webView.evaluateJavascript(
                            "window.dispatchEvent(new Event('native-audio-routes-changed'))",
                            null
                    );
                }
            });
        }
    }
}
