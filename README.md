# 🎯 Gamified Loan System

A comprehensive PHP-based loan management system with gamification features, multi-step registration, document upload, and Google Pay integration.

## 🚀 Features

### Core Features
- **Multi-Step User Registration** - 7-step registration process with validation
- **Document Upload System** - Secure upload for KYC documents (Aadhaar, PAN, Salary Slips)
- **Loan Application & Management** - Complete loan lifecycle management
- **Gamification** - Spin wheel rewards system for user engagement
- **Admin Dashboard** - Comprehensive admin panel for user and loan management
- **Google Pay Integration** - Support for Google Pay numbers in loan processing

### User Features
- **Smart Registration** - Step-by-step registration with real-time validation
- **Document Management** - Upload and manage required documents
- **Loan Applications** - Apply for loans with Google Pay integration
- **Spin Wheel Rewards** - Gamified rewards system
- **Profile Management** - Complete user profile with all necessary details

### Admin Features
- **User Management** - View, edit, and manage all users
- **Loan Management** - Process and track loan applications
- **Document Verification** - Review uploaded documents
- **Spin Wheel Management** - Configure spin wheel rewards
- **Analytics Dashboard** - View system statistics and reports

## 🛠️ Technology Stack

- **Backend**: PHP 8.2+
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Server**: Apache/Nginx (Development: PHP Built-in Server)

## 📁 Project Structure

```
gamified-loan-system/
├── admin/                    # Admin panel
├── api/                      # API endpoints
├── assets/                   # Static assets (CSS, JS)
├── config/                   # Configuration files
├── includes/                 # Core PHP classes and functions
├── uploads/                  # User uploaded documents
├── test_*.php               # Test files for various features
└── *.php                    # Main application files
```

## 🚦 Getting Started

### Prerequisites
- PHP 8.2 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx) or use PHP built-in server

### Installation

1. **Clone the repository**
   ```bash
   git clone <your-github-repo-url>
   cd gamified-loan-system
   ```

2. **Database Setup**
   - Create a MySQL database
   - Import the database schema:
   ```bash
   mysql -u username -p database_name < database_setup.sql
   ```

3. **Configuration**
   - Copy `config/database.php` and update with your database credentials
   - Configure upload paths and other settings in `config/settings.php`

4. **Start Development Server**
   ```bash
   php -S localhost:8002 -t .
   ```

5. **Access the Application**
   - Frontend: `http://localhost:8002`
   - Admin Panel: `http://localhost:8002/admin/`

### Default Admin Credentials
- **Username**: admin
- **Password**: admin123

## 🔧 Configuration

### Database Configuration
Update `config/database.php` with your database credentials:

```php
<?php
class Database {
    private $host = "localhost";
    private $db_name = "your_database_name";
    private $username = "your_username";
    private $password = "your_password";
    // ... rest of configuration
}
?>
```

### Upload Configuration
Configure file upload settings in `config/settings.php`:
- Maximum file size
- Allowed file types
- Upload directory paths

## 🧪 Testing

### Available Test Files
- `test_registration_live.php` - Test registration flow
- `test_googlepay_functionality.php` - Test Google Pay integration
- `test_complete_system.php` - Full system test
- `test_admin_pages.php` - Admin functionality test

### Running Tests
```bash
# Test registration system
php test_registration_live.php

# Test Google Pay functionality
php test_googlepay_functionality.php

# Test complete system
php test_complete_system.php
```

## 🎯 Usage Guide

### For Users
1. **Register**: Complete the 7-step registration process
2. **Upload Documents**: Upload required KYC documents
3. **Apply for Loan**: Use the loan application form with Google Pay integration
4. **Spin Wheel**: Earn rewards through the gamified spin wheel

### For Admins
1. **Login**: Access the admin panel
2. **User Management**: Review and manage user accounts
3. **Document Verification**: Verify uploaded documents
4. **Loan Processing**: Process loan applications
5. **Spin Wheel Configuration**: Set up and manage rewards

## 🔐 Security Features

- **Input Validation**: All user inputs are validated and sanitized
- **File Upload Security**: Secure document upload with type checking
- **SQL Injection Prevention**: Prepared statements for all database queries
- **Session Management**: Secure session handling
- **Admin Authentication**: Role-based access control

## 📊 Database Schema

### Key Tables
- **users** - User accounts and profiles
- **loans** - Loan applications and details (includes google_pay_number)
- **documents** - Uploaded user documents
- **spin_settings** - Spin wheel configuration
- **user_spins** - User spin history

## 🚀 Deployment

### Production Deployment
1. **Environment Setup**
   - Configure production database
   - Set up proper file permissions
   - Configure web server (Apache/Nginx)

2. **Security Configuration**
   - Update all default passwords
   - Configure HTTPS
   - Set up proper file upload restrictions

3. **Performance Optimization**
   - Enable caching
   - Optimize database queries
   - Configure CDN for static assets

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

For support, please open an issue on GitHub or contact the development team.

## 📝 Changelog

### Version 1.0.0
- Initial release with complete loan management system
- Multi-step registration
- Document upload functionality
- Google Pay integration
- Gamified spin wheel
- Admin dashboard

---

**Built with ❤️ for the financial inclusion mission**