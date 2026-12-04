# InfinityFree deployment

## Before building

1. Make sure the local app works under XAMPP.
2. Revoke and replace the Gmail app password previously stored in `.env`.
3. Obtain InfinityFree database values from MySQL Databases.
4. Confirm InfinityFree provides PHP 8.2 or newer for the account.

## Build the package

From the project root:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\build-infinityfree.ps1 `
  -Domain "https://your-domain.infinityfreeapp.com" `
  -DbHost "sqlXXX.infinityfree.com" `
  -DbName "if0_XXXXXXXX_wims" `
  -DbUser "if0_XXXXXXXX" `
  -DbPassword "database-password"
```

The script creates:

- `outputs/infinityfree/htdocs/` for direct FTP upload
- `outputs/infinityfree-wims.zip` containing the FTP directory

Before uploading, open `outputs/infinityfree/htdocs/laravel/.env` and verify every placeholder is replaced.

## Upload

1. Open InfinityFree File Manager or connect with FTP.
2. Upload the contents of `outputs/infinityfree/htdocs/` into the account's `htdocs/` directory.
3. Ensure these paths exist:
   - `htdocs/index.php`
   - `htdocs/.htaccess`
   - `htdocs/build/manifest.json`
   - `htdocs/laravel/.env`
   - `htdocs/laravel/vendor/autoload.php`
4. Set the FTP/uploaded folder permissions to allow Laravel writes:
   - `laravel/storage/` and all descendants: writable
   - `laravel/bootstrap/cache/`: writable

Do not upload the local `.env`, `node_modules/`, or test files. The package already separates them.

## Initialize the database

The package cannot run `php artisan migrate` through SSH on InfinityFree. Importing migrations as SQL is the preferred method.

To export the local database:

```powershell
mysqldump -u root wims > wims.sql
```

Import `wims.sql` through InfinityFree phpMyAdmin into the InfinityFree database. Verify that the SQL dump includes:

- migration tables
- users and seeded accounts
- inventory, maintenance, complaint, fee, and activity tables

If `mysqldump` is unavailable, run migrations locally against the InfinityFree database only after backing up and verifying the credentials.

## After upload

1. Visit `https://your-domain.infinityfreeapp.com/`.
2. Open an account page or log in.
3. Test inventory, maintenance, uploads, reports, and password reset email.
4. Confirm `laravel/.env` is inaccessible through a browser.
5. Delete any temporary migration or setup scripts immediately after use.

## Recommended `.env` settings

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.infinityfreeapp.com
QUEUE_CONNECTION=sync
CACHE_STORE=file
SESSION_DRIVER=file
DB_CONNECTION=mysql
DB_HOST=sqlXXX.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_XXXXXXXX_wims
DB_USERNAME=if0_XXXXXXXX
DB_PASSWORD=database-password
```

InfinityFree may restrict outbound SMTP. Gmail SMTP also requires an app password and may not be usable while hosting or anti-abuse rules block it.
