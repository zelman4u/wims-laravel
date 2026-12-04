# WIMS — Valley View Township

A complete Laravel 12 Warehouse Inventory and Maintenance System using PHP, MySQL, Bootstrap, and XAMPP.

## Render deployment

The repository includes a Docker-based Render blueprint in `render.yaml`. On Render:

1. Create or import a public GitHub repository.
2. Choose **New > Blueprint** and select this repository.
3. Supply `APP_URL`, database host, database name, database username, and database password.
4. Import the project database into that external MySQL database before the first deployment.
5. The container runs `php artisan migrate --force` on startup.

## XAMPP installation

1. Copy this `wims` folder to `C:\xampp\htdocs\wims`.
2. Start Apache and MySQL in XAMPP Control Panel.
3. Create an empty database named `wims` in phpMyAdmin.
4. Copy `.env.example` to `.env` and confirm the MySQL settings. A standard XAMPP setup uses user `root` with a blank password.
5. Open a terminal in the project and run:

```powershell
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php -d upload_max_filesize=5M -d post_max_size=6M artisan serve
```

6. Visit `http://127.0.0.1:8000`. For direct Apache hosting, point a virtual host to the `public` directory.

Administrator login: `admin@wims.local` / `Admin123!`

Other seeded accounts use `Password123!`: `president@wims.local`, `maintenance@wims.local`, `inventory@wims.local`, and `homeowner@wims.local`.

## Modules

- Role-based login and user administration
- Complaint intake, evidence uploads, approval, and monitoring
- Job orders, technician assignment, and maintenance history
- Inventory items, receiving, job-linked issuance, returns, and adjustments
- Transaction-safe stock validation with row locking
- Low-stock and job-cost reports
- Assets, preventive schedules, suppliers, and audit-log database foundations

Run the automated checks with `php artisan test`.
