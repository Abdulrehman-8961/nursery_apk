# NurseryFlow (Flutter)

Android app for nursery owners and staff, using the Laravel API at `/api/v1`.

## Configure the server address

Edit **`lib/core/config/app_config.dart`** (`apiBaseUrl`), or pass it at build time:

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.1.20/laravel/nursery/api/v1
```

| Where the app runs | Base URL |
|---|---|
| Android emulator → WAMP on this PC | `http://10.0.2.2/laravel/nursery/api/v1` (default) |
| Phone on the same Wi-Fi | `http://<your PC's LAN IP>/laravel/nursery/api/v1` |
| Production | `https://nurseryflow.org/api/v1` |

Debug builds allow plain HTTP to any host; release builds allow HTTPS only
(plus the emulator/localhost addresses).

## Run

```bash
flutter pub get
flutter run
flutter build apk --release
```

On Windows, building with plugins needs **Developer Mode** (Settings → System → For developers).

## Structure

```
lib/
  core/        api client (dio + envelope handling), config, secure token storage, theme, utils
  models/      typed models for API payloads
  services/    one class per API area (auth, nursery, staff, planning, operations)
  providers/   Provider state: session/auto-login, shared lookups, paginated lists
  widgets/     loading/error/empty states, paged list, pickers, image/file upload
  screens/     splash, auth, dashboard, children, daily logs, staff, planning, stock, compliance, finance, exports, profile
```

Daily logs (33 types: attendance, bottles, sleep, photos, incidents ...) are built from
`GET /logs/modules`, so new fields added to the API appear in the app forms automatically.
