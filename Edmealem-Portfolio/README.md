# Edmealem Ferede – Personal Portfolio Website

A responsive, database-driven personal portfolio website developed using **PHP, MySQL, HTML5, CSS3, and JavaScript**. The website showcases professional information, education, technical skills, projects, work experience, services, and contact information.

It also includes an administrative dashboard that allows the website owner to manage portfolio content without directly editing the source code.

---

## 📌 Project Overview

The purpose of this project is to create a professional online presence where visitors can learn about my educational background, technical abilities, professional experience, and development projects.

The website provides two main interfaces:

1. **Public Portfolio:** Allows visitors to explore my professional profile and contact me.
2. **Admin Dashboard:** Allows the administrator to manage website content and incoming messages.

## ✨ Features

### 1. Public Portfolio

- Responsive and modern user interface.
- Dark mode and light mode.
- Mobile-friendly navigation menu.
- Professional introduction and profile information.
- About Me section.
- Education history.
- Technical skills organized by category.
- Professional services.
- Featured projects with descriptions and technologies.
- Work experience.
- Downloadable CV.
- Contact form.
- Social media integration.
- Smooth scrolling and interactive elements.

### 2. Admin Dashboard

- Secure administrator login.
- Dashboard overview and statistics.
- Profile management.
- Profile image upload.
- CV upload.
- Project management.
- Skills management.
- Education management.
- Experience management.
- Services management.
- Contact message management.
- Read and unread message status.
- Message deletion.
- Responsive administration interface.

### 3. Social Media Integration

Visitors can connect through the available social media profiles.

