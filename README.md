# ExamPortal Pro — Online Examination System
## Complete Setup Guide for XAMPP

---

## 📁 FOLDER STRUCTURE
```
exam_system/
├── index.php              ← Login page
├── register.php           ← Registration handler
├── logout.php             ← Logout
├── database.sql           ← ⭐ RUN THIS FIRST in phpMyAdmin
├── includes/
│   └── config.php         ← DB config (edit host/user/pass)
├── admin/
│   ├── dashboard.php      ← Admin home
│   ├── exams.php          ← Manage exams
│   ├── create_exam.php    ← Create new exam
│   ├── add_questions.php  ← Add questions to exam
│   ├── subjects.php       ← Manage subjects
│   ├── students.php       ← Manage students
│   └── results.php        ← View all results
└── student/
    ├── dashboard.php      ← Student home
    ├── take_exam.php      ← Live exam interface
    └── result.php         ← Result after exam
```

---

## ⚡ QUICK SETUP (5 Minutes)

### Step 1: Install XAMPP
Download and install XAMPP from https://www.apachefriends.org

### Step 2: Place Project
Copy `exam_system` folder to:
```
C:\xampp\htdocs\exam_system
```

### Step 3: Start XAMPP
Open XAMPP Control Panel → Start **Apache** and **MySQL**

### Step 4: Create Database
1. Open browser → go to `http://localhost/phpmyadmin`
2. Click **"SQL"** tab at the top
3. Copy and paste the entire contents of `database.sql`
4. Click **"Go"** to execute

### Step 5: Configure Database
Open `includes/config.php` and verify:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // Your MySQL username
define('DB_PASS', '');           // Your MySQL password (empty by default)
define('DB_NAME', 'exam_system');
define('SITE_URL', 'http://localhost/exam_system');
```

### Step 6: Access the System
Open: `http://localhost/exam_system`

---

## 🔑 DEFAULT LOGIN CREDENTIALS

| Role    | Email                | Password |
|---------|---------------------|----------|
| Admin   | admin@exam.com      | password |
| Student | student@exam.com    | password |

---

## 🚀 HOW TO USE

### As Admin:
1. Login with admin credentials
2. Go to **Subjects** → Add subjects
3. Go to **Exams** → Create Exam
4. Fill in exam details (title, duration, marks, schedule)
5. Click **"Save & Add Questions"**
6. Add MCQ, True/False, or Subjective questions
7. Activate the exam
8. View results in **Results** section

### As Student:
1. Register or login with student credentials
2. See available exams on Dashboard
3. Click **"Start Exam"**
4. Answer questions using the timer
5. Navigate questions with sidebar
6. Click **"Submit Exam"** when done
7. View detailed results immediately

---

## ✨ FEATURES

- ✅ Secure login with CSRF protection
- ✅ Admin & Student role-based access
- ✅ Create MCQ, True/False, Short Answer, Long Answer questions
- ✅ Countdown timer with auto-submit
- ✅ Question navigator sidebar
- ✅ Shuffle questions & options
- ✅ Instant auto-grading for objective exams
- ✅ Detailed result with answer review
- ✅ Grade calculation (A+, A, B, C, D, F)
- ✅ Negative marking support
- ✅ Multiple attempt control
- ✅ Exam scheduling (start/end time)
- ✅ Student management (enable/disable)
- ✅ Admin dashboard with stats
- ✅ Beautiful dark UI with animations
- ✅ Mobile responsive

---

## 🔒 SECURITY FEATURES
- CSRF token validation on all forms
- Password hashing with bcrypt
- Session-based authentication
- SQL injection prevention with prepared statements
- XSS prevention with htmlspecialchars
- Session timeout (30 minutes)
- Role-based access control

---

## 🛠 TROUBLESHOOTING

**Database connection failed:**
- Make sure MySQL is running in XAMPP
- Check DB_USER and DB_PASS in config.php

**Page not found:**
- Make sure folder is named exactly `exam_system`
- Placed in `C:\xampp\htdocs\`

**Login not working:**
- Make sure you ran database.sql first
- Default password is `password` (not `admin@123`)

---

Built with PHP, MySQL, HTML, CSS, JavaScript
No external dependencies required!
