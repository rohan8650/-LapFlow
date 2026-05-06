# 🔧 LapFlow LSOMS v3.0 — Laptop Service & Operations Management System

A complete **Bootstrap 5** responsive PHP + MySQL management system for laptop repair shops.

---

## 🚀 Quick Start

### 1. Database Setup
```sql
mysql -u root -p < lapflow_database.sql
```

### 2. Web Server (XAMPP/WAMP/Laragon)
Place the `lapflow/` folder in your web root (`htdocs/` or `www/`).

### 3. Database Config
Edit `config/db.php`:
```php
$conn = new mysqli('localhost', 'root', '', 'lapflow');
```

### 4. Open Browser
```
http://localhost/lapflow/
```

---

## 🔑 Login Credentials

| Role  | Email                  | Password   |
|-------|------------------------|------------|
| Admin | admin@lapflow.in       | admin123   |
| Staff | suresh@lapflow.in      | staff123   |
| Staff | meena@lapflow.in       | staff123   |

---

## 📦 Modules

| Module        | Admin | Staff | Records |
|---------------|-------|-------|---------|
| Dashboard     | ✅    | ✅    | —       |
| Job Cards     | ✅ CRUD | ✅ CRUD | 15 |
| Customers     | ✅ CRUD | ✅ Read | 15 |
| Vendors       | ✅ CRUD | ✅ Read | 12 |
| Products      | ✅ CRUD | ✅ Read | 15 |
| Stock Adjust  | ✅    | ✅    | —       |
| Stock History | ✅ All | ✅ Own | —       |
| Invoices      | ✅ CRUD | ✅ Read | 15 |
| Payments      | ✅ CRUD | ✅ CRUD | 15 |
| Reports       | ✅    | ❌    | —       |
| Users         | ✅ CRUD | ❌   | 3       |

---

## 📥 Invoice Export — Payments Monthly Report

On **Invoices** page, click **Download Report** to export:
- 📄 **PDF** — formatted landscape with header, totals, colour-coded status
- 📊 **Excel** — XLSX with styled headers via SheetJS
- 📝 **Word** — styled HTML .doc table

---

## 📊 Reports Fixes (v3.0)

- **Top Outsource Vendors** — Fixed `ORDER BY ASC` → `ORDER BY DESC` bug
- **Monthly Jobs Chart** — Fixed grouping to use proper `%Y-%m` ordering
- **Revenue vs Profit Chart** — New line chart for last 6 months
- **Job Status Breakdown** — Visual progress bars per status

---

## 📱 Responsive Design (Bootstrap 5)

- Full **Bootstrap 5.3.2** grid integrated
- **Collapsible sidebar** with overlay on mobile
- **Responsive tables** with horizontal scroll on small screens
- **Mobile-first** stat cards, forms, and page headers
- **Quick Add dropdown** in topbar for fast navigation

---

## 🔐 Role-Based Access

| Feature              | Admin | Staff |
|----------------------|-------|-------|
| View all data        | ✅    | ✅    |
| Add/Edit products    | ✅    | ❌    |
| Delete records       | ✅    | ❌    |
| Stock adjustments    | ✅    | ✅    |
| View all stock history | ✅  | Own only |
| Reports & Analytics  | ✅    | ❌    |
| User management      | ✅    | ❌    |
| Invoice export       | ✅    | ❌    |

---

## 🛠️ Tech Stack

- **Backend:** PHP 8.0+ with MySQLi prepared statements
- **Database:** MySQL 5.7+ / MariaDB 10+
- **Frontend:** Bootstrap 5.3.2 + Bootstrap Icons 1.11
- **Charts:** Chart.js 4.4
- **Alerts:** SweetAlert2 11
- **PDF:** jsPDF + AutoTable
- **Excel:** SheetJS (XLSX)
- **Fonts:** Syne + DM Sans (Google Fonts)

---

## ⚙️ Production Checklist

- [ ] Change all passwords in `users` table (hash with `password_hash()`)
- [ ] Set `display_errors = Off` in `php.ini`
- [ ] Move `config/db.php` outside web root
- [ ] Enable HTTPS
- [ ] Set up regular MySQL backups

---

*LapFlow LSOMS v3.0 — Built with ❤️ for laptop repair shops*
