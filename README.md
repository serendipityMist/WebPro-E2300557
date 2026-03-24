# EduSkill Marketplace System (EMS)
### Full-Stack Web Application — HTML/CSS/JS + PHP + MySQL

---

## Quick Setup Guide

### Requirements
- PHP 8.0+
- MySQL 5.7+ or MariaDB 10.4+
- Apache or Nginx (XAMPP / WAMP / MAMP recommended for local dev)

---

### Step 1 — Place Files
Copy the `ems/` folder into your web server root:
- XAMPP: `C:/xampp/htdocs/ems/`
- WAMP:  `C:/wamp64/www/ems/`
- Linux: `/var/www/html/ems/`

---

### Step 2 — Create Database
1. Open phpMyAdmin or MySQL CLI
2. Run the SQL file:
```sql
SOURCE /path/to/ems/database.sql;
```
Or import `database.sql` via phpMyAdmin → Import.

---

### Step 3 — Configure Database
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password
define('DB_NAME', 'ems_db');
define('APP_URL', 'http://localhost/ems');
```

---

### Step 4 — Create Uploads Directory
```bash
mkdir -p ems/uploads/providers
chmod 755 ems/uploads
```

---

### Step 5 — Access the App
- Homepage:         http://localhost/ems/
- Learner Login:    http://localhost/ems/auth/login.php
- Provider Login:   http://localhost/ems/auth/login_provider.php
- Officer Login:    http://localhost/ems/auth/login_officer.php

---

## Default Login Credentials

| Role            | Email / ID                  | Password   |
|-----------------|-----------------------------|------------|
| Ministry Officer| officer@ems.gov.my          | password   |
| Sample Learner  | ali@learner.com             | password   |

> To create a provider: register at `/auth/register_provider.php`, then approve via the Officer portal.

---

## Project Structure

```
ems/
├── index.php                   # Homepage
├── database.sql                # Full database schema + seed data
├── includes/
│   ├── config.php              # DB config, Auth class, helpers
│   ├── header.php              # Global navbar
│   ├── footer.php              # Global footer
│   └── sidebar.php             # Admin/Provider sidebar
├── assets/
│   ├── css/style.css           # Full design system (red/black theme + dark mode)
│   └── js/app.js               # Global JS (theme, modals, validation, etc.)
├── auth/
│   ├── login.php               # Learner login
│   ├── login_provider.php      # Provider login
│   ├── login_officer.php       # Officer login
│   ├── register.php            # Learner registration
│   ├── register_provider.php   # Provider registration (3-step)
│   ├── forgot_password.php     # Password reset (all 4 states)
│   └── logout.php
├── pages/
│   ├── courses.php             # Course browse with filters
│   ├── course_detail.php       # Course detail with tabs
│   ├── about.php               # About + contact form
│   ├── faq.php                 # FAQ with search + accordion
│   ├── 404.php                 # 404 error page
│   ├── learner/
│   │   ├── dashboard.php       # Learner dashboard
│   │   ├── enrolments.php      # My enrolments list
│   │   ├── enrol.php           # Payment + receipt
│   │   └── review.php          # Rate & review course
│   ├── provider/
│   │   ├── dashboard.php       # Provider dashboard
│   │   ├── courses.php         # Course management + drawer
│   │   ├── enrolments.php      # Enrolment list
│   │   ├── reports.php         # Analytics & charts
│   │   └── pending.php         # Registration pending page
│   └── officer/
│       ├── dashboard.php       # Officer dashboard
│       ├── providers.php       # Provider approvals + modal
│       └── analytics.php       # System-wide analytics
└── api/
    └── mark_complete.php       # Mark course as completed
```

---

## Features Implemented

### Public
- [x] Landing page with stats, featured courses, how it works
- [x] Course browse with search, filter by category/mode/price/rating
- [x] Course detail with tabs (Overview, Reviews, Provider)
- [x] FAQ with search and accordion
- [x] About & Contact page
- [x] 404 error page

### Authentication
- [x] Learner login + register
- [x] Provider login + 3-step registration
- [x] Officer login (separate secure portal)
- [x] Forgot password (all 4 states: request → sent → form → success)
- [x] Password strength meter + confirm match validation

### Learner
- [x] Dashboard with KPIs, enrolled courses, notifications, recommendations
- [x] My Enrolments with status filtering (In Progress / Completed)
- [x] Secure payment page with card form + receipt generation
- [x] Rate & Review (star rating + text, edit/update)

### Training Provider
- [x] Dashboard with KPIs, recent enrolments, revenue chart, top courses
- [x] Course Management (add/edit slide-in drawer, delete modal)
- [x] Enrolments list with filtering, search, export
- [x] Analytics & Reports with monthly charts
- [x] Registration pending status page

### Ministry Officer
- [x] Dashboard with pending alert, KPIs, 7-day activity chart
- [x] Provider Registrations (approve/reject with modal, reason capture)
- [x] System Analytics with enrolments chart, category donut, provider table

### Design System
- [x] Red & Black theme throughout
- [x] Light mode + Dark mode (sun/moon toggle, localStorage persistent)
- [x] Fully responsive (mobile, tablet, desktop)
- [x] Bootstrap 4 grid system
- [x] Consistent components: cards, tables, badges, alerts, modals, drawers
- [x] Toast notifications
- [x] Skeleton loaders
- [x] Sortable table columns
- [x] Pagination

---

## Technologies Used
- **Frontend**: HTML5, CSS3 (custom design system), JavaScript (ES6+), Bootstrap 4
- **Backend**: PHP 8.0+ (PDO, sessions, password hashing)
- **Database**: MySQL (PDO with prepared statements)
- **Charts**: Chart.js 4
- **Fonts**: Google Fonts — Poppins

---

## Security Features
- All inputs sanitised with `htmlspecialchars` + `strip_tags`
- Passwords hashed with `password_hash()` (bcrypt)
- PDO prepared statements (SQL injection prevention)
- Session-based authentication with role checks
- CSRF protection pattern ready for extension
