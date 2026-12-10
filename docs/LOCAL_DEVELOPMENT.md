# Local Development Services

Normal development uses these service ports:

| Service | Port | URL |
|---|---:|---|
| Payment & Dashboard | 8000 | http://127.0.0.1:8000 |
| Booking & Packages | 8001 | http://127.0.0.1:8001 |
| Authentication & Roles | 8002 | http://127.0.0.1:8002 |
| Profiles & Reviews | 8003 | http://127.0.0.1:8003 |

Each service reads its own `.env`. The current `.env` values and the checked-in `.env.example` files use these ports. Service-to-service URLs point to the other normal service ports. Keep separate databases and credentials configured for each service.

## Start the services

Open four PowerShell terminals from the repository root. Start Authentication first, then Booking, Profiles & Reviews, and Payment. Run one command pair in each terminal; leave each `artisan serve` process running.

**Terminal 1 — Authentication, port 8002**

```powershell
Set-Location C:\laragon\www\photography-studio-management-system\services\auth-service
php artisan serve --host=127.0.0.1 --port=8002
```

**Terminal 2 — Booking, port 8001**

```powershell
Set-Location C:\laragon\www\photography-studio-management-system\services\booking-service
php artisan serve --host=127.0.0.1 --port=8001
```

**Terminal 3 — Profiles & Reviews, port 8003**

```powershell
Set-Location C:\laragon\www\photography-studio-management-system\services\profiles-reviews-service
php artisan serve --host=127.0.0.1 --port=8003
```

**Terminal 4 — Payment, port 8000**

```powershell
Set-Location C:\laragon\www\photography-studio-management-system\services\payment-service
php artisan serve --host=127.0.0.1 --port=8000
```

There are no repository startup scripts that override these ports. Phase 2 used temporary QA listeners mapped as Payment `18100`, Booking `18101`, Auth `18102`, and Profiles & Reviews `18103`. The QA listener URLs were supplied to those server processes as environment overrides; the MySQL profile integration test names the isolated Auth URL explicitly. They are not service defaults and do not appear in any service `.env` or `.env.example` file.
