# Design Document

## Overview

The multi-step registration system will be implemented as a PHP-based web application that guides users through a 4-step registration process. The system will use session management to maintain state between steps, JavaScript for client-side validation and permissions handling, and MySQL database for data persistence. The design includes both user-facing registration/login flows and administrative management interfaces.

## Architecture

### Frontend Components
- **Multi-step Form Handler**: JavaScript class managing step navigation and validation
- **Permission Manager**: JavaScript module handling location and contacts API access
- **Progress Indicator**: Visual component showing registration progress
- **Form Validation**: Client-side validation with server-side verification

### Backend Components
- **Registration Controller**: PHP class handling step processing and validation
- **User Model**: Data model for user information and permissions
- **Admin Controller**: PHP class for administrative user management
- **Session Manager**: PHP session handling for multi-step state persistence

### Database Layer
- **Users Table**: Extended to include location coordinates and contacts data
- **Cities Table**: Reference table for city selection
- **User Sessions**: Temporary storage for incomplete registrations

## Components and Interfaces

### 1. Multi-Step Registration Form

**File**: `register_multistep.php`

```php
class MultiStepRegistration {
    private $currentStep;
    private $sessionData;
    
    public function processStep($step, $data);
    public function validateStep($step, $data);
    public function saveStepData($step, $data);
    public function renderStep($step);
}
```

**Steps Structure**:
- Step 1: Mobile number and email validation
- Step 2: Personal details (name, gender, city)
- Step 3: Location permission and capture
- Step 4: Contacts permission and data collection

### 2. Permission Handler

**File**: `assets/js/permissions.js`

```javascript
class PermissionHandler {
    async requestLocation();
    async requestContacts();
    validatePermissions();
    storePermissionData(type, data);
}
```

### 3. Enhanced Login System

**File**: `login_enhanced.php`

```php
class EnhancedLogin {
    public function checkMissingPermissions($userId);
    public function requestMissingData($userId, $missingTypes);
    public function updateUserPermissions($userId, $permissionData);
}
```

### 4. Admin User Management

**File**: `admin/user_management.php`

```php
class UserManagement {
    public function getAllUsers();
    public function getUserDetails($userId);
    public function updateUserStatus($userId, $status);
    public function processLoanRequest($userId, $action);
}
```

## Data Models

### Extended Users Table

```sql
ALTER TABLE users ADD COLUMN (
    mobile_number VARCHAR(15) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    city_id INT,
    location_lat DECIMAL(10, 8),
    location_lng DECIMAL(11, 8),
    contacts_data JSON,
    registration_completed BOOLEAN DEFAULT FALSE,
    loan_status ENUM('none', 'pending', 'approved', 'rejected') DEFAULT 'none',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(id)
);
```

### Cities Reference Table

```sql
CREATE TABLE cities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    state VARCHAR(100),
    country VARCHAR(100) DEFAULT 'India',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Registration Sessions Table

```sql
CREATE TABLE registration_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id VARCHAR(255) NOT NULL,
    step_data JSON,
    current_step INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    INDEX(session_id)
);
```

## Error Handling

### Client-Side Validation
- Real-time field validation with visual feedback
- Permission denial handling with user-friendly messages
- Network error handling for API calls
- Form state recovery on page refresh

### Server-Side Validation
- Input sanitization and validation
- Duplicate email/mobile number checking
- Database constraint validation
- Session timeout handling

### Permission Errors
- Graceful handling of permission denials
- Clear messaging about required permissions
- Fallback options where applicable
- Retry mechanisms for failed permission requests

## Testing Strategy

### Unit Tests
- PHP unit tests for registration controller methods
- JavaScript unit tests for permission handling
- Database model validation tests
- Session management tests

### Integration Tests
- Complete registration flow testing
- Login with missing permissions flow
- Admin panel CRUD operations
- Cross-browser permission API testing

### User Acceptance Tests
- Multi-step form navigation
- Data persistence between steps
- Permission request flows
- Admin user management workflows

### Security Tests
- Input validation and sanitization
- Session security and timeout
- Permission data handling
- Admin access control verification