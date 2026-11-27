# D-Chat

D-Chat is a private, one-to-one chat application built with PHP and Laravel 10. It provides account registration and login, conversations, text and image messages, presence indicators, and browser-based voice calls using WebRTC. The Android app in [`android/`](android/) is a native wrapper around the hosted website with extra call audio routing and keep-alive support.

The application uses MySQL for accounts, conversations, messages, and call signaling. WebRTC connects call audio between devices; a STUN server is configured for connection discovery, and an optional Coturn server can relay calls when direct connections fail.

## Requirements

- PHP 8.1 or later with PDO MySQL and the PHP extensions required by Laravel 10
- Composer
- MySQL or MariaDB
- Apache with `mod_rewrite` enabled (or another web server configured to route requests to `public/index.php`)
- HTTPS for a production deployment

## Set up the PHP application

1. Clone the repository and install PHP dependencies from the project root:

   ```sh
   git clone https://github.com/DilipVishwakarma/D-Chat.git
   cd D-Chat
   composer install --no-dev --optimize-autoloader --no-scripts
   ```

   This repository does not include Laravel's `artisan` command-line entry point, while Composer's default post-install hook expects it. `--no-scripts` skips that unavailable hook.

2. Create the local environment file:

   ```sh
   cp .env.example .env
   ```

   On Windows PowerShell, use `Copy-Item .env.example .env`.

3. Generate an application key and set it as `APP_KEY` in `.env`:

   ```sh
   php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
   ```

   Keep `.env` private; it contains application and database configuration and is excluded from Git.

4. Create an empty MySQL database and configure `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`. For a local development environment, set `APP_ENV=local` and `APP_DEBUG=true`. In production, use `APP_ENV=production` and keep `APP_DEBUG=false`. Set `APP_URL` to the HTTPS URL where the app will be served.

5. Import the SQL files into that database using phpMyAdmin or a MySQL client, in this order:

   - `database/infinityfree.sql` — base tables for users, conversations, and messages
   - `database/image_sharing.sql` — image message support
   - `database/calling.sql` — voice-call and ICE-candidate tables
   - `database/message_replies_update.sql` — message reply support

   These scripts are for an empty/base database. Do not re-import a script if its table or column already exists. For an existing database whose `voice_calls` table predates connection-state support, run `database/calling_state_update.sql` only if those four connection-state and mute columns are missing. This repository does not provide an `artisan` executable, so use the SQL scripts for database setup rather than `php artisan migrate`.

6. Configure the web server to serve the project's `public/` directory. The supplied root `.htaccess` is set up for hosting the project in a `/dchat/` subdirectory; update its `RewriteBase` if the deployed URL uses a different path. Ensure PHP can write to `storage/` and `bootstrap/cache/`.

7. Open the deployed site, register an account, and sign in. The default `BROADCAST_DRIVER=log` setting does not require Pusher credentials. Voice calls use the configured STUN server by default; see [`docs/coturn-setup.md`](docs/coturn-setup.md) for optional TURN relay setup.

> **Deployment note:** `vendor/` is intentionally excluded from Git. Run Composer in the deployment environment, or install dependencies locally with a PHP version compatible with the hosting environment and upload the generated `vendor/` directory along with the project.

## Build the Android app

1. Install Android Studio and the Android SDK (API 35).
2. Open the `android/` directory in Android Studio and allow Gradle sync.
3. Check `android/app/src/main/res/values/strings.xml` and set `app_url` to the HTTPS URL of your deployment.
4. Run the `app` configuration on a device or emulator, or choose **Build > Build APK(s)** to create an APK.

The Android client requires the hosted PHP application and database. See [`android/README.md`](android/README.md) for call behavior and additional Android details.
