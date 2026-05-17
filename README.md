# TalentBridge — Student Job Portal
## Web Engineering CEP · MUET Jamshoro · Semester 7

---

## Quick Setup (5 Minutes)

### Step 1 — Requirements
- XAMPP (PHP 8.0+ & MySQL 5.7+)
- Browser (Chrome / Firefox)

### Step 2 — Install
1. Copy the `student-job-portal/` folder to `C:\xampp\htdocs\`
2. Start **Apache** and **MySQL** in XAMPP Control Panel

### Step 3 — Database
1. Open `http://localhost/phpmyadmin`
2. Click **New** → name it `student_job_portal` → Create
3. Click the database → **Import** tab
4. Choose `database.sql` → click **Go**

### Step 4 — Configure
Open `php/config.php` and update if needed:
```php
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');        // your MySQL password (blank for XAMPP default)
```

### Step 5 — Run
Open: `http://localhost/student-job-portal/`

---

## Default Admin Login
- **Email:** `admin@jobportal.com`
- **Password:** `password`

> ⚠️ Change the admin password after first login in production!

---

## Project Structure
```
student-job-portal/
├── index.php               ← Public homepage
├── login.php               ← Login page
├── register.php            ← Registration (Student / Employer)
├── logout.php              ← Session destroy
├── database.sql            ← Full DB schema + seed
├── .htaccess               ← Apache security rules
│
├── css/
│   └── style.css           ← Complete design system
│
├── js/
│   └── main.js             ← Search, modals, validation
│
├── php/
│   ├── config.php          ← DB connection, helpers, session
│   └── navbar.php          ← Shared navigation component
│
├── student/
│   ├── dashboard.php       ← Student home + stats
│   ├── browse.php          ← Job search & filter
│   ├── job-detail.php      ← View job + apply form
│   ├── applications.php    ← Track application statuses
│   └── profile.php         ← Edit student profile
│
├── employer/
│   ├── dashboard.php       ← Employer home + stats
│   ├── post-job.php        ← Create / Edit job listing
│   ├── my-jobs.php         ← Manage all posted jobs
│   ├── applications.php    ← View & update applicants
│   └── profile.php         ← Edit company profile
│
├── admin/
│   ├── dashboard.php       ← Platform overview + alerts
│   ├── users.php           ← Ban / delete users
│   └── jobs.php            ← Flag / delete job posts
│
└── uploads/
    └── resumes/            ← Resume file storage (future)
```

---

## Tech Stack
| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3 (Custom vars), Bootstrap 5 CDN |
| Fonts | Syne (headings), DM Sans (body) via Google Fonts |
| Icons | Font Awesome 6.5 |
| Backend | PHP 8+ with PDO |
| Database | MySQL (5 tables, foreign keys, constraints) |
| Auth | Session-based with role checks |
| Server | Apache via XAMPP |

---

## Security Features
- PDO prepared statements (SQL Injection prevention)
- `htmlspecialchars()` on all output (XSS prevention)
- `password_hash()` / `password_verify()` (bcrypt)
- Role-based access control (student / employer / admin)
- Duplicate application prevention (UNIQUE constraint)
- Session validation on every protected page
- `.htaccess` security headers

---

## CEP Rubric Coverage
| Rubric | Feature | File(s) |
|---|---|---|
| R1 UI/UX | Responsive design, Bootstrap, custom CSS | css/style.css |
| R2 Auth | Register, Login, Sessions, Roles | login.php, register.php, php/config.php |
| R3 Jobs | Post, search, filter, deadline | student/browse.php, employer/post-job.php |
| R4 Apply | Apply, track status, admin moderation | student/applications.php, employer/applications.php, admin/ |
| R5 Viva | Be ready to explain each file's logic | All files |

---

## Database Tables
1. **users** — all accounts (student / employer / admin)
2. **student_profiles** — university, degree, skills, bio
3. **employer_profiles** — company name, industry, size
4. **jobs** — all listings with type, deadline, location
5. **applications** — student→job link with status tracking

---

*Built for Web Engineering Complex Engineering Problem · MUET Jamshoro 2025*
