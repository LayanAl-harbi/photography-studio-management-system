# Local Development and Wi-Fi Demonstration

The four services support two run modes. Keep each service's own `.env`; local URLs in the checked-in `.env.example` files remain the defaults for one-machine development. For a Wi-Fi demonstration, update only the `.env` on each service's laptop with that laptop's LAN address and the destination addresses below.

| Service | Local development port | Wi-Fi / LAN demonstration port |
|---|---:|---:|
| Payment & Dashboard | 8000 | 8000 |
| Booking & Packages | 8001 | 8001 |
| Authentication & Roles (Auth) | 8002 | 8002 |
| Profiles & Reviews | 8003 | 8003 |

Each service has its own database and `.env`. Keep database host settings local when the database runs on that service's laptop.

## Mode 1: Local Development

Run all four services on the same machine. Open four PowerShell terminals from the repository root and leave each `artisan serve` process running.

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

Use the existing local URLs in the `.env.example` files: Payment `http://127.0.0.1:8000`, Booking `http://127.0.0.1:8001`, Auth `http://127.0.0.1:8002`, and Profiles `http://127.0.0.1:8003`.

## Mode 2: Wi-Fi / LAN Demonstration

Run each service on its assigned laptop. Connect all four laptops to the same Wi-Fi network. On each laptop, run `ipconfig` and note that laptop's IPv4 address. Use the **destination laptop's** IPv4 address and assigned LAN port in every cross-service URL.

`0.0.0.0` is the server bind address: it tells Laravel to listen on network interfaces. It is not an address users should enter in a browser. Users and other services should connect using the laptop's LAN IPv4 address, for example `http://<BOOKING_LAN_IP>:8001`.

The LAN demonstration port assignments are:

| Service | LAN command port | Example browser URL |
|---|---:|---|
| Booking & Packages | 8001 | `http://<BOOKING_LAN_IP>:8001` |
| Authentication & Roles (Auth) | 8002 | `http://<AUTH_LAN_IP>:8002` |
| Profiles & Reviews | 8003 | `http://<PROFILES_LAN_IP>:8003` |
| Payment & Dashboard | 8000 | `http://<PAYMENT_LAN_IP>:8000` |

Open a PowerShell terminal on each assigned laptop, change to that service's project directory, then start it with the corresponding command:

**Booking laptop — port 8001**

```powershell
Set-Location C:\laragon\www\photography-studio-management-system\services\booking-service
php artisan serve --host=0.0.0.0 --port=8001
```

**Auth laptop — port 8002**

```powershell
Set-Location C:\laragon\www\photography-studio-management-system\services\auth-service
php artisan serve --host=0.0.0.0 --port=8002
```

**Profiles laptop — port 8003**

```powershell
Set-Location C:\laragon\www\photography-studio-management-system\services\profiles-reviews-service
php artisan serve --host=0.0.0.0 --port=8003
```

**Payment laptop — port 8000**

```powershell
Set-Location C:\laragon\www\photography-studio-management-system\services\payment-service
php artisan serve --host=0.0.0.0 --port=8000
```

Windows Firewall may need to allow inbound TCP connections to the assigned port on each laptop. Keep each database host local (`127.0.0.1` or `localhost`) when its database is running on the same laptop as its service.

### LAN `.env` URL example

Replace every placeholder with the actual IPv4 address reported by `ipconfig`. Edit only the `.env` file belonging to the service on that laptop. These examples show the LAN port assignments above; they do not change the local defaults in `.env.example`.

On the **Booking laptop**, set its own URL, the URLs of Auth, Profiles, and Payment, and allow the Auth browser origin in CORS:

```dotenv
APP_URL=http://<BOOKING_LAN_IP>:8001
AUTH_SERVICE_URL=http://<AUTH_LAN_IP>:8002
PROFILES_REVIEWS_SERVICE_URL=http://<PROFILES_LAN_IP>:8003
PAYMENT_SERVICE_URL=http://<PAYMENT_LAN_IP>:8000
CORS_ALLOWED_ORIGINS=http://<AUTH_LAN_IP>:8002,http://127.0.0.1:8000,http://127.0.0.1:8001,http://127.0.0.1:8002,http://127.0.0.1:8003,http://localhost:8000,http://localhost:8001,http://localhost:8002,http://localhost:8003
```

On the **Auth laptop**:

```dotenv
APP_URL=http://<AUTH_LAN_IP>:8002
BOOKING_SERVICE_URL=http://<BOOKING_LAN_IP>:8001
PROFILES_REVIEWS_SERVICE_URL=http://<PROFILES_LAN_IP>:8003
PAYMENT_SERVICE_URL=http://<PAYMENT_LAN_IP>:8000
```

On the **Profiles laptop**:

```dotenv
APP_URL=http://<PROFILES_LAN_IP>:8003
AUTH_SERVICE_URL=http://<AUTH_LAN_IP>:8002
BOOKING_SERVICE_URL=http://<BOOKING_LAN_IP>:8001
PAYMENT_SERVICE_URL=http://<PAYMENT_LAN_IP>:8000
```

On the **Payment laptop**:

```dotenv
APP_URL=http://<PAYMENT_LAN_IP>:8000
AUTH_SERVICE_URL=http://<AUTH_LAN_IP>:8002
BOOKING_SERVICE_URL=http://<BOOKING_LAN_IP>:8001
PROFILES_SERVICE_URL=http://<PROFILES_LAN_IP>:8003
```

`CORS_ALLOWED_ORIGINS` is a comma-separated list and overrides the default origin list. The Booking example keeps the local origins and adds the Auth LAN origin because the Auth admin dashboard makes browser requests directly to Booking. There is no need to enable credentialed CORS for the current bearer-token flow.

After changing a service `.env`, restart that service so Laravel loads the new settings. The local startup commands and URLs remain available for one-machine development. QA work previously used temporary listener ports 18100–18103; those ports are not the defaults for either mode described here.

## Install dependencies in Windows CMD

Each service has its own `composer.json`, `composer.lock`, and `.env.example`. From CMD, install dependencies and create a local environment file in each service directory. For example:

```cmd
cd /d D:\laragon\www\photography-studio-management-system-main2\services\auth-service
composer install
if not exist .env copy .env.example .env
php artisan key:generate
php artisan migrate
```

Repeat the commands for `booking-service`, `payment-service`, and `profiles-reviews-service`. Set each service's database and the shared handoff secrets in its local `.env` before migrating. `composer install` creates the ignored `vendor` directory; do not commit `vendor` or real `.env` files. The lock files and safe `.env.example` templates are tracked in Git.
