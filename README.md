# Visitor Management System (CVM)

A PHP-based visitor management system for tracking and managing guests, visitors, and their check-in/check-out activity within an organization.

## Features

- **Visitor Registration** — Register visitors with name, phone, email, photo, national ID, purpose, host details, and badge number
- **Check-in / Check-out** — Quick check-in and check-out workflows with automatic timestamp capture
- **Status Tracking** — Visitors tracked as `pending`, `checked_in`, or `checked_out`
- **Search & Filtering** — Search by name, phone, email, badge number, or national ID; filter by status
- **Bulk Actions** — Select and delete multiple visitors at once
- **Data Export** — Export visitor data to CSV
- **Activity Log** — Full audit trail of all visitor and admin actions
- **Role-based Access** — Admin and receptionist roles with different permission levels
- **Responsive UI** — Modern dashboard layout with sidebar navigation, dark mode support, and mobile-friendly design
- **Photo Uploads** — Capture or upload visitor photos
- **Email Notifications** — SMTP-based email for password resets and OTP verification
- **Dashboard Analytics** — Real-time stats on visitors, check-ins, and pending approvals
- **Pagination & Sorting** — Sortable table columns with paginated results

## Tech Stack

| Layer     | Technology                           |
|-----------|--------------------------------------|
| Backend   | PHP 8.x (native, no framework)       |
| Database  | MySQL / MariaDB                      |
| Frontend  | Bootstrap 5.3 (scoped), custom CSS   |
| Icons     | Font Awesome 6                       |
| Charts    | Chart.js                             |
| Email     | PHPMailer via SMTP (Gmail)           |
| Build     | PostCSS + postcss-prefix-selector    |

## Requirements

- PHP 8.0 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache with `mod_rewrite` (or equivalent)
- Composer (optional, for PHPMailer)

## Installation

### 1. Clone or copy files

Place the project in your web server's document root (e.g., `htdocs/cvm-main`).

### 2. Create the database

Import the schema file:

```sql
mysql -u root -p < database.sql
```

This creates the `visitor_management1` database with all required tables and a default admin account.

Database connection defaults (edit `config/db.php` to change):

| Setting | Default                |
|---------|------------------------|
| Host    | `localhost`            |
| Name    | `visitor_management1`  |
| User    | `root`                 |
| Pass    | *(empty)*              |

### 3. Configure email (optional)

Edit SMTP settings in `src/constants.php`:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
```

### 4. Set up the frontend build (optional)

If you need to rebuild the scoped Bootstrap CSS:

```bash
npm install
npm run build:bs
```

### 5. Access the application

Open `http://localhost/cvm-main` in your browser. Log in with the default admin credentials from the database seed.

## Project Structure

```
cvm-main/
├── assets/images/         # Uploaded visitor photos
├── config/
│   └── db.php             # Database connection & role helpers
├── css/
│   ├── style.css          # Custom design system (3169+ lines)
│   └── bootstrap-scoped.css  # Bootstrap 5.3 scoped under .bs
├── includes/
│   ├── header.php         # HTML head, sidebar, topbar
│   ├── footer.php         # Scripts & closing tags
│   ├── sidebar.php        # Navigation sidebar
│   └── data-table.php     # Reusable data table component
├── js/
│   └── bootstrap.bundle.min.js
├── src/
│   ├── constants.php      # App-wide constants & SMTP config
│   ├── helpers.php        # Utility functions (sanitize, format, upload)
│   └── services/
│       ├── visitor-service.php    # Visitor CRUD operations
│       ├── checkin-service.php    # Check-in/out logic
│       ├── audit-service.php      # Activity logging
│       ├── search-service.php     # Search functionality
│       ├── auth-service.php       # Authentication & password reset
│       └── notification-service.php  # Email notifications
├── sql/                   # Additional migration scripts
├── database.sql           # Full schema + seed data
├── dashboard.php          # Main dashboard with analytics
├── manage-visitors.php    # Visitor listing & management
├── visitor-form.php       # Add/edit visitor form
├── visitor-details.php    # Single visitor details view
├── checkin-checkout.php   # Check-in/check-out workflow
├── search-visitors.php    # Search results page
├── activity-log.php       # Audit trail log
├── login.php              # Authentication page
├── logout.php             # Logout handler
├── admin-profile.php      # Admin account settings
├── password reset flow    # forgot_password -> send_otp -> verify_otp -> reset_password
└── package.json           # Node.js build scripts (PostCSS)
```

## Default Credentials

The database seed inserts a default admin account:

- **Email:** admin@example.com
- **Password:** admin123

> **Important:** Change the default password after first login.

## User Roles

| Role          | Permissions                           |
|---------------|---------------------------------------|
| **Admin**     | Full access — add, edit, delete, view activity log |
| **Receptionist** | Add visitors, edit, check-in/out — cannot delete or view activity log |

## Database Schema

### `admins`
Stores admin/receptionist accounts with password hashes, roles, and profile data.

### `visitors`
Core visitor records with status tracking, check-in/out timestamps, badge numbers, and host details.

### `activity_log`
Tracks all actions — visitor creation, deletion, check-in, check-out, bulk operations.

## API / AJAX Endpoints

| Endpoint                      | Purpose                    |
|-------------------------------|----------------------------|
| `ajax-dashboard-stats.php`    | Dashboard real-time stats  |
| `ajax-checkin-stats.php`      | Check-in statistics        |
| `ajax-check-national-id.php`  | Validate unique national ID |

## Browser Support

Modern browsers (Chrome, Firefox, Edge, Safari). The UI uses CSS `:has()` selector which requires Chrome 105+, Firefox 121+, Safari 15.4+.

## License

Internal use.
