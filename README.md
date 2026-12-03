# LTU Academics
### A Web-Based Academic Management System

LTU Academics is a web-based academic management system developed as a fourth-semester IT Engineering project at **Lumbini Technological University (LTU), Nepal**.

The system provides a centralized platform for managing selected academic and administrative activities, including user accounts, academic structures, notices, assignments, submissions, and attendance records.

It provides role-based access for three categories of users: **Administrators, Teachers, and Students**. Each role has a dedicated dashboard and access to the functions permitted by its responsibilities.

---

## Table of Contents

- [Features](#features)
- [Technology Stack](#technology-stack)
- [System Architecture](#system-architecture)
- [Requirements](#requirements)
- [Installation and Setup](#installation-and-setup)
- [Environment Configuration](#environment-configuration)
- [Running the Application](#running-the-application)
- [Project Structure](#project-structure)
- [Security](#security)
- [Testing](#testing)
- [Project Information](#project-information)
- [Contributors](#contributors)
- [Acknowledgement](#acknowledgement)

---

## Features

### Administrator

- Manage administrator, teacher, and student accounts.
- Import users in bulk and review imported records before processing.
- Manage faculties, classes, and subjects.
- Manage student academic status, including graduation.
- Activate or deactivate user accounts.
- Create and manage notices.
- View assignment information.
- Access attendance reports and academic records.

### Teacher

- Access a dedicated teacher dashboard.
- View assigned academic information and teaching responsibilities.
- Create and manage assignments for assigned subjects.
- Review student assignment submissions.
- Update submission status and provide remarks where permitted.
- Publish notices for permitted audiences.
- Record attendance by class, subject, batch, and date.
- View attendance records and reports.

### Student

- Access a dedicated student dashboard.
- View notices and assignments available to them.
- Submit assignment files with optional notes.
- Track assignment submission status and teacher remarks.
- View attendance records.
- Export attendance information.
- View and update profile information.
- Change account passwords.

### General System Features

- Role-based authentication and authorization.
- Account-status validation.
- Profile image management.
- File upload and download functionality.
- Email notifications for account-status changes and student graduation.
- Responsive web interface.
- Database-backed academic information management.

---

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP 8.3+ | Server-side programming |
| Laravel 13 | Backend application framework |
| MySQL | Relational database management |
| Blade | Server-rendered templates |
| HTML5 | Web page structure |
| CSS3 | Interface styling |
| JavaScript | Client-side functionality |
| Tailwind CSS 4 | Utility-first CSS framework |
| Vite | Frontend asset development and building |
| Composer | PHP dependency management |
| Node.js and npm | JavaScript dependency management |

---

## System Architecture

The application follows the **Model-View-Controller (MVC)** architectural pattern provided by Laravel and uses an object-oriented programming approach.

The main architectural components are:

- **Model:** Represents application data, database relationships, and data-related operations using Laravel Eloquent ORM.
- **View:** Provides the user interface through Laravel Blade templates.
- **Controller:** Handles incoming requests, processes application logic, and coordinates interactions between models and views.
- **Middleware:** Controls access to protected routes through authentication, role verification, and account-status checks.
- **Database:** MySQL stores user accounts, academic information, notices, assignments, submissions, and attendance records.

The application separates presentation, application logic, and data storage to support maintainability and organized development.

---

## Requirements

Ensure the following software is installed before setting up the project:

- PHP 8.3 or a compatible version supported by the project dependencies.
- Composer.
- MySQL Server.
- Node.js and npm.
- Git (for cloning the repository).
- A modern web browser.

Required PHP extensions should be enabled according to Laravel and Composer dependency requirements.

---

## Installation and Setup

Follow these steps to run LTU Academics on a local development environment.

### 1. Clone the Repository

```bash
git clone <repository-url>
```

Navigate into the project directory:

```bash
cd "LTU Academics"
```

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Configure the Environment File

Create a local environment configuration file:

```bash
cp .env.example .env
```

Update the database configuration in `.env` according to your local MySQL installation.

### 4. Generate the Application Key

```bash
php artisan key:generate
```

### 5. Create the Database

Create a MySQL database for the application.

For example:

```sql
CREATE DATABASE ltu_academics;
```

Update the database credentials in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ltu_academics
DB_USERNAME=your_database_username
DB_PASSWORD=your_database_password
```

### 6. Run Database Migrations

For a fresh database:

```bash
php artisan migrate
```

If a database backup is provided, import it into MySQL according to the backup instructions instead of assuming migrations will restore existing records.

### 7. Create the Storage Link

```bash
php artisan storage:link
```

This creates the symbolic link required for accessing files stored on Laravel's public storage disk.

### 8. Install Frontend Dependencies

```bash
npm install
```

### 9. Build Frontend Assets

```bash
npm run build
```

---

## Environment Configuration

Additional environment settings may be required depending on the local setup.

### Application Configuration

```env
APP_NAME="LTU Academics"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
```

### Database Configuration

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ltu_academics
DB_USERNAME=your_database_username
DB_PASSWORD=your_database_password
```

### Email Configuration (Optional)

The application supports email notifications through Laravel's mail configuration.

For Gmail SMTP, configure the following settings using your own credentials:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_email@gmail.com
MAIL_PASSWORD=your_gmail_app_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your_email@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

Use a Gmail App Password where applicable. Never commit actual email credentials or other secrets to the repository.

After modifying environment configuration, clear the cached configuration:

```bash
php artisan config:clear
```

---

## Running the Application

Start the Laravel development server:

```bash
php artisan serve
```

By default, the application is available at:

**http://127.0.0.1:8000**

For frontend development with Vite, open another terminal window and run:

```bash
npm run dev
```

Keep both development processes running while working on the application.

---

## Project Structure

The project follows Laravel's standard directory organization.

```text
LTU Academics/
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   ├── Mail/
│   └── Models/
│
├── bootstrap/
│
├── config/
│
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/
│
├── public/
│   ├── build/
│   ├── images/
│   └── storage/
│
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│
├── routes/
│   └── web.php
│
├── storage/
│   ├── app/
│   ├── framework/
│   └── logs/
│
├── tests/
│
├── Documentations/
│
├── composer.json
├── package.json
├── artisan
└── README.md
```

**Important directories:**

| Directory | Description |
|---|---|
| `app/Models/` | Eloquent models and database relationships |
| `app/Http/Controllers/` | Application request handling and business logic |
| `app/Http/Middleware/` | Authentication, role, and account-status checks |
| `app/Mail/` | Email notification classes |
| `database/migrations/` | Database schema definitions |
| `resources/views/` | Blade templates and user interfaces |
| `resources/css/` | Frontend stylesheets |
| `resources/js/` | JavaScript source files |
| `routes/web.php` | Web application route definitions |
| `storage/` | Application logs and stored files |
| `public/` | Public entry point and publicly accessible assets |
| `Documentations/` | Project proposal, report, and presentation documents |

---

## Security

Security and access control are important parts of LTU Academics.

The application incorporates the following practices:

- Authentication for protected application areas.
- Role-based authorization for administrators, teachers, and students.
- Middleware-based account-status validation.
- Password hashing using Laravel's hashing facilities.
- Database operations through Laravel Eloquent ORM.
- Request validation before processing submitted data.
- Controlled file upload and download operations.
- Protection of application credentials through environment configuration.

The `.env` file contains environment-specific settings and must never be committed to the public repository.

For production deployment:

- Set `APP_ENV=production`.
- Set `APP_DEBUG=false`.
- Configure secure database credentials.
- Configure production email delivery.
- Use HTTPS.
- Review storage and file permissions.
- Maintain regular database and file backups.

---

## Testing

The project team performed manual testing of major application features and workflows, including:

- Authentication and role-based access.
- User and academic structure management.
- Bulk user import.
- Notice creation and management.
- Assignment creation and submission.
- Assignment review and status updates.
- Attendance recording and reporting.
- Student account-status changes and email notifications.

PHPUnit is included as a development dependency. Automated test coverage depends on the tests implemented in the project.

---

## Project Information

| Item | Details |
|---|---|
| Project Name | LTU Academics |
| Project Title | A Web-Based Academic Management System |
| Institution | Lumbini Technological University |
| Location | Nepalgunj, Banke, Nepal |
| Programme | B.Tech. in Information Technology Engineering |
| Project Level | Fourth Semester |
| Framework | Laravel 13 |
| Database | MySQL |

---

## Contributors

- **Aradhya Dev Nepal**
- **Sanchit Chettri**
- **Simran Budhathoki**

Developed as an academic project under the Department of IT Engineering, Lumbini Technological University.

---

## Acknowledgement

We would like to express our gratitude to Lumbini Technological University and the Department of IT Engineering for providing the opportunity to develop this project.

We also acknowledge the communities behind Laravel, PHP, MySQL, Tailwind CSS, and Vite for their documentation, tools, and learning resources, which supported the development of LTU Academics.

---

<p align="center">

**LTU Academics**

*Bringing academic activities together in one platform.*

Developed with dedication by the LTU Academics Project Team.

</p>