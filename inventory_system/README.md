# Inventory Management System (IMS Pro)

A full-featured web-based Inventory Management System built with **PHP**, **MySQL**, and **Bootstrap 5**.

## Features

- 🔐 **Authentication** - Secure login with role-based access control
- 📊 **Dashboard** - Real-time stats, charts, and low stock alerts
- 📦 **Materials/Products** - Full CRUD with stock tracking
- 🏷️ **Categories** - Organize products by category
- 🚚 **Suppliers** - Manage supplier contacts
- 👥 **Customers** - Customer management with purchase history
- 🛒 **Purchases** - Create purchase orders, auto-update stock
- 💰 **Sales** - Create sales orders, auto-deduct stock
- ⚖️ **Stock Adjustments** - Manual stock corrections with audit trail
- 📈 **Reports** - Sales, Purchases, Stock, Movements, Profit Analysis
- 👤 **Users** - User management with roles
- 📋 **Activity Logs** - Full audit trail

## User Roles

| Role | Access |
|------|--------|
| Admin | Full access |
| Manager | All except user management |
| Cashier | Sales only |
| Storekeeper | Inventory & purchases |

## Setup Instructions

### Requirements
- PHP 8.0+
- MySQL 8.0+
- Apache/Nginx web server (XAMPP/WAMP/LAMP)

### Installation

1. **Copy files** to your web server directory (e.g., `htdocs/inventory_system/`)

2. **Import database** - Run the provided SQL dump in phpMyAdmin or MySQL CLI:
   ```sql
   -- Import the inventory_management_system.sql file
   ```

3. **Configure database** - Edit `includes/db.php`:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_PORT', '3306');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'inventory_management_system');
   ```

4. **Access the system** - Open `http://localhost/inventory_system/`

### Default Login Credentials

| Username | Password | Role |
|----------|----------|------|
| `admin` | `admin123` | Admin |

> ⚠️ **Change the default password after first login!**

## File Structure

```
inventory_system/
├── index.php              # Entry point (redirects)
├── login.php              # Login page
├── logout.php             # Logout handler
├── dashboard.php          # Main dashboard
├── includes/
│   ├── db.php             # Database connection & helpers
│   ├── header.php         # Navigation & sidebar
│   └── footer.php         # Scripts & closing tags
└── modules/
    ├── categories/        # Category management
    ├── materials/         # Product/material management
    ├── suppliers/         # Supplier management
    ├── customers/         # Customer management
    ├── purchases/         # Purchase orders
    ├── sales/             # Sales orders
    ├── adjustments/       # Stock adjustments
    ├── users/             # User management
    └── reports/           # Reports & logs
```

## Technology Stack

- **Backend**: PHP 8.0+
- **Database**: MySQL 8.0
- **Frontend**: Bootstrap 5.3, Bootstrap Icons
- **Charts**: Chart.js 4
- **Tables**: DataTables 1.13
- **jQuery**: 3.7
