# 🎓 LearnHub — Online Learning Management System
### Built with HTML · CSS · PHP · JavaScript · MySQL

---

## 📁 Folder Structure

```
lms/
├── index.php            → Homepage
├── login.php            → Login
├── register.php         → Register
├── courses.php          → Browse & search courses
├── course.php           → Course detail + enroll
├── learn.php            → Lesson viewer
├── dashboard.php        → Student dashboard
├── my-courses.php       → My enrolled courses
├── instructor.php       → Instructor panel
├── admin.php            → Admin panel
├── profile.php          → User profile
├── setup.php            → ⚡ ONE-TIME setup (creates demo users)
├── database.sql         → Database schema
│
├── css/style.css        → All styles
├── js/main.js           → JS (tabs, modals, AJAX, quiz, toast)
│
├── php/
│   ├── logout.php
│   ├── mark_complete.php   (AJAX)
│   ├── submit_quiz.php     (AJAX)
│   └── delete_course.php
│
├── includes/
│   ├── db.php           → DB connection config
│   ├── auth.php         → Session helpers
│   ├── header.php       → Navbar
│   └── footer.php       → Footer
│
└── uploads/thumbnails/  → Course image uploads
```

---

## ⚙️ Setup — Step by Step

### 1. Requirements
- PHP 7.4+ (PHP 8.x recommended)
- MySQL 5.7+ / MariaDB 10+
- XAMPP / WAMP / LAMP / MAMP

---

### 2. Place files in web root
- **XAMPP** → `C:/xampp/htdocs/lms/`
- **WAMP**  → `C:/wamp/www/lms/`
- **Linux** → `/var/www/html/lms/`

---

### 3. Import the database

Open **phpMyAdmin** → click **Import** tab → select `database.sql` → click **Go**

Or via command line:
```bash
mysql -u root -p < database.sql
```

---

### 4. Configure database connection

Open `includes/db.php` and set your credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password (blank for XAMPP default)
define('DB_NAME', 'lms_db');
```

---

### 5. ⚡ Run the Setup Script (IMPORTANT!)

Visit in your browser:
```
http://localhost/lms/setup.php
```

Click **"Run Setup"** — this creates the 3 demo accounts with correct passwords.

> ⚠️ After setup, **delete or rename `setup.php`** for security.

---

### 6. Open the app!

```
http://localhost/lms/
```

---

## 🔑 Demo Accounts

| Role       | Email                  | Password   |
|------------|------------------------|------------|
| Admin      | admin@lms.com          | password   |
| Instructor | instructor@lms.com     | password   |
| Student    | student@lms.com        | password   |

---

## ✨ Features

**Students**
- Register, login, browse & search courses
- Filter by category, level, sort by popularity/rating
- Enroll in courses (free or paid)
- Watch video lessons (YouTube embed supported)
- Track lesson progress with progress bar
- Take quizzes with instant scoring
- Leave reviews & star ratings
- Personal dashboard with stats

**Instructors**
- Create & publish courses with thumbnail upload
- Add lessons with video URLs and text content
- Mark lessons as free preview
- View student counts and ratings

**Admins**
- Manage all users — change roles (student/instructor/admin)
- Manage all courses — change publish status
- Platform-wide statistics dashboard

---

## 🛠️ Tech Stack

| Technology     | Use                             |
|----------------|---------------------------------|
| PHP 7.4+       | Backend logic, auth, forms      |
| MySQL          | Database                        |
| HTML5          | Markup                          |
| CSS3           | Styling (custom, no framework)  |
| JavaScript     | AJAX, modals, tabs, quiz engine |
| Font Awesome   | Icons                           |
| Google Fonts   | Syne + DM Sans typography       |

---

## 🔒 Security Notes
- Passwords hashed with `password_hash()` (bcrypt)
- All queries use **prepared statements** (no SQL injection)
- All output uses `htmlspecialchars()` (no XSS)
- Session-based authentication

---

*LearnHub LMS — For educational use*
