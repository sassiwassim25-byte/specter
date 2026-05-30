# Spectre — Build Progress

## Status: COMPLETE
## Last updated: 2026-05-25
## Current step: 15 of 15

### Completed Steps
- [x] Step 1 — `database/spectre.sql` (9 tables, 30 exercises, 8 products)
- [x] Step 2 — `includes/` (config template, PDO, auth, header, footer, navbar)
- [x] Step 3 — `assets/css/variables.css` + `global.css`
- [x] Step 4 — `index.php` landing page
- [x] Step 5 — `assessment.php` + `assessment.js` + `api/assessment-save.php`
- [x] Step 6 — `register.php`, `login.php`, `logout.php`
- [x] Step 7 — `goals.php`
- [x] Step 8 — `dashboard.php`
- [x] Step 9 — `workouts.php` + `api/workout-generator.php` + `api/workout-save.php`
- [x] Step 10 — `skills.php` + `api/skill-update.php`
- [x] Step 11 — `progress.php` + `progress-charts.js` + `api/progress-save.php`
- [x] Step 12 — `exercises.php` + client-side filter + modal
- [x] Step 13 — `calculators.php` + `calculators.js`
- [x] Step 14 — store pages + `api/cart-actions.php` + `includes/cart.php`
- [x] Step 15 — nav active states, auth/CSRF audit, mobile QA, error handling, README

### Visual Redesign Steps
- [x] Redesign Step 1 — CSS Variables & Core Design Tokens (`assets/css/variables.css`)
- [x] Redesign Step 2 — Animations Library (`assets/css/animations.css`)
- [x] Redesign Step 3 — Global Core Component Rewrite (`assets/css/global.css`)
- [x] Redesign Step 4 — Scroll & Number Count-up Observers (`assets/js/animations.js`)
- [x] Redesign Step 5 — Touch-enabled ES6 Carousel Class (`assets/js/carousel.js`)
- [x] Redesign Step 6 — Landing Page Redesign (`index.css` + custom sliders)
- [x] Redesign Step 7 — Assessment Redesign (`assessment.css` + custom card triggers)
- [x] Redesign Step 8 — Auth Pages Redesign (`auth.css` + staggered offsets)
- [ ] Redesign Step 9 — Dashboard Redesign (`dashboard.css` + sidebar responsive setup)
- [ ] Redesign Step 10 — Workouts Redesign (`workouts.css` + toggle styling)
- [ ] Redesign Step 11 — Skills Redesign (`skills.css` + stages check animation)
- [ ] Redesign Step 12 — Progress Redesign (`progress.css` + red datasets)
- [ ] Redesign Step 13 — Exercises Redesign (`exercises.css` + categories tabs)
- [ ] Redesign Step 14 — Calculators Redesign (`calculators.css` + doughnut charts)
- [ ] Redesign Step 15 — Store & Cart Redesign (`store.css` + size selections)
- [ ] Redesign Step 16 — Goals Redesign (`goals.css` + grid checkboxes)


### Mobile QA Checklist
- [x] Navbar collapses to hamburger below 768px
- [x] Assessment quiz steps stack vertically on mobile
- [x] Dashboard stat bar wraps to 2 columns on mobile
- [x] Product grid: 1 col mobile, 2 tablet, 4 desktop
- [x] Modals scroll when content overflows viewport
- [x] Calculator tabs scroll horizontally on small screens
- [x] Body min 14px, labels min 12px

### Auth Guards Verified
- [x] `dashboard.php` — `require_login()`
- [x] `goals.php` — `require_login()`
- [x] `workouts.php` — `require_login()`
- [x] `skills.php` — `require_login()`
- [x] `progress.php` — `require_login()`
- [x] `orders.php` — `require_login()`
- [x] `checkout.php` — `require_login()` (except order confirmation view)

### CSRF Verified
- [x] `register.php`, `login.php`, `goals.php`, `checkout.php` — `csrf_field()` + `verify_csrf()`
- [x] All `api/*.php` endpoints — token verified on POST

### Known Issues / Deferred
- Product images: picsum.photos CDN (needs internet)
- Google Fonts CDN may fail offline
- Exercise image files not bundled
- Store grid quick-add defaults to size M

### File Manifest

#### Root
| File | Description |
|------|-------------|
| `index.php` | Landing page |
| `assessment.php` | Body type quiz |
| `register.php` | User registration |
| `login.php` | User login + remember-me |
| `logout.php` | Session destroy |
| `goals.php` | Goal selection (protected) |
| `dashboard.php` | Personalized hub (protected) |
| `workouts.php` | Workout generator (protected) |
| `skills.php` | Skill progression (protected) |
| `progress.php` | Progress tracking (protected) |
| `exercises.php` | Exercise library |
| `calculators.php` | Fitness calculators |
| `store.php` | Product catalog |
| `product.php` | Product detail |
| `cart.php` | Shopping cart |
| `checkout.php` | Checkout + order confirmation |
| `orders.php` | Order history (protected) |
| `README.md` | Project documentation |
| `PROGRESS.md` | This file |
| `.gitignore` | Ignores `includes/config.php` |

#### database/
| File | Description |
|------|-------------|
| `spectre.sql` | Full schema, 30 exercises, 8 products |

#### includes/
| File | Description |
|------|-------------|
| `config.example.php` | Config template |
| `config.php` | Local DB credentials (gitignored) |
| `db.php` | PDO connection singleton |
| `auth.php` | Session, CSRF, remember-me, URL helpers |
| `cart.php` | Guest + DB cart, merge on login |
| `skills-data.php` | Skill stage definitions |
| `workout-helper.php` | Workout params, streak calculator |
| `header.php` | HTML head + main open |
| `footer.php` | Footer, spectreFetch(), toasts |
| `navbar.php` | Navigation with PHP_SELF active state |

#### api/
| File | Description |
|------|-------------|
| `assessment-save.php` | Save body type to session |
| `workout-generator.php` | Generate workout plan JSON |
| `workout-save.php` | Persist workout plan |
| `skill-update.php` | Update skill progression |
| `progress-save.php` | Log progress metric |
| `cart-actions.php` | Cart add/update/remove/list |

#### assets/css/
| File | Description |
|------|-------------|
| `variables.css` | Design tokens |
| `global.css` | Reset, typography, components, navbar, footer |
| `index.css` | Landing page |
| `assessment.css` | Quiz UI |
| `auth.css` | Auth + goals forms |
| `dashboard.css` | Dashboard layout |
| `workouts.css` | Workout generator accordion |
| `skills.css` | Skill cards |
| `progress.css` | Progress charts layout |
| `exercises.css` | Exercise library + modal |
| `calculators.css` | Calculator tabs |
| `store.css` | Store, cart, checkout, orders |

#### assets/js/
| File | Description |
|------|-------------|
| `assessment.js` | Body type quiz logic |
| `workouts.js` | Plan generate/save/regenerate |
| `skills.js` | Skill stage AJAX |
| `progress-charts.js` | Charts + log form |
| `exercises.js` | Client-side exercise filter |
| `calculators.js` | BMI, calories, protein, macros |
| `store.js` | Store category filter |
| `cart.js` | Cart update/remove |

#### assets/images/
| File | Description |
|------|-------------|
| `placeholder.svg` | Generic image placeholder |
