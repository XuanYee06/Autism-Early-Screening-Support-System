# AESSS – setup with Laragon + MySQL (database AESSS)

`.env` already points to MySQL: DB_DATABASE=AESSS, DB_USERNAME=root, DB_PASSWORD= (empty, Laragon default).

## Option A – recommended (keeps any data you already have)
1. Laragon: **Start All** (MySQL must be running).
2. Double-click **setup.bat** in this folder (or in the Laragon Terminal: `php artisan aesss:setup`).
   It creates the database AESSS if it is missing, adds every table and column, and adds the
   NGO staff account, M-CHAT-R questions, AAC picture cards and 6 therapists.
3. Run `php artisan serve` and open http://127.0.0.1:8000

Run setup.bat again whenever you copy in a new version of the code.
"Internal Server Error" pages that say *Table ... doesn't exist* or *Unknown column* mean this step was not run.

## Option B – import in phpMyAdmin (replaces the AESSS tables)
Open phpMyAdmin → **Import** → choose one file from `database/sql/` → **Import**:
- `AESSS.sql` – empty system with the required data only
- `AESSS_with_sample_data.sql` – plus 5 sample parents, 8 children, screenings and notifications

## Logins
- NGO staff: `ngo.staff@aesss.test` / `ChangeMe123` (choose **NGO Staff**)
- Sample parents (Option B with sample data): `parent@demo.my` / `Secret123`
- Therapists have no login; NGO staff manage them under **Therapists**.
