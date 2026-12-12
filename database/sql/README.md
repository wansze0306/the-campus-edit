# THE CAMPUS EDIT — Database SQL Scripts

Course: **BMIT3173 – Integrative Programming**  
Project: **THE CAMPUS EDIT**  
Source commit reference: `4a80637`

These files are **academic setup scripts** for database creation and initial data.  
They are **not** production, testing, or acceptance database dumps.

## 1. Required MySQL version

- **MySQL 8.4** (compatible with MySQL 8.x)
- Character set: **utf8mb4**
- Collation: **utf8mb4_unicode_ci**

## 2–4. Files and purpose

| File | Purpose |
|------|---------|
| `01_create_database.sql` | Creates `campus_event_system` if missing, then `USE`s it |
| `02_create_schema.sql` | Creates all tables, keys, indexes, and foreign keys from the Laravel migrations |
| `03_initial_data.sql` | Synthetic roles, categories, venues, organisations, demo users, and the Laravel `migrations` ledger |

## 5. Execution order (Method A)

Always run in this order:

```bash
mysql -u root -p < database/sql/01_create_database.sql
mysql -u root -p < database/sql/02_create_schema.sql
mysql -u root -p < database/sql/03_initial_data.sql
```

## 6. Character encoding

Scripts set `utf8mb4`. Import clients should also use UTF-8 (for example `mysql --default-character-set=utf8mb4`).

## 7. Connecting Laravel

Example `.env` values after Method A:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=campus_event_system
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

Also configure a local `APP_KEY`, `SERVICE_API_KEY`, and `ATTENDANCE_QR_SECRET` in `.env` (never commit real secrets). See `.env.example`.

## 8. Relationship to Laravel migrations

The schema in `02_create_schema.sql` was generated from the project's **19 Laravel migrations** against an isolated MySQL 8.4 container. It must stay consistent with `database/migrations/`.

Normal day-to-day development should continue to use Laravel migrations when the schema evolves.

## 9. Avoid duplicate schema setup

**Do not** import `02_create_schema.sql` and then run `php artisan migrate` against an **empty** `migrations` table on the same database. That would try to create tables that already exist.

Method A populates the `migrations` ledger in `03_initial_data.sql` so Laravel treats the current migrations as already applied.

## 10. Future development

After the SQL install, new schema changes should be added as **new** Laravel migration files and applied with `php artisan migrate` as usual.

---

## Two supported setup methods

### METHOD A — SQL Installation (lecturer checklist)

1. Install MySQL 8.4.
2. Import `01` → `02` → `03` in order.
3. Point Laravel `.env` at `campus_event_system`.
4. Generate local secrets (`php artisan key:generate`, set service keys).
5. Run `php artisan storage:link` if needed.
6. Do **not** re-run the historical CREATE migrations for tables already present.

Optional: `php artisan migrate` should report nothing pending after Method A (ledger is filled).

### METHOD B — Laravel Installation (developer workflow)

1. Create an empty database (you may still run `01_create_database.sql`, or create the DB manually).
2. Configure `.env`.
3. Run:

```bash
php artisan migrate
php artisan db:seed
```

4. Do **not** also import `02_create_schema.sql` into the same database afterward.

Use **either** Method A **or** Method B for the initial schema — not both on the same empty ledger.

---

## Synthetic demo accounts (Method A / seeders)

Local academic demonstration only:

| Email | Role | Password (demo only) |
|-------|------|----------------------|
| `admin@campusedit.test` | Administrator | `Admin@Campus2026` |
| `clubrep@campusedit.test` | Club Representative | `Campus2026` |
| `partner@campusedit.test` | External Organisation | `Campus2026` |
| `student@campusedit.test` | Student | `Campus2026` |

Never reuse these credentials on an Internet-facing deployment.

## What these scripts are not

- Not a dump of `campus_event_system_testing`
- Not a dump of `campus_event_system_acceptance`
- Not a dump of a production database
- Not a substitute for keeping Laravel migrations in source control
