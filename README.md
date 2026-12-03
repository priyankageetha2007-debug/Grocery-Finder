# Grocery-Finder
# Grocery Finder in Supermarket Web Application

A 3-tier, production-ready supermarket product-finder, navigation, and shopping system built with **PHP 8.x**, **MySQL**, **Bootstrap 5**, and a modern **Claymorphism UI/UX** design system.

---

## Key Features

- **Claymorphism UI/UX Design System**: Soft rounded 3D cards, dual drop & inset shadows, fresh grocery color scheme (Emerald Mint & Warm Amber), interactive clay buttons, and glowing input controls.
- **Supermarket Location Guide**: Every item displays its physical location (**Aisle Number**, **Section Name**, **Shelf Position**) alongside an interactive visual floor plan map.
- **Session-Based Cart & Live Stock Check**: Real-time inventory verification preventing out-of-stock purchases.
- **Transactional Billing & Invoicing**: Atomic database transactions (`SELECT ... FOR UPDATE`), server-calculated totals, stock deduction, and printable invoices with unique invoice IDs (`GF-2026-XXXX`).
- **3 Role-Based Modules**:
  1. **Customer**: Search products by name/keyword/category, locate aisles, manage shopping cart, checkout, and print receipts.
  2. **Employee Portal** (`/employee/`): Dedicated login for floor staff to perform quick stock quantity updates (logged to `stock_logs` audit trail), modify aisle locations, and view read-only sales reports.
  3. **Admin Portal** (`/admin/`): Full CRUD for products (with image uploads) and categories (with active status and product dependency guard), aisle management, employee account management (with `password_hash`), sales reporting, and audit log tracking.

---

## Installation & XAMPP Setup Guide

### 1. Requirements
- **XAMPP Control Panel** (Apache + MySQL/MariaDB)
- **PHP 8.0+** with PDO extension enabled
- **MySQL 8.0+** or MariaDB

### 2. File Placement
Extract or place the project folder into your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\g finder\
```

### 3. Database Setup
1. Open XAMPP Control Panel and start **Apache** and **MySQL**.
2. Open your browser and navigate to **phpMyAdmin**: `http://localhost/phpmyadmin/`
3. Click on **Import** tab.
4. Choose the database SQL file:
   ```
   c:\xampp\htdocs\g finder\database\grocery_finder.sql
   ```
5. Click **Go** to create the `grocery_finder` database and populate it with 1,060 seed products, 20 categories, and default accounts.

### 4. Running the Application
Open your web browser and visit:
- **Public Storefront**: `http://localhost/g%20finder/`
- **Employee Portal**: `http://localhost/g%20finder/employee/login.php`
- **Admin Portal**: `http://localhost/g%20finder/admin/login.php`

---

## Default Login Credentials

| Role | Portal URL | Username | Password |
| :--- | :--- | :--- | :--- |
| **Administrator** | `/admin/login.php` | `admin` | `admin123` |
| **Floor Employee** | `/employee/login.php` | `employee` | `emp123` |

---

## Running Tests

Start MySQL, then run from the project folder:

```powershell
& C:\xampp\php\php.exe tests/run_all.php
```

The suite checks PHP and JavaScript syntax, client behavior, public and protected pages, cart and checkout, inventory, and admin/employee workflows. It creates and removes its own temporary database and leaves store data unchanged. PHP requires `pdo_mysql` and `curl`; Node.js must be on PATH. See [test setup and coverage](tests/README.md) for details. The latest report is saved to `tests/latest-results.txt`.

---

## Security Implementation

- **Prepared Statements (PDO)**: Every SQL query in the system uses PDO prepared statements to prevent SQL Injection.
- **Password Security**: Passwords hashed with standard `password_hash()` (bcrypt) and verified with `password_verify()`.
- **CSRF Protection**: State-changing POST requests include session-validated CSRF tokens.
- **XSS Prevention**: Dynamic outputs escaped using `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **Atomic Checkout**: Checkout executed within `beginTransaction()` and `SELECT ... FOR UPDATE` row locks to ensure stock consistency.
- **Role Guards**: Access control functions (`requireRole()`) enforce authorization on all protected backend pages.

---

## Directory Structure

```
g finder/
├── config/
│   └── database.php         # Shared PDO database connection
├── includes/
│   ├── functions.php        # Global helpers (escaping, CSRF, flash, invoice generator)
│   ├── cart-functions.php   # Session cart management & stock verification
│   ├── auth-functions.php   # Shared login, password verify, role guard
│   ├── header.php           # Storefront Claymorphism header navbar
│   └── footer.php           # Storefront footer
├── assets/
│   ├── css/
│   │   ├── claymorphism.css # Claymorphism UI styling rules
│   │   └── style.css        # Main application & aisle map layouts
│   └── js/
│       └── script.js        # Live debounced search & UI interactivity
├── database/
│   └── grocery_finder.sql   # Database schema & seed data SQL script
├── uploads/                 # Product image uploads
├── index.php                # Supermarket home page & hero search
├── products.php             # Searchable product catalog & category filters
├── product-details.php      # Product overview & visual Aisle Location Card
├── categories.php           # Category browser with item counts
├── cart.php                 # Cart table & quantity controls
├── checkout.php             # Transactional checkout form
├── bill.php                 # Printable receipt / invoice
├── login.php                # Multi-role entry point
├── logout.php               # Session logout
├── about.php                # System details
├── contact.php              # Support form
├── employee/                # Employee Portal
│   ├── dashboard.php        # Restock warnings & activity
│   ├── stock-update.php     # Inventory updater with stock_logs audit
│   ├── location-editor.php  # Aisle / Section / Shelf editor
│   ├── bills.php            # Read-only sales history
│   └── reports.php          # Read-only stock reports
└── admin/                   # Administrator Portal
    ├── dashboard.php        # Master metrics & revenue summary
    ├── products.php         # Product CRUD table
    ├── add-product.php      # Add product & location form
    ├── edit-product.php     # Edit product form
    ├── delete-product.php   # Delete product POST handler
    ├── categories.php       # Category CRUD & dependency guard
    ├── aisles.php           # Floor layout manager
    ├── staff.php            # Employee Account Manager
    ├── bills.php            # Complete sales ledger
    └── reports.php          # Category revenue & stock_logs audit trail
```
