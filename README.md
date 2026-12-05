# CheckSerialNum

The PHP application keeps the browser-facing pages, templates, CSS, and JavaScript in `frontend/`. The `backend/` folder contains the API implementations, business rules, Oracle connection, and database schema. Both folders deploy together on the same PHP server.

## Set up Oracle

1. Use Oracle Database 19c or later and a dedicated, empty application schema in the target pluggable database (PDB). Give the user a tablespace quota and the `CREATE SESSION`, `CREATE TABLE`, and `CREATE TRIGGER` privileges. Use an `AL32UTF8` database character set for English and Arabic data.
2. Connect as the application schema owner in SQLcl, SQL*Plus, or SQL Developer. From the regenerated folder, run the script below in SQLcl or SQL*Plus. In SQL Developer, open the same file and choose **Run Script (F5)**.

   ```sql
   @backend/database/schema.sql
   ```

   The script creates the original 11 tables, their constraints, and the default Saudi regions. It is a one-time install script. Oracle assigns IDs and maintains the three `updated_at` columns. Field values from the original enum columns are enforced with check constraints.

## Configure and run PHP

Use PHP 8.1 or later with OCI8, the matching Oracle Client libraries, `mbstring`, `fileinfo`, and PHP sessions enabled. Set `upload_max_filesize` to at least `5M` and `post_max_size` to at least `6M`.

Set these environment variables for both the PHP worker and the command-line scripts.

| Variable | Value |
| --- | --- |
| `DB_CONNECT_STRING` | Oracle Easy Connect string such as `//db.example.com:1521/app_pdb`, or a configured Oracle Net service name |
| `DB_USER`, `DB_PASS` | Credentials for the application schema owner |
| `APP_KEY` | Stable secret of at least 32 characters. For a fresh install, generate one with `php -r "echo bin2hex(random_bytes(32));"`. |
| `CONTACT_EMAIL`, `CONTACT_PHONE` | Optional contact details displayed in the app |
| `TRUST_PROXY` | Optional. Set to `1` behind a trusted reverse proxy that sets the forwarded host and scheme headers. |

For a local test in PowerShell 7, set the variables in the same window where you will run PHP.

```powershell
$env:DB_CONNECT_STRING = '//db.example.com:1521/app_pdb'
$env:DB_USER = 'checkserialnum'
$env:DB_PASS = Read-Host 'Oracle password' -MaskInput
$env:APP_KEY = Read-Host 'Application key' -MaskInput
```

From the regenerated folder, create the initial admin and start a development server.

```text
php backend/bin/create-admin.php
php -d upload_max_filesize=5M -d post_max_size=6M -S localhost:8000 -t frontend/public
```

The admin script prompts for the account details and prints a generated password after the account is saved. Open [the local app](http://localhost:8000/) and sign in with that mobile number and password. For a disposable test schema, `php backend/bin/seed-demo.php` adds sample accounts, devices, and reports.

On the public server, serve only `frontend/public/` as the HTTPS document root. Keep PHP's standard server-side sessions and configure application logging through PHP. Oracle stores receipts and Commercial Registration documents as BLOBs. The browser uses the session cookie for sign-in and does not use Web Storage.

## Existing data

The schema script creates tables and seeds the regions. Existing MySQL records and uploaded files require a separate migration. Preserve record IDs and the original `APP_KEY` when importing existing National ID hashes. Match the region IDs before importing reports. Import old receipts and CR documents into the corresponding BLOB and MIME columns. The legacy path columns remain in the schema for migration. After importing explicit IDs, realign each affected Oracle identity with `START WITH LIMIT VALUE` before accepting new writes.


## Project team

- [@alsaihatim13-bot](https://github.com/alsaihatim13-bot)
- [@FaisalAlghamdi862](https://github.com/FaisalAlghamdi862)
- [@halswylm7-spec](https://github.com/halswylm7-spec)

- [Ali AlMubarak](https://github.com/i3lawy)
