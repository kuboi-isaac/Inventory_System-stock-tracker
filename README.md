# StockTrack - Inventory Management System

A complete web-based inventory management system for a small shop. Built with **PHP (backend)**, **HTML/CSS/JavaScript (frontend)**, and **MySQL** for use with **XAMPP**.

## Features

- **Authentication** - secure login, logout, and password management (bcrypt hashing)
- **Role-based access control** - three roles with different permissions:
  | Permission | Admin | Clerk | Manager |
  |---|---|---|---|
  | Dashboard | Yes | Yes | Yes |
  | Products (view/search) | Yes | Yes | Yes |
  | Products (add/edit/delete) | Yes | Yes | No |
  | Categories | Yes | No | No |
  | Suppliers | Yes | No | No |
  | Stock In / Stock Out | Yes | Yes | No |
  | Reports & stock summaries | Yes | No | Yes |
  | User management | Yes | No | No |
- **Product module** - add, edit, delete, search, filter, and list products
- **Category module** - organize products by type
- **Supplier module** - store supplier contact and business details
- **Stock-In module** - record received stock (increases quantity)
- **Stock-Out module** - record sold/issued stock (decreases quantity, rejects overselling)
- **Reporting module** - stock levels, low-stock alerts, unified transaction history
- **User management** - create users, assign roles, activate/deactivate, reset passwords
- **Security** - CSRF protection, prepared statements, password hashing, audit logs, input validation

## Requirements

- XAMPP (Apache + PHP 8+ + MySQL) - download from https://www.apachefriends.org/
- Any modern web browser

## Installation

1. Copy the project folder into `C:\xampp\htdocs\inventory-system`.

2. Start **Apache** and **MySQL** in the XAMPP Control Panel.

3. Import the database:
   - Open http://localhost/phpmyadmin
   - Click **Import**, choose `database/schema.sql`, and click **Go**
   - (Or run `mysql -u root -p < database/schema.sql` from the project folder)

4. If your MySQL root password is not empty, edit `config/database.php` and update `DB_USER` / `DB_PASS`.

5. Visit the installer once:
   - Open http://localhost/inventory-system/install.php
   - This creates the default users.
   - **Delete `install.php` afterwards** for security.

6. Log in at http://localhost/inventory-system/auth/login.php

## Default Accounts

| Username | Role | Password |
|---|---|---|
| `admin` | Administrator | `password123` |
| `manager` | Manager / Owner | `password123` |
| `clerk` | Store Clerk | `password123` |

## How the stock flow works

1. A user logs in and the system opens the dashboard for their role.
2. A clerk adds products or records stock received (Stock In).
3. When stock is sold or issued, Stock Out reduces the available quantity.
4. If quantity falls below the reorder level, the item is flagged as **low stock**.
5. Managers view reports and stock summaries for decision-making.

Every Stock In / Stock Out also writes to the unified **transactions** table, which powers the transaction history report and revenue calculations.

## Database

Tables: `users`, `categories`, `suppliers`, `products`, `stock_in`, `stock_out`, `transactions`, `audit_logs`.

Key relationships:
- One category has many products
- One supplier supplies many products
- One user records many transactions
- One product appears in many stock-in and stock-out records

## Project structure

```
inventory-system/
├── config/
│   └── database.php      # DB credentials (edit me)
├── includes/
│   ├── db.php            # PDO connection
│   ├── functions.php     # auth, roles, helpers, audit log
│   ├── header.php        # sidebar + topbar layout
│   └── footer.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── auth/                 # login, logout, change password
├── dashboard.php
├── products/             # product CRUD + search
├── categories/           # category CRUD
├── suppliers/            # supplier CRUD
├── stock-in/             # record + history
├── stock-out/            # record + history
├── reports/              # stock levels + transactions
├── users/                # user management
├── database/schema.sql
├── install.php           # one-time setup (delete after use)
└── config.php            # app bootstrap (BASE_URL)
```
