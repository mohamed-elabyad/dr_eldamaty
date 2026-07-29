<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FCM Test</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 720px; margin: 40px auto; padding: 0 16px; color: #1a1a1a; }
        h1 { font-size: 20px; }
        h2 { font-size: 15px; margin-top: 32px; color: #444; }
        label { display: block; font-size: 13px; margin-top: 10px; color: #555; }
        input, select { width: 100%; padding: 8px; box-sizing: border-box; font-size: 13px; margin-top: 2px; }
        button { margin-top: 14px; padding: 8px 16px; font-size: 14px; cursor: pointer; }
        textarea { width: 100%; margin-top: 8px; font-size: 12px; padding: 8px; box-sizing: border-box; }
        #log { margin-top: 8px; border: 1px solid #ddd; border-radius: 6px; padding: 8px; max-height: 240px; overflow-y: auto; font-size: 13px; background: #fafafa; }
        #log div { padding: 6px 0; border-bottom: 1px solid #eee; }
        .status { font-size: 13px; margin-top: 8px; }
        .ok { color: #146c2e; }
        .err { color: #b3261e; }
    </style>
</head>
<body>

<h1>FCM Test Page</h1>

<h2>1. Get FCM Token</h2>
<button id="getToken">Request permission &amp; get token</button>
<textarea id="tokenBox" rows="3" readonly placeholder="Token will appear here"></textarea>

<h2>2. Register token with API</h2>
<label>API bearer token (from /api/v1/auth/login)</label>
<input id="apiToken">
<label>Device ID (use a different value per "device" you're simulating)</label>
<input id="deviceId">
<label>Platform</label>
<select id="platform">
    <option value="web">web</option>
    <option value="andriod">android</option>
    <option value="ios">ios</option>
</select>
<button id="sendToken">Send token to server</button>
<div id="sendStatus" class="status"></div>

<h2>3. Incoming FCM messages (foreground)</h2>
<div id="log"><em>Waiting for messages...</em></div>

<script type="module">
    import { initializeApp } from 'https://www.gstatic.com/firebasejs/10.13.2/firebase-app.js';
    import { getMessaging, getToken, onMessage } from 'https://www.gstatic.com/firebasejs/10.13.2/firebase-messaging.js';

    const firebaseConfig = @json($firebaseConfig);
    const vapidKey = firebaseConfig.vapid_key;

    const clientConfig = {
        apiKey: firebaseConfig.api_key,
        authDomain: firebaseConfig.auth_domain,
        projectId: firebaseConfig.project_id,
        storageBucket: firebaseConfig.storage_bucket,
        messagingSenderId: firebaseConfig.messaging_sender_id,
        appId: firebaseConfig.app_id,
    };

    const apiTokenKey = 'fcm_test_api_token';
    const deviceIdKey = 'fcm_test_device_id';

    document.getElementById('apiToken').value = localStorage.getItem(apiTokenKey) ?? '';
    document.getElementById('apiToken').addEventListener('change', (e) => {
        localStorage.setItem(apiTokenKey, e.target.value.trim());
    });

    document.getElementById('deviceId').value = localStorage.getItem(deviceIdKey) ?? `device-${Math.random().toString(36).slice(2, 8)}`;
    document.getElementById('deviceId').addEventListener('change', (e) => {
        localStorage.setItem(deviceIdKey, e.target.value.trim());
    });

    let messaging = null;

    async function setupMessaging() {
        const swParams = new URLSearchParams(clientConfig);
        const registration = await navigator.serviceWorker.register(`/firebase-messaging-sw.js?${swParams.toString()}`);

        const app = initializeApp(clientConfig);
        messaging = getMessaging(app);

        onMessage(messaging, (payload) => {
            const log = document.getElementById('log');
            if (log.querySelector('em')) log.innerHTML = '';

            const entry = document.createElement('div');
            entry.textContent = `[${new Date().toLocaleTimeString()}] ${payload.notification?.title ?? ''} — ${payload.notification?.body ?? ''} | data: ${JSON.stringify(payload.data ?? {})}`;
            log.prepend(entry);
        });

        return registration;
    }

    document.getElementById('getToken').addEventListener('click', async () => {
        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                alert('Notification permission was not granted.');
                return;
            }

            const registration = await setupMessaging();

            const token = await getToken(messaging, {
                vapidKey,
                serviceWorkerRegistration: registration,
            });

            document.getElementById('tokenBox').value = token;
        } catch (error) {
            alert('Failed to get token: ' + error.message);
        }
    });

    document.getElementById('sendToken').addEventListener('click', async () => {
        const status = document.getElementById('sendStatus');
        const token = document.getElementById('tokenBox').value;
        const apiToken = document.getElementById('apiToken').value.trim();
        const deviceId = document.getElementById('deviceId').value.trim();
        const platform = document.getElementById('platform').value;

        if (!token) {
            status.textContent = 'Get a token first.';
            status.className = 'status err';
            return;
        }

        if (!deviceId) {
            status.textContent = 'Device ID is required.';
            status.className = 'status err';
            return;
        }

        try {
            const response = await fetch('/api/v1/fcm-tokens', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${apiToken}`,
                },
                body: JSON.stringify({ token, device_id: deviceId, platform }),
            });

            if (!response.ok) {
                const body = await response.text();
                throw new Error(`${response.status}: ${body}`);
            }

            status.textContent = 'Token registered successfully.';
            status.className = 'status ok';
        } catch (error) {
            status.textContent = 'Failed: ' + error.message;
            status.className = 'status err';
        }
    });
</script>

</body>
</html>
