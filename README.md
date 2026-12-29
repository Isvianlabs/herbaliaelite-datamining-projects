# Herbalia Elite

Demo full-stack wellness network/MLM app for the UAS project. The existing CI4 application at the repository root is the `web-ci4` component; the SQL schema and Python ML service live in `database/` and `ml-service/`.

## Stack

- CodeIgniter 4 / PHP 8.2+ (the installed CI4 4.7 appstarter requires PHP 8.2+)
- MySQL database `herbalia_elite`
- FastAPI + scikit-learn K-Means + mlxtend FP-Growth, default API port `8000`
- Tailwind CSS CDN and Chart.js CDN

## Run locally (Windows / Laragon)

1. Create the database and tables:

   ```powershell
   Get-Content database\herbalia_elite.sql | mysql -u root -p
   ```

2. Copy `env` to `.env`. Set the CI4 connection and base URL:

   ```ini
   CI_ENVIRONMENT = development
   app.baseURL = 'http://localhost:8080/'
   database.default.hostname = 127.0.0.1
   database.default.database = herbalia_elite
   database.default.username = root
   database.default.password =
   database.default.DBDriver = MySQLi
   ```

   Set `ML_SERVICE_URL` if the FastAPI service is not on `http://127.0.0.1:8000`.

3. Install Python dependencies and seed the demo database (roughly 2,500 transactions and 5,500 details):

   ```powershell
   py -m venv .venv
   .\.venv\Scripts\Activate.ps1
   python -m pip install -r ml-service\requirements.txt
   python ml-service\seed_data.py
   ```

   `seed_data.py` and the API read `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, and `DB_NAME`. Defaults are `127.0.0.1:3306`, `root`, an empty password, and `herbalia_elite`.

4. Start the machine-learning API and CI4 web server in separate PowerShell windows:

   ```powershell
   uvicorn main:app --app-dir ml-service --host 127.0.0.1 --port 8000
   ```

   ```powershell
   php spark serve --host 127.0.0.1 --port 8080
   ```

5. Open `http://127.0.0.1:8080/login`.

Demo accounts use password `password123`:

- Admin: `admin@herbalia.id`
- Member: `member1@herbalia.id` through `member600@herbalia.id`

The database import intentionally recreates the project tables. Run it before seeding, and do not import it into a database containing data you need to keep.

## Project layout

- `database/herbalia_elite.sql`: 10-table schema and five cluster reward tiers.
- `ml-service/requirements.txt`: Python dependencies.
- `ml-service/seed_data.py`: repeatable dummy-data generator and bcrypt-compatible demo passwords.
- `ml-service/main.py`: `/health`, `/api/run-kmeans`, and `/api/run-fpgrowth`.
- `app/Config/Routes.php`: login, role-protected admin, and role-protected member routes.
- `app/Models/`: ten models corresponding to the application tables.
- `app/Controllers/`: Auth, Admin, and Member feature controllers (plus the CI4 starter Home route).

## Pengaturan Grand Reward Villa

Syarat kelayakan Grand Reward 1 Unit Villa dikonfigurasi di `app/Config/RewardRules.php`:

- Klaster 5 Crown Director.
- Minimal 5 direct aktif.
- Pembelian pribadi minimal Rp 25.000.000.
- Omzet jaringan kumulatif minimal Rp 5.000.000.000.
- BV jaringan kumulatif minimal 2.000.000.
- Masa aktif member minimal 18 bulan.
- Dana cadangan Villa minimal 120% nilai Villa.

Klaim Villa ditolak oleh sistem jika syarat tersebut belum lengkap. Admin juga memvalidasi kelayakan sebelum persetujuan.
- `app/Views/`: dark-mode login, admin dashboard, member portal/store, cart, and history pages.

## Notes

- K-Means stores each run and the member assignment snapshot, then updates `users.current_cluster_id`.
- FP-Growth reads paid transaction baskets, stores one-product-to-one-product rules, and exposes support, confidence, lift, and action labels to both portals.
- Every submitted form includes the CI4 CSRF token; admin/member route groups are protected by the session role filter.
- Tailwind and Chart.js are loaded from their CDNs, so those UI assets require network access in the browser.
