# Self-hosted TURN for D-Chat calls

The call logs show that Laravel signaling succeeds but peer-to-peer ICE fails. TURN provides an audio relay when the two devices cannot reach each other directly. The Laravel shared host cannot run this UDP relay; use a separate VPS with public UDP ingress. Coturn is free, open-source software.

## Coturn server

On a Debian/Ubuntu VPS, install Coturn:

```sh
sudo apt update
sudo apt install coturn
```

Generate one long random secret and use the exact same value in Coturn and Laravel:

```sh
openssl rand -hex 32
```

Configure `/etc/turnserver.conf`, replacing the example values:

```ini
listening-port=3478
fingerprint
use-auth-secret
static-auth-secret=REPLACE_WITH_GENERATED_SECRET
realm=turn.example.com
no-multicast-peers
no-cli
min-port=49160
max-port=49200
```

Set `realm` to the TURN host name (or public IP if using an IP address). Open inbound UDP and TCP port 3478 and UDP ports 49160–49200 in both the VPS firewall and provider firewall/security group. Ensure the VPS permits outbound UDP replies. Then enable and restart Coturn:

```sh
sudo systemctl enable coturn
sudo systemctl restart coturn
sudo systemctl status coturn
```

For NATed VPS instances, configure Coturn's `external-ip` using the provider's public and private IPs. Do not expose the Coturn admin CLI or use static TURN usernames/passwords.

## Laravel configuration

Add these values to the production `.env` on the Laravel host. Use your actual TURN hostname or IP and the same generated secret:

```dotenv
TURN_SERVER_URLS=turn:turn.example.com:3478?transport=udp,turn:turn.example.com:3478?transport=tcp
TURN_SHARED_SECRET=REPLACE_WITH_GENERATED_SECRET
TURN_REALM=turn.example.com
TURN_CREDENTIAL_LIFETIME=3600
```

Deploy `config/services.php`, `app/Http/Controllers/VoiceCallController.php`, `routes/web.php`, and `resources/views/chat.blade.php`. If Laravel configuration is cached, clear/rebuild that cache using the hosting's supported Artisan command. The authenticated `/api/calls/ice-servers` endpoint issues time-limited HMAC credentials; the shared secret is never sent to browsers.

Until Coturn is running and both the server firewall and Laravel environment are configured, the app uses the configured public STUN server for best-effort direct connections only. STUN helps peers discover network addresses; it does not relay audio, so calls can still fail with restrictive NATs or firewalls. STUN providers can observe the network address-discovery request and the public IP address. A domain or VPS public IP and working UDP access are required for self-hosted TURN; TURN credentials alone cannot relay media.
