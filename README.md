# 📚 Argon Library Management System

<div align="center">

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)

**A full-stack Library Management System built with PHP and MySQL, featuring a sleek Argon-inspired UI.**

</div>

---

## 🌟 Overview

The **Argon Library Management System** is a web-based application designed to streamline library operations. It provides a clean, modern interface for students to browse and reserve books, and a powerful admin dashboard for librarians to manage inventory and track reservations in real time.

---

## ✨ Features

### 👩‍🎓 Student / Public Portal
- 📖 **Book Catalog** — Browse all available books with cover images, genre badges, and availability indicators
- 🔍 **Search & Filter** — Search by title, author, or ISBN; filter by genre
- 📅 **Book Reservation** — Reserve a book by providing name, phone number, reserve date, and return date
- ✅ **Validation** — Phone number format validation (Sri Lankan numbers), max 14-day reservation limit

### 🛡️ Librarian Admin Panel
- 📊 **Dashboard Overview** — Real-time metrics: total titles, available copies, active bookings, out-of-stock count
- 📈 **Activity Chart** — Visual line chart of reservation trends powered by Chart.js
- 📋 **Reservation Management** — View, filter, approve, mark as returned, or cancel reservations
- 📚 **Book Categories** — Genre-wise breakdown with stock counts
- ➕ **Book Inventory** — Add, edit, and delete books with cover image upload support

### 🔐 Authentication
- Secure librarian login with `password_hash` / `password_verify`
- Session-based access control — Admin pages are protected from public access
- Auto-seeded default admin account on first run

---

## 🗂️ Project Structure

```
dmw-cw/
├── index.php        # Public book catalog with reservation modal
├── admin.php        # Librarian dashboard with metrics & reservation management
├── books.php        # Book inventory management (add/edit/delete)
├── login.php        # Librarian authentication page
├── logout.php       # Session termination
├── header.php       # Shared navigation header & sidebar template
├── footer.php       # Shared footer & Bootstrap JS
├── db.php           # PDO database connection & auto-setup
├── schema.sql       # Database schema with seed data
└── uploads/         # Directory for book cover images
```

---

## 🛠️ Tech Stack

| Layer       | Technology                     |
|-------------|-------------------------------|
| **Backend** | PHP 8.x (PDO, Sessions)        |
| **Database**| MySQL 8.x                      |
| **Frontend**| Bootstrap 5.3, FontAwesome 6   |
| **Charts**  | Chart.js                       |
| **Fonts**   | Google Fonts (Open Sans)       |

---

## 🚀 Getting Started

### Prerequisites

- [XAMPP](https://www.apachefriends.org/) / [WAMP](https://www.wampserver.com/) / [Laragon](https://laragon.org/) or any PHP + MySQL stack
- PHP **8.0+**
- MySQL **5.7+** or **8.x**

### Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/MrChamika/dmw-cw.git
   cd dmw-cw
   ```

2. **Move to your web server root**
   ```
   # For XAMPP:
   C:\xampp\htdocs\dmw-cw\
   
   # For Laragon:
   C:\laragon\www\dmw-cw\
   ```

3. **Configure the database connection**

   Open `db.php` and update the credentials if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');       // Your MySQL password
   define('DB_NAME', 'library_db');
   ```

4. **Start your web server & open in browser**
   ```
   http://localhost/dmw-cw/
   ```

   > ✅ The database, tables, and seed data are **created automatically** on first run via `db.php`. No need to manually import `schema.sql`.

---

## 🔑 Default Credentials

| Role       | Username | Password   |
|------------|----------|------------|
| Librarian  | `admin`  | `admin123` |

> ⚠️ **Change the default password** after your first login in a production environment.

---

## 📸 Screenshots

### Book Catalog (Public View)
> Students can browse, search, and reserve books with availability status shown in real time.

### Admin Dashboard
> Librarians see live metrics, a reservation activity chart, and a full reservation management table.

### Manage Books
> Add new books with title, author, ISBN, genre, stock count, and cover image upload.

---

## 🗄️ Database Schema

```sql
-- Three core tables:
librarians   → id, username, password (bcrypt), fullname, created_at
books        → id, title, author, isbn, genre, copies_available, cover_image, created_at
reservations → id, book_id (FK), student_name, student_phone, reserve_date,
               return_date, status (Pending|Approved|Returned|Cancelled), created_at
```

Reservation status lifecycle:
```
Pending → Approved → Returned
       ↘           ↘
        → Cancelled
```

---

## ⚙️ Key Business Rules

- A book can be reserved for a **maximum of 14 days**
- Return date must be **on or after** the reserve date
- Phone number must match **Sri Lankan format** (`+94XXXXXXXXX` or `07XXXXXXXX`)
- When a reservation is cancelled/returned, the book copy is **automatically restocked**
- When a reservation goes back to Pending/Approved, stock is **decremented** (with availability check)

---

## 📄 License

This project is licensed under the **MIT License** — feel free to use, modify, and distribute.

---

## 👤 Author

**Chamika Piyumal**  
GitHub: [@MrChamika](https://github.com/MrChamika)

---

<div align="center">

Made with ❤️ for the Data Management for the Web (DMW) coursework

</div>
