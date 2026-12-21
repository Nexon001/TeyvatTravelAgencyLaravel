<div align="center">

# ✦ Teyvat Travel Services ✦

**A travel agency booking system for journeys across the seven nations**

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-database-4479A1?logo=mysql&logoColor=white)

</div>

---

## ✨ Features

| For customers | For the Director |
|---|---|
| Browse and filter travel packages | Confirm bookings and answer cancellations |
| Book a trip and confirm it by email | Manage departures and itineraries |
| Dashboard with trip countdown and payment deadlines | Reply to inquiries |
| Itemized invoices and passenger records | View customers, payments and revenue |

## 🧰 Requirements

- PHP 8.3 or newer
- [Composer](https://getcomposer.org)
- MySQL (for example through XAMPP or MySQL Server), running

## 🚀 Setup

**1. Install the dependencies** (in the project folder)

```bash
composer install
```

**2. Create your `.env` file**

```bash
# Windows (PowerShell)
copy .env.example .env

# macOS / Linux
cp .env.example .env
```

```bash
php artisan key:generate
```

**3. Create the database** in MySQL

```sql
CREATE DATABASE teyvat_travel_agency;
```

**4. Point `.env` to it**

```dotenv
APP_ENV=local
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=teyvat_travel_agency
DB_USERNAME=root
DB_PASSWORD=your_mysql_password
```

**5. Build the tables and add the starting data**

```bash
php artisan migrate --seed
```

**6. Run the site**

```bash
php artisan serve
```

Open **http://localhost:8000**.

## 🔑 Test accounts

| Role | Email | Password |
|---|---|---|
| Customer | `test@example.com` | `test123` |
| Director (admin) | `director@test.teyvattravels` | `Director123456` |

Both are created by `php artisan migrate --seed` when `APP_ENV=local`. If your database is already set up, run `php artisan db:seed`.

> ⚠️ These are for local testing only. Never use them on a live site.

Tip: use a private browser window to stay logged in as both at once.

## 📧 Email (optional)

With `MAIL_MAILER=log`, emails are not sent. They are written to `storage/logs/laravel.log`, where you can copy the confirmation links.

To send real emails through Gmail, create an [App Password](https://myaccount.google.com/apppasswords) and set:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=youraddress@gmail.com
MAIL_PASSWORD=your_app_password
MAIL_FROM_ADDRESS="youraddress@gmail.com"
DESK_EMAIL=youraddress@gmail.com
```

```bash
php artisan config:clear
php artisan mail:test youraddress@gmail.com
```

Never commit your `.env` file.

## 🧪 Tests

```bash
php artisan test
```
