# QuickBasket: A Simplified Online Selling Platform for Textile and Home Furnishing

**Location:** Brgy. Maligaya, Gloria  
**Type:** Online Selling Platform (Pure PHP Implementation)

A complete CRUD (Create, Read, Update, Delete) web application built with **pure PHP** (no frameworks), MySQL, HTML, CSS, JavaScript, and Bootstrap 5. Designed specifically for textile and home furnishing sellers at Barangay Maligaya, Gloria.

## ✨ Features

### 🔐 Authentication Module
- User Registration (Sign Up)
- User Login/Logout
- Password hashing with `password_hash()` and `password_verify()`
- PHP Session-based authentication
- Role-based access control

### 👥 User Roles (3 Types)
1. **Admin** - Full access (Create, Read, Update, Delete, Manage Users)
2. **User** - Standard access (Create, Read, Update)
3. **Guest** - Read-only access

### 📦 CRUD Module (Listings)
- **Create**: Add new textile and home furnishing items
- **Read**: Browse listings with search, pagination, and filtering
- **Update**: Edit item details and pricing
- **Delete**: Soft delete only (items can be restored)

### 🛡️ Security Features
- PDO prepared statements (SQL injection prevention)
- XSS prevention with `htmlspecialchars()`
- Input validation and sanitization
- CSRF token support (ready to implement)
- Session protection

### 📝 Audit Trail System
Logs all user actions:
- Login/Logout
- Item Create/Update/Delete
- User management actions
- IP address tracking

### 🎨 User Interface
- Bootstrap 5 responsive design
- Modern dashboard layout
- Flash messages (success/error alerts)
- Clean and professional styling

---

## 🗄️ Database Structure

### Tables

**users**
- id (Primary Key)
- name
- email (Unique)
- password (Hashed)
- role (admin/user/guest)
- is_active
- created_at / updated_at

**products**
- id (Primary Key)
- name
- description
- price
- quantity
- category
- created_by (Foreign Key)
- is_deleted (Soft delete flag)
- created_at / updated_at

**audit_logs**
- id (Primary Key)
- user_id (Foreign Key)
- action
- ip_address
- created_at

---

## ⚙️ Setup Instructions for Laragon

### Step 1: Install the Application

1. Extract/clone the project to `C:\laragon\www\Crud`
2. Ensure the folder structure is:
   ```
   C:\laragon\www\Crud\
   ├── admin/
   ├── assets/
   ├── auth/
   ├── config/
   ├── includes/
   ├── logs/
   ├── products/
   ├── .htaccess
   ├── dashboard.php
   ├── database.sql
   ├── index.php
   └── README.md
   ```

### Step 2: Create the Database

**Option A: Using phpMyAdmin**
1. Open Laragon and start Apache & MySQL
2. Click "Database" button or visit: http://localhost/phpmyadmin
3. Create a new database called `crud_system`
4. Click on the `crud_system` database
5. Go to "Import" tab
6. Choose the file `database.sql` from the project folder
7. Click "Go" to import

**Option B: Using MySQL Command Line**
```bash
# Open Laragon terminal (right-click Laragon → Terminal)
mysql -u root -p
# (Press Enter if no password)

CREATE DATABASE crud_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE crud_system;
SOURCE C:/laragon/www/Crud/database.sql;
EXIT;
```

### Step 3: Configure Database Connection

Edit `config/database.php` if needed (default settings work with Laragon):

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'crud_system');
define('DB_USER', 'root');
define('DB_PASS', '');  // Default Laragon has no password
```

### Step 4: Access the Application

1. Open your browser
2. Go to: `http://localhost/Crud/`
3. You will be redirected to the login page

---

## 🔑 Demo Accounts

| Email | Password | Role |
|-------|----------|------|
| admin@crud.local | admin123 | Admin |
| user@crud.local | user123 | User |
| guest@crud.local | guest123 | Guest |

---

## 📁 Project Structure

```
Crud/
├── admin/              # Admin-only pages
│   ├── audit_logs.php  # View audit logs
│   └── users.php       # User management
├── assets/             # Static assets
│   ├── css/
│   │   ├── auth.css    # Authentication styles
│   │   └── style.css   # Main stylesheet
│   └── js/
│       ├── auth.js     # Authentication scripts
│       └── main.js     # Main JavaScript
├── auth/               # Authentication pages
│   ├── login.php       # Login form
│   ├── logout.php      # Logout handler
│   └── register.php    # Registration form
├── config/             # Configuration files
│   └── database.php    # Database connection
├── includes/           # Reusable components
│   ├── auth_check.php  # Authentication functions
│   ├── footer.php      # Footer template
│   ├── header.php      # Header template
│   └── init.php        # Initialization
├── logs/               # Log files (created automatically)
├── products/           # CRUD module
│   ├── create.php      # Add product
│   ├── delete.php      # Delete product (soft)
│   ├── edit.php        # Edit product
│   ├── index.php       # List products
│   └── view.php        # View product
├── .htaccess           # Apache configuration
├── dashboard.php       # Dashboard page
├── database.sql        # Database schema
├── index.php           # Entry point
└── README.md           # This file
```

---

## 🔒 Security Notes

1. **Password Security**: All passwords are hashed using `password_hash()` with bcrypt
2. **SQL Injection Prevention**: All database queries use PDO prepared statements
3. **XSS Prevention**: All outputs are sanitized using `htmlspecialchars()`
4. **CSRF Protection**: Framework ready - uncomment CSRF token lines in forms to enable
5. **Soft Delete**: Products are not permanently deleted - `is_deleted` flag is used
6. **Role Authorization**: Each page checks user role before allowing access

---

## 🚀 Features by Role

### Admin
- Full CRUD on products
- View all products (including others')
- Manage users (change roles, deactivate)
- View audit logs
- Can edit/delete any product

### User
- Create, Read, Update products
- Cannot delete products
- Can only edit their own products
- Read-only on others' products

### Guest
- View products only
- No creation, editing, or deletion

---

## 🛠️ Troubleshooting

### Issue: Database connection failed
**Solution**: Check `config/database.php` and verify:
- Laragon MySQL is running
- Database `crud_system` exists
- Username/password are correct

### Issue: 404 errors
**Solution**: 
- Ensure mod_rewrite is enabled in Apache
- Check `.htaccess` file exists
- Verify project is in `C:\laragon\www\Crud\`

### Issue: Styles not loading
**Solution**:
- Check browser console for 404 errors
- Verify `assets/css/` and `assets/js/` folders exist
- Clear browser cache (Ctrl+Shift+R)

### Issue: Cannot login
**Solution**:
- Verify database is imported correctly
- Check `users` table has demo data
- Try resetting password in database

---

## 📄 License

This project is created for educational purposes.

---

## 📝 Additional Notes

- All passwords in the database are hashed (admin123, user123, guest123)
- The application uses pure PHP without any frameworks
- Bootstrap 5 is loaded from CDN for easy updates
- Icons are from Bootstrap Icons
- Responsive design works on mobile, tablet, and desktop

---

**Happy Coding! 🎉**
