# Requirements Document

## Introduction

This feature will implement a multi-step registration form that collects user information across multiple steps including contact details, personal information, location data, and permissions. The registration process will be broken down into manageable steps with validation at each stage, and all collected data will be stored in the database and made available to administrators for management and loan processing.

## Requirements

### Requirement 1

**User Story:** As a new user, I want to register by providing my mobile number and email first, so that I can create an account with my basic contact information.

#### Acceptance Criteria

1. WHEN a user accesses the registration page THEN the system SHALL display Step 1 with mobile number and email fields
2. WHEN a user enters mobile number and email THEN the system SHALL validate the format and uniqueness
3. WHEN validation passes THEN the system SHALL save the contact data and proceed to Step 2
4. WHEN validation fails THEN the system SHALL display specific error messages for each field
5. WHEN mobile number or email already exists THEN the system SHALL display appropriate error message

### Requirement 2

**User Story:** As a registering user, I want to provide my personal details including full name, gender, and city location, so that I can complete my profile information.

#### Acceptance Criteria

1. WHEN a user reaches Step 2 THEN the system SHALL display fields for full name, gender selection, and city dropdown
2. WHEN a user selects gender THEN the system SHALL provide options (Male, Female, Other)
3. WHEN a user selects city THEN the system SHALL display a list of available cities from the database
4. WHEN all fields are completed THEN the system SHALL validate required fields before proceeding
5. WHEN validation passes THEN the system SHALL save personal data and proceed to Step 3

### Requirement 3

**User Story:** As a registering user, I want to grant location access permission, so that the system can verify my current location for security purposes.

#### Acceptance Criteria

1. WHEN a user reaches Step 3 THEN the system SHALL request location permission from the browser
2. WHEN location permission is requested THEN the system SHALL display explanation of why location is needed
3. WHEN user grants location permission THEN the system SHALL capture and store the coordinates
4. WHEN user denies location permission THEN the system SHALL not allow progression to next step
5. WHEN location is successfully captured THEN the system SHALL proceed to Step 4

### Requirement 4

**User Story:** As a registering user, I want to grant mobile contacts access permission, so that the system can access my contacts for verification purposes.

#### Acceptance Criteria

1. WHEN a user reaches Step 4 THEN the system SHALL request contacts permission
2. WHEN contacts permission is requested THEN the system SHALL explain why contact access is needed
3. WHEN user grants contacts permission THEN the system SHALL access and store relevant contact information
4. WHEN user denies contacts permission THEN the system SHALL not allow completion of registration
5. WHEN contacts are successfully accessed THEN the system SHALL proceed to final registration step

### Requirement 5

**User Story:** As a registering user, I want to upload my Aadhaar document, so that I can verify my identity for loan eligibility.

#### Acceptance Criteria

1. WHEN a user reaches Step 5 THEN the system SHALL display Aadhaar document upload interface
2. WHEN a user selects an Aadhaar file THEN the system SHALL validate file type and size
3. WHEN file validation passes THEN the system SHALL upload and store the Aadhaar document
4. WHEN upload is successful THEN the system SHALL save document details to database and proceed to Step 6
5. WHEN upload fails THEN the system SHALL display error message and allow retry

### Requirement 6

**User Story:** As a registering user, I want to upload my PAN card and salary slip documents, so that I can provide income verification for loan processing.

#### Acceptance Criteria

1. WHEN a user reaches Step 6 THEN the system SHALL display PAN and salary slip upload interface
2. WHEN a user selects PAN and salary slip files THEN the system SHALL validate file types and sizes
3. WHEN file validation passes THEN the system SHALL upload and store both documents
4. WHEN uploads are successful THEN the system SHALL save document details to database and proceed to Step 7
5. WHEN uploads fail THEN the system SHALL display specific error messages for each document

### Requirement 7

**User Story:** As a registering user, I want to upload a selfie with my Aadhaar card, so that I can complete identity verification.

#### Acceptance Criteria

1. WHEN a user reaches Step 7 THEN the system SHALL display selfie with Aadhaar upload interface
2. WHEN a user takes or selects a selfie photo THEN the system SHALL validate image quality and format
3. WHEN validation passes THEN the system SHALL upload and store the selfie document
4. WHEN upload is successful THEN the system SHALL save document details and proceed to final step
5. WHEN upload fails THEN the system SHALL display error message and allow retry

### Requirement 8

**User Story:** As a registering user, I want to complete my registration and have my data saved, so that I can access the loan system with my verified account.

#### Acceptance Criteria

1. WHEN a user completes all steps THEN the system SHALL display a registration summary
2. WHEN user confirms registration THEN the system SHALL save all collected data to the users table
3. WHEN registration is successful THEN the system SHALL create a user account with default status
4. WHEN registration is complete THEN the system SHALL redirect user to login page with success message
5. WHEN registration fails THEN the system SHALL display error message and allow retry

### Requirement 9

**User Story:** As a returning user, I want to be prompted for missing location and contacts permissions during login, so that my profile remains complete and up-to-date.

#### Acceptance Criteria

1. WHEN a user logs in THEN the system SHALL check if location data exists in their profile
2. WHEN location data is missing THEN the system SHALL request location permission before allowing access
3. WHEN a user logs in THEN the system SHALL check if contacts data exists in their profile
4. WHEN contacts data is missing THEN the system SHALL request contacts permission before allowing access
5. WHEN all required permissions are granted THEN the system SHALL allow normal login access

### Requirement 10

**User Story:** As an administrator, I want to view and manage all registered users and their details, so that I can process loan applications and manage user accounts.

#### Acceptance Criteria

1. WHEN an admin accesses the user management section THEN the system SHALL display all registered users
2. WHEN an admin views a user's details THEN the system SHALL show all registration data including documents and loan status
3. WHEN an admin receives a loan request THEN the system SHALL display accept/reject options
4. WHEN an admin performs CRUD operations THEN the system SHALL update user data accordingly
5. WHEN an admin changes user status THEN the system SHALL log the action and update the database