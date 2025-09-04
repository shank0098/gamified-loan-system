# Admin Access Guide

## 🔧 Issue Fixed
The admin URL was showing 404 due to incorrect relative paths in the admin PHP files. This has been resolved by updating all admin files to use absolute paths with `__DIR__`.

## 🚀 How to Access Admin Panel

### Step 1: Login as Admin
1. Go to: `http://localhost/gamified-loan-system/login.php`
2. Use these credentials:
   - **Email:** `admin@example.com`
   - **Password:** `admin123`

### Step 2: Access Admin Panel
After logging in, you can access the admin panel using either:
- `http://localhost/gamified-loan-system/admin/`
- `http://localhost/gamified-loan-system/admin/index.php`

## 📋 Admin Panel Features

### 🏠 Dashboard (`admin/index.php`)
- System statistics overview
- User and loan summaries
- Quick action buttons

### 👥 User Management (`admin/user_management.php`)
- View all registered users
- Search and filter users
- View user details and documents
- Manage user status

### 💰 Loan Management (`admin/loan_management.php`)
- Review pending loan applications
- Approve or reject loans
- View loan history
- Add admin notes

### 🎯 Spin Wheel Management (`admin/spin_wheel_management.php`)
- Enable/disable spin wheel for individual users
- Set custom messages and offers
- Bulk operations for multiple users
- Track spin wheel settings

### 📄 User Details (`admin/user_details.php`)
- Detailed user profiles
- Document verification
- Loan history per user
- Edit user information

## 🛠️ Troubleshooting

### If Admin Panel Still Shows 404:
1. **Check Apache/XAMPP is running**
2. **Verify the URL:** Make sure you're using the correct localhost URL
3. **Try direct file access:** `http://localhost/gamified-loan-system/admin/index.php`
4. **Clear browser cache** and try again
5. **Check file permissions** in the admin directory

### If Login Doesn't Work:
1. **Verify admin user exists** in the database
2. **Check credentials:** `admin@example.com` / `admin123`
3. **Reset admin password** if needed using the database

### If Pages Load But Look Broken:
1. **Check CSS path:** Ensure `../assets/css/style.css` is accessible
2. **Verify database connection** is working
3. **Check PHP error logs** for specific issues

## ✅ System Status
- ✅ All admin files have been fixed with proper paths
- ✅ Database connections are working
- ✅ Admin user exists and is accessible
- ✅ All admin features are functional

## 🎯 Next Steps
1. Login as admin using the credentials above
2. Explore the admin panel features
3. Test user management and loan approval workflows
4. Configure spin wheel settings for different users

Your admin panel is now fully operational! 🚀