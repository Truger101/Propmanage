
PropManage is a property management web application. It helps property teams keep records for properties, rental units, tenants, leases, rent payments, and expenses.

The app shows rent and expense totals, recent payments, rent collected against expenses, and payment balances for each lease.

## Who Uses the Project

- **Supervisor** manages day-to-day tenant and lease records.
- **Manager** manages properties and has access to reports and payment records.
- **Stakeholder** views property performance and recent rent payments.
- **System Owner** is the first account and can manage the whole system.

The app currently uses these role names:

- Operations Supervisor: Supervisor
- Property Administrator: Manager
- Stakeholder: Stakeholder
- System Owner

## Bank Payment and M-Pesa Paybill

PropManage records payments. It does not automatically connect to a bank or Safaricom M-Pesa API.

### Bank Payment

1. The tenant sends rent to the property's bank account.
2. The tenant keeps the bank transaction number.
3. An authorized user opens **Rent Payments** in the app.
4. Select the active lease, enter the amount, payment date, billing month, and choose **Bank Transfer**.
5. Put the bank transaction number in **Reference Code**.

### M-Pesa Paybill

1. The tenant opens M-Pesa, chooses **Lipa na M-Pesa**, and selects **Paybill**.
2. The tenant enters the Paybill number and account number given by the property team.
3. The tenant enters the rent amount and completes the payment.
4. M-Pesa gives a confirmation code.
5. An authorized user opens **Rent Payments** in the app.
6. Select the lease, enter the amount and billing month, choose **Mobile Money**, and put the M-Pesa confirmation code in **Reference Code**.

The confirmation code is saved as proof of payment. Automatic M-Pesa Paybill callbacks and bank statements are not included yet.

## Install and Run

### Requirements

- PHP 8.3 or newer
- Composer
- Node.js and npm
- A supported database, normally MySQL
- Laravel Herd or another local PHP web server

### Local Setup

1. Open the project folder.

```bash
cd propmanage
```

2. Install PHP and JavaScript packages:

```bash
composer install
npm install
```

3. Create the environment file:

```bash
cp .env.example .env
php artisan key:generate
```

4. Open `.env` and set the application and database values:

```env
APP_NAME=PropManage
APP_URL=https://propmanage.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=propmanage
DB_USERNAME=root
DB_PASSWORD=
```

Create the `propmanage` database in MySQL before continuing.

5. Run the database migrations and build frontend files:

```bash
php artisan migrate
npm run build
```

6. Create the first System Owner account:

```bash
php artisan app:bootstrap-system-owner
```

The command asks for a name, a phone number in `+254XXXXXXXXX` format, and a four-digit PIN.

7. Start or open the app.

When using Laravel Herd, open:

```text
https://propmanage.test
```

For development assets, run:

```bash
composer run dev
```

You can also use:

```bash
npm run dev
```

The default login page is `/login`.

## Database Tables

| Table | What it stores |
| --- | --- |
| `users` | User accounts, phone numbers, PINs, roles, and rental settings |
| `sessions` | Active web sessions |
| `cache` | Cached application values |
| `cache_locks` | Locks used for cached operations |
| `jobs` | Jobs waiting in the queue |
| `job_batches` | Groups of background jobs |
| `failed_jobs` | Failed background jobs |
| `properties` | Buildings or properties |
| `rental_units` | Individual units in properties |
| `tenants` | Tenant information |
| `leases` | Agreements linking tenants to rental units |
| `rent_payments` | Rent payments and payment references |
| `expenses` | Property and unit expenses |
| `audit_logs` | Important user actions |
| `user_creation_locks` | System lock used when creating the first account |

## Common Commands

```bash
php artisan migrate
php artisan migrate:rollback
php artisan optimize:clear
composer run dev
npm run build
```