| Platform | Profile |
|---|---|
| GitHub | [GitHub Profile](https://github.com/edmealemferede16) |
| Telegram | [@Edmealem16](https://t.me/Edmealem16) |

Additional social media platforms can be integrated as profile links become available.

### 4. Security Features

- PHP session-based authentication.
- Password-based administrator authentication.
- CSRF token validation.
- PDO prepared statements.
- Output escaping with `htmlspecialchars()`.
- Server-side form validation.
- File upload validation.
- Restricted upload file types.
- POST-based deletion operations.
- Session destruction during logout.

---

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and responsive design |
| JavaScript | Interactivity and dynamic behavior |
| PHP | Server-side programming |
| MySQL | Database management |
| PDO | Secure database communication |
| Font Awesome | Icons |
| XAMPP | Local development environment |
| Apache | Local web server |

---

## 📂 Project Structure

```text
Edmealem-Portfolio/
│
├── admin/
│   ├── includes/
│   │   ├── header.php
│   │   ├── sidebar.php
│   │   └── footer.php
│   │
│   ├── projects/
│   ├── skills/
│   ├── education/
│   ├── experience/
│   ├── services/
│   ├── messages/
│   ├── profile/
│   │
│   ├── auth.php
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   └── admin-style.css
│
├── config/
│   └── database.php
│
├── images/
│   ├── profile.jpg
│   ├── project1.jpg
│   ├── project2.jpg
│   └── project3.jpg
│
├── uploads/
│   ├── profile/
│   └── projects/
│
├── index.php
├── contact.php
├── style.css
├── script.js
├── cv.pdf
└── README.md
```

*Note: The project structure may contain additional files depending on the implemented modules.*

---

## 💻 Installation and Setup

### Requirements

Before installing the project, ensure you have:

- Windows, Linux, or macOS.
- XAMPP or another PHP development environment.
- Apache Web Server.
- MySQL or MariaDB.
- PHP with PDO MySQL support.
- A modern web browser.

### Step 1: Install XAMPP

Download and install XAMPP:

https://www.apachefriends.org/

Start the following services from the XAMPP Control Panel:

- Apache
- MySQL

### Step 2: Copy the Project

Copy the project folder into the XAMPP `htdocs` directory.

```text
C:\xampp\htdocs\Edmealem-Portfolio\
```

### Step 3: Create the Database

Open phpMyAdmin:

http://localhost/phpmyadmin/

Create a database named:

```sql
CREATE DATABASE edmealem_portfolio
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

### Step 4: Create Database Tables

Import the project's database SQL file if available.

The database should contain the following tables:

- `admins`
- `profile`
- `projects`
- `skills`
- `education`
- `experience`
- `services`
- `messages`

The `profile` table can include social media fields such as:

```sql
ALTER TABLE profile
ADD COLUMN social_github VARCHAR(255) NULL,
ADD COLUMN social_linkedin VARCHAR(255) NULL,
ADD COLUMN social_facebook VARCHAR(255) NULL,
ADD COLUMN social_instagram VARCHAR(255) NULL,
ADD COLUMN social_x VARCHAR(255) NULL,
ADD COLUMN social_youtube VARCHAR(255) NULL,
ADD COLUMN social_tiktok VARCHAR(255) NULL,
ADD COLUMN social_telegram VARCHAR(255) NULL,
ADD COLUMN social_whatsapp VARCHAR(255) NULL;
```

**Important:** Run this migration only if these columns do not already exist.

### Step 5: Configure Database Connection

Open:

```text
config/database.php
```

Configure the database connection using your local MySQL credentials.

Example:

```php
<?php

$host = 'localhost';
$dbname = 'edmealem_portfolio';
$username = 'root';
$password = '';

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    error_log($e->getMessage());

    exit('Database connection failed.');

}
```

Use the actual credentials configured on your server.

### Step 6: Configure Administrator Account

Create an administrator account in the `admins` table.

The password must be generated using PHP's `password_hash()` function.

Example:

```php
<?php

echo password_hash('YOUR_SECURE_PASSWORD', PASSWORD_DEFAULT);
```

Insert the generated hash into the database:

```sql
INSERT INTO admins (username, password)
VALUES ('admin', 'YOUR_GENERATED_PASSWORD_HASH');
```

Replace the placeholder with the generated password hash.

### Step 7: Create Upload Directories

Ensure these directories exist:

```text
uploads/profile/
uploads/projects/
```

The web server must have appropriate permissions to write uploaded files.

### Step 8: Run the Website

Open your browser and visit:

**Public Website:**

http://localhost/Edmealem-Portfolio/

**Admin Login:**

http://localhost/Edmealem-Portfolio/admin/login.php

---

## 🗄️ Database Design

The application uses a relational MySQL database.

| Table | Description |
|---|---|
| `admins` | Stores administrator login information |
| `profile` | Stores personal and professional profile information |
| `projects` | Stores portfolio projects |
| `skills` | Stores technical skills and categories |
| `education` | Stores academic qualifications |
| `experience` | Stores professional experience |
| `services` | Stores professional services |
| `messages` | Stores messages submitted through the contact form |

---

## 📱 Contact and Social Media

Visitors can contact me through the website contact form or connect through my social media profiles.

- **GitHub:** https://github.com/edmealemferede16
- **Telegram:** https://t.me/Edmealem16

Telegram username: `Edmealem16`

---

## 🎨 Website Interface

The website includes:

- Professional homepage.
- Responsive navigation.
- Dark and light themes.
- Portfolio project cards.
- Education and experience sections.
- Interactive social media cards.
- Contact form.
- Administrative dashboard.

---

## 🔒 Security Considerations

For production deployment:

1. Use HTTPS.
2. Store passwords using secure password hashing.
3. Protect administrative routes with authentication.
4. Validate and sanitize all user-submitted information.
5. Validate uploaded files on the server.
6. Disable public directory listing.
7. Keep PHP and database software updated.
8. Do not expose database credentials or sensitive error messages.
9. Use a strong administrator password.
10. Configure backups for the database and uploaded files.

---

## 🚀 Future Improvements

Potential future enhancements include:

- Email notifications for incoming messages.
- Advanced portfolio search and filtering.
- Project categories.
- Improved dashboard analytics.
- Website SEO improvements.
- Online hosting and domain integration.
- Additional social media platforms.
- Database backup and restore functionality.

---

## 👨‍💻 Developer

**Edmealem Ferede**

Information Technology Professional | Web Developer | IT Support Specialist

**Education:** Bachelor of Science in Information Technology

**University:** Jimma University

**Graduation:** July 2024

### Connect With Me

- GitHub: https://github.com/edmealemferede16
- Telegram: https://t.me/Edmealem16

---

## 📄 License

This project is developed as a personal portfolio website.

All rights to original personal content, project materials, and branding belong to their respective owners. Third-party libraries and resources remain subject to their own licenses.

---

**Built with PHP, MySQL, HTML, CSS, and JavaScript.**