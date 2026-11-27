# LTU Academics

**A Web-Based Academic Management System**

LTU Academics is a web-based academic management system developed as a
fourth-semester IT Engineering project at Lumbini Technological
University. It brings selected academic and administrative activities
into one centralized application.

The system provides separate access for **Administrators, Teachers, and
Students**. Each role has its own dashboard and permitted functions.

## Features

### Administrator

-   Manage administrator, teacher, and student accounts.
-   Manage faculties, classes, and subjects.
-   Manage student graduation and account status.
-   Manage notices and view assignment information.
-   Access attendance reports.

### Teacher

-   View a role-specific dashboard and assigned academic information.
-   Create and manage assignments for assigned subjects.
-   Review student assignment submissions and update submission status.
-   Publish notices for the permitted audience.
-   Record attendance by class, subject, batch, and date.
-   View attendance reports.

### Student

-   View notices and assignments available to them.
-   Submit assignment files with an optional note.
-   View attendance information and export attendance records.
-   View and update profile information and change their password.

## Technology Stack

  Technology              Purpose
  ----------------------- ----------------------------------
  PHP 8.3                 Server-side programming language
  Laravel 13              Backend application framework
  MySQL                   Relational database
  Blade                   Server-rendered view templates
  HTML, CSS, JavaScript   Browser interface
  Tailwind CSS 4          Interface styling
  Vite                    Frontend asset building
  Composer                PHP dependency management
  npm                     Frontend dependency management

The application follows Laravel's Model-View-Controller (MVC) structure.
Middleware is used to protect role-specific routes and check account
status.

## Requirements

Before setting up the project, make sure your development environment
has:

-   PHP 8.3 or a compatible version required by the project.
-   Composer.
-   MySQL.
-   Node.js and npm.
-   A web browser.

Use the PHP extensions required by the installed Laravel dependencies.

## Installation and Setup

Follow these steps to run the project locally.

### 1. Get the project files

Clone the repository or extract the project ZIP file, then open a
terminal in the project directory.

``` bash
cd path-to-project
```

### 2. Install PHP dependencies

``` bash
composer install
```

### 3. Configure the environment

Copy the example environment file:

``` bash
cp .env.example .env
```

Open `.env` and configure the database settings for your local MySQL
installation:

``` env
APP_NAME="LTU Academics"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ltu_academics
DB_USERNAME=your_database_username
DB_PASSWORD=your_database_password
```

Create a MySQL database named `ltu_academics`, or use another database
name and update `DB_DATABASE` accordingly.

Do not share or commit real database passwords, application keys, or
other secrets.

### 4. Generate the application key

``` bash
php artisan key:generate
```

### 5. Prepare the database

For a fresh database, run the migrations:

``` bash
php artisan migrate
```

If you have been provided with a project database backup, import that
backup into MySQL instead of assuming that migrations alone will
recreate its existing records.

### 6. Create the storage link

``` bash
php artisan storage:link
```

### 7. Install frontend dependencies

``` bash
npm install
```

### 8. Build frontend assets

``` bash
npm run build
```

### 9. Start the development server

``` bash
php artisan serve
```

Open the local address shown in the terminal. By default, Laravel
commonly serves the application at:

``` text
http://127.0.0.1:8000
```

Keep the terminal running while using the local development server.

## Project Structure

The project follows the standard Laravel directory organization.
Important areas include:

  Location                  Purpose
  ------------------------- --------------------------------------------
  `app/Http/Controllers/`   Request handling and application logic
  `app/Models/`             Eloquent models and database relationships
  `app/Http/Middleware/`    Role and account access checks
  `routes/web.php`          Web application routes
  `resources/views/`        Blade templates and user interface
  `database/migrations/`    Database table definitions
  `public/`                 Publicly served files and built assets
  `storage/`                Application-generated and uploaded files
  `resources/`              Frontend source assets and view resources

## Main Application Modules

-   **Authentication and dashboards:** Login, logout, password reset,
    and role-based dashboard redirection.
-   **User management:** Administrator account management for
    administrators, teachers, and students.
-   **Academic structure:** Faculty, class, and subject management.
-   **Notice management:** Notices with audience settings for relevant
    users.
-   **Assignment management:** Assignment creation, file attachments,
    student submissions, and submission review.
-   **Attendance management:** Attendance sessions and student
    attendance records, including present, absent, and late statuses.
-   **Attendance reports:** Attendance summaries and report access
    according to user roles.
-   **Profile and account:** Profile updates, password changes, account
    status, and student graduation status.

## Testing

The project team carried out manual checks of the application's main
functions and workflows. These included authentication, role-based
access, academic management, notices, assignments, submissions, and
attendance operations.

PHPUnit is included as a development dependency. A complete
project-specific automated test suite is not included in this project
package.

## Security and Configuration Notes

-   Keep `.env` private and do not publish real credentials.
-   Use `APP_DEBUG=false` in a production environment.
-   Configure a secure database account with only the permissions
    required by the application.
-   Back up the database and uploaded files regularly.
-   Review file permissions and application configuration before
    deployment.
-   Do not use a development server as a production hosting solution.

## Project Information

  Item            Details
  --------------- ----------------------------------------
  Project         LTU Academics
  Description     A Web-Based Academic Management System
  Institution     Lumbini Technological University
  Programme       IT Engineering
  Project Level   Fourth Semester

## Contributors

-   Aradhya Dev Nepal
-   Sanchit Chettri
-   Simran Budhathoki

## Acknowledgement

We acknowledge the Laravel, PHP, MySQL, Tailwind CSS, and Vite
communities for their documentation and learning resources, which
supported the development of this project.

------------------------------------------------------------------------

**LTU Academics --- Bringing academic activities together in one
platform.**
