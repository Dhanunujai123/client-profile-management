# ApexClient — Client Profile Management Website

A full-stack, responsive Client Profile Management web application built with **PHP 8+**, **PDO**, **MySQL**, **Bootstrap 5**, and **JavaScript**, designed to run seamlessly on **XAMPP (Apache + MySQL + phpMyAdmin)**.

---

## Features

### Public Website (No Login Required)
- **Corporate Homepage**: Hero section, platform features, How It Works workflow, contact information, and responsive navigation.
- **Informational Pages**: About Us, Services catalog, and Contact Us form.
- **5-Section Client Registration Form**:
  1. Personal Information (Name, Gender, DOB, Nationality, Profile Photo upload)
  2. Contact Information (Email, Mobile, Alternative Mobile, WhatsApp, Full Address)
  3. Professional Information (Company, Designation, Department, Industry, Experience, Website, LinkedIn, Bio)
  4. Additional Information (Category, Multi-select Services, Reference Source, Notes, Supporting Documents upload)
  5. Consent (Privacy Policy & Data Storage checkboxes)
- **Validation & Duplicate Prevention**: Client-side + strict server-side validation, MIME/extension/size checks on uploads, one-time submission token, duplicate email detection, and automatic unique Profile ID generation (`PRF-YYYY-XXXXX`).
- **Registration Success Page**: Displays the generated Profile ID and timestamp without exposing sensitive details.

### Secure Admin Dashboard
- **Authentication**: Session-based login with `password_hash()` / `password_verify()`, `session_regenerate_id(true)`, show/hide password toggle, CSRF tokens, and login rate limiting.
- **Dashboard Overview**: Real-time MySQL statistics (Total, Today, This Month, Pending, Approved, Recently Modified), 6-month registration chart (Chart.js), status breakdown, recent registrations, and activity logs.
- **Search, Sort & Filter**:
  - Search by Profile ID, First Name, Last Name, Full Name, Email, Mobile, or Company Name.
  - Sort A–Z, Z–A, Newest/Oldest Submitted, Recently/Oldest Modified (strictly allowlisted).
  - Filter by Status, Industry, Profile Category, Exact Date, or Date Range with pagination preserving active filters.
- **Full CRUD & Status Workflow**: Add, View, Edit (safe file replacement), Soft-Delete with confirmation modal, and inline/detail status updates (`Pending`, `Approved`, `Rejected`).
- **Reports & Exports**: Date-range and status filtering, monthly summary table, printable view, and Excel-compatible UTF-8 CSV export.

---

## Technology Stack
- **Frontend**: HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, Vanilla JavaScript, Chart.js
- **Backend**: PHP 8+, PHP PDO (Prepared Statements)
- **Database**: MySQL (`profile_management`)
- **Environment**: XAMPP (Apache, MySQL, phpMyAdmin)

---

## Project Folder Structure

```text
profile-management/
├── index.php
├── about.php
├── services.php
├── register.php
├── submit.php
├── success.php
├── contact.php
├── admin/
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── profiles.php
│   ├── add-profile.php
│   ├── view-profile.php
│   ├── edit-profile.php
│   ├── delete-profile.php
│   ├── update-status.php
│   ├── download-document.php
│   ├── reports.php
│   └── settings.php
├── config/
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── csrf.php
│   ├── functions.php
│   ├── header.php
│   ├── footer.php
│   ├── admin-sidebar.php
│   ├── admin-footer.php
│   └── profile-query.php
├── assets/
│   ├── css/
│   │   ├── style.css
│   │   └── admin.css
│   └── js/
│       ├── main.js
│       └── admin.js
├── uploads/
│   ├── profiles/
│   │   └── .htaccess
│   └── documents/
│       └── .htaccess
├── database/
│   └── profile_management.sql
├── scripts/
│   └── create-admin.php
└── README.md
```

---

## How to Clone & Run on Another Computer

Follow these step-by-step instructions to clone this repository from GitHub and run it locally on any Windows/macOS/Linux machine with XAMPP.

