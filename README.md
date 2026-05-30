# Spectre

Personalized calisthenics training platform — body type assessment, custom workout plans, skill progression, progress tracking, exercise library, fitness calculators, and branded apparel store.

## Tech Stack

| Layer | Technology |
|-------|------------|
| Frontend | HTML5, CSS3, Vanilla JavaScript (ES6+) |
| Backend | PHP 8.0+ |
| Database | MySQL 8.0+ |
| Charts | Chart.js (CDN) |
| Local server | XAMPP 8.x or Laragon 6.x |

No frameworks, no jQuery, no Bootstrap.

## Prerequisites

- PHP 8.0+ with PDO MySQL extension enabled
- MySQL 8.0+ (or MariaDB 10.4+)
- Apache web server
- Modern browser with JavaScript enabled

## Local Setup

### 1. Copy project

Place the project folder in your web root:

- XAMPP: `C:\xampp\htdocs\pfe wassim\`
- Laragon: `C:\laragon\www\pfe wassim\`

### 2. Create the database

Start **MySQL** in XAMPP/Laragon, then import the schema:

**PowerShell (XAMPP):**
```powershell
Get-Content "C:\xampp\htdocs\pfe wassim\database\spectre.sql" -Raw | C:\xampp\mysql\bin\mysql.exe -u root
```

**Or phpMyAdmin:** Import `database/spectre.sql`

This creates the `spectre` database with 9 tables, 30 exercises, and 8 products.

### 3. Configure the app

```powershell
copy includes\config.example.php includes\config.php
```

Edit `includes/config.php`:

| Setting | Typical value |
|---------|---------------|
| `DB_HOST` | `localhost` |
| `DB_NAME` | `spectre` |
| `DB_USER` | `root` |
| `DB_PASS` | `` (empty on XAMPP) |
| `BASE_PATH` | `` (empty = auto-detect from URL) |
| `REMEMBER_SECRET` | any long random string |

### 4. Run

Start **Apache** + **MySQL**, then open:

```
http://localhost/pfe%20wassim/
```

## User Flow

1. **Landing** → Take body type assessment
2. **Register** → Set goals
3. **Dashboard** → Generate workouts, track skills & progress
4. **Store** → Browse apparel, checkout (login required)

## Pages

| Page | Auth | Description |
|------|------|-------------|
| `index.php` | Public | Landing page — hero, features, testimonials, store preview |
| `assessment.php` | Public | 10-question body type quiz (ectomorph / mesomorph / endomorph) |
| `register.php` | Public | Account creation with body type from quiz |
| `login.php` | Public | Login with optional 30-day remember-me |
| `logout.php` | Public | Session destroy + redirect home |
| `goals.php` | Protected | Skill & fitness goal selection after registration |
| `dashboard.php` | Protected | Personalized hub — stats, recommendations, charts, skill status |
| `workouts.php` | Protected | Workout generator — frequency, duration, focus |
| `skills.php` | Protected | 5 skill progression tracks with stage checkboxes |
| `progress.php` | Protected | Log metrics, Chart.js trends, personal records |
| `exercises.php` | Public | Searchable exercise library with detail modal |
| `calculators.php` | Public | BMI, calories (Mifflin-St Jeor), protein, macros |
| `store.php` | Public | Product grid with category filters |
| `product.php` | Public | Product detail, size selector, add to cart |
| `cart.php` | Public | Cart management (session or DB) |
| `checkout.php` | Protected | Shipping form, place order |
| `orders.php` | Protected | Order history with expandable item details |

## API Endpoints

All endpoints return JSON: `{ "success": bool, "message": string, "data": mixed }`

| Endpoint | Method | Auth | Description |
|----------|--------|------|-------------|
| `api/assessment-save.php` | POST | Public | Save body type to session |
| `api/workout-generator.php` | POST | Required | Generate personalized workout plan |
| `api/workout-save.php` | POST | Required | Save plan to `workouts` table |
| `api/skill-update.php` | POST | Required | Update skill progression stage |
| `api/progress-save.php` | POST | Required | Log progress metric |
| `api/cart-actions.php` | POST | Public | Add / update / remove cart items |

## Project Structure

```
spectre/
├── index.php, assessment.php, register.php, login.php, logout.php
├── goals.php, dashboard.php, workouts.php, skills.php, progress.php
├── exercises.php, calculators.php
├── store.php, product.php, cart.php, checkout.php, orders.php
├── api/                    — JSON endpoints
├── assets/css/             — variables.css, global.css, page CSS
├── assets/js/              — Page scripts
├── assets/images/          — Placeholder SVG
├── includes/               — config, db, auth, cart, layout partials
├── database/spectre.sql    — Schema + seed data
├── PROGRESS.md             — Build log
└── README.md               — This file
```

## Security

- PDO prepared statements only
- `password_hash` / `password_verify` (BCRYPT)
- CSRF tokens on all POST forms and API calls
- `htmlspecialchars` + `strip_tags` on user input
- `require_login()` on protected pages
- DB credentials in gitignored `includes/config.php`

## Known Issues & Limitations

- **Product images** use [picsum.photos](https://picsum.photos) placeholders — requires internet.
- **Google Fonts** (Inter) loaded from CDN — fails offline; system fonts used as fallback.
- **Store quick-add** on grid uses default size **M** — use product page for size selection.
- **Exercise images** in DB are placeholder paths; no image files on disk.
- **Checkout** requires login (orders tied to user accounts).
- **`BASE_PATH`** auto-detects from URL when left empty in `config.php`.

## Build Status

**COMPLETE** — see [PROGRESS.md](PROGRESS.md) for full file manifest.