### Prerequisites
- **Git** installed ([Download Git](https://git-scm.com/downloads))
- **XAMPP** installed with PHP 8+ and MySQL ([Download XAMPP](https://www.apachefriends.org/))

### Step 1: Start XAMPP Services
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.
4. Confirm both show a green **Running** status.

### Step 2: Clone the Repository into `htdocs`
Open **Command Prompt** or **PowerShell** and run:
```bash
cd C:\xampp\htdocs
git clone https://github.com/<YOUR_USERNAME>/<YOUR_REPO_NAME>.git profile-management
cd profile-management
```
*(Replace `<YOUR_USERNAME>` and `<YOUR_REPO_NAME>` with your GitHub username and repository name. On macOS/Linux XAMPP, clone into `/Applications/XAMPP/htdocs` or `/opt/lampp/htdocs`.)*

### Step 3: Import the MySQL Database
1. Open your browser and go to `http://localhost/phpmyadmin`.
2. Click the **Import** tab at the top.
3. Click **Choose File** and select:
   `C:\xampp\htdocs\profile-management\database\profile_management.sql`
4. Scroll down and click **Import** (or **Go**).
5. Verify that the `profile_management` database now appears on the left sidebar with 5 tables: `admins`, `profiles`, `profile_services`, `profile_documents`, and `activity_logs`.

### Step 4: Verify Database Connection Settings (Optional)
- `config/database.php` works out of the box with default XAMPP settings:
  - Host: `127.0.0.1`
  - Port: `3306`
  - Database: `profile_management`
  - Username: `root`
  - Password: `''` *(empty)*
- If your MySQL uses a custom port, username, or password, set environment variables (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) or update `config/database.php`.

### Step 5: Create the First Admin Account
For security, no default admin password is included in the repository. Create your first superadmin account using one of these methods:
- **Option A (Browser — First-Time Setup)**:
  1. Open `http://localhost/profile-management/scripts/create-admin.php` in your browser.
  2. Enter a username, email, and strong password (minimum 8 characters), then submit.
  3. Once the first admin is created, this setup page locks itself automatically.
- **Option B (Command Line)**:
  ```bash
  php scripts/create-admin.php admin admin@example.com YourStrongPass123
  ```

### Step 6: Open and Use the Application
- **Public Website**: `http://localhost/profile-management/index.php`
- **Client Registration Form**: `http://localhost/profile-management/register.php`
- **Admin Login Page**: `http://localhost/profile-management/admin/login.php`

---

## Local Installation (XAMPP)

1. **Install & Start XAMPP**:
   - Open the XAMPP Control Panel.
   - Start **Apache** and **MySQL**.

2. **Place Project in `htdocs`**:
   - Copy this project folder into `C:\xampp\htdocs\profile-management\`.

3. **Create & Import the Database**:
   - Open `http://localhost/phpmyadmin` in your browser.
   - Click **Import**, choose `database/profile_management.sql`, and click **Go** (this creates the `profile_management` database and all 5 tables).

4. **Configure Database Credentials (Optional for Default XAMPP)**:
   - `config/database.php` defaults to `host=127.0.0.1`, `dbname=profile_management`, `user=root`, `password=''`.
   - For custom credentials, set environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` or update `config/database.php`.

5. **Create the Initial Admin Account**:
   - **Option A (Browser - First-Time Setup)**: Visit `http://localhost/profile-management/scripts/create-admin.php` and create your superadmin account. Once created, this web setup page automatically locks itself.
   - **Option B (CLI)**:
     ```bash
     php scripts/create-admin.php admin admin@example.com YourStrongPass123
     ```

6. **Run the Application**:
   - **Public Website**: `http://localhost/profile-management/index.php`
   - **Admin Login**: `http://localhost/profile-management/admin/login.php`

---

## Security Notes
- All SQL queries use PDO prepared statements (`ATTR_EMULATE_PREPARES => false`).
- `ORDER BY` clauses use a strict server-side allowlist in `includes/profile-query.php`.
- Passwords are hashed using `password_hash(..., PASSWORD_DEFAULT)` and verified with `password_verify()`.
- Admin routes enforce session authentication (`requireAdmin()`), regenerate session IDs on login, and use `HttpOnly` + `SameSite=Lax` cookies.
- All state-changing forms use CSRF tokens (`includes/csrf.php`) and `POST` requests.
- Uploaded supporting documents are stored in `uploads/documents/` with `.htaccess` denying direct HTTP access, and are served only through `admin/download-document.php`.
- Profile deletions are soft-deleted (`deleted_at`) and logged in `activity_logs`.

---

## Troubleshooting
- **Database connection error**: Ensure MySQL is running in XAMPP and `profile_management.sql` has been imported.
- **File upload fails**: Ensure PHP `file_uploads = On` in `php.ini` and `uploads/profiles/` and `uploads/documents/` are writable.
- **403 on `create-admin.php`**: An admin account already exists in the `admins` table. Log in at `admin/login.php` and use **Admin Settings** to add more admins.
