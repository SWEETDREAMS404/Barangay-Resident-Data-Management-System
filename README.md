# Barangay-Resident-Data-Management-System
A comprehensive web-based management system designed for efficient barangay administration, resident data management, document processing, and blotter record keeping.

✨ Features
👥 Resident Management

Self-registration system for residents
Profile verification workflow
Age categorization (Minor, Adult, Senior)
Automatic age calculation from date of birth
Comprehensive demographic tracking
Household grouping system

📄 Document Request Processing

Online document request submission
Supported documents:

Barangay Clearance
Barangay ID
Certificate of Residency
Certificate of Indigency
Business Permit
And more...


Multi-stage approval workflow
Payment tracking system
Document release management
Configurable document pricing

⚖️ Blotter Records Management

Online complaint/incident filing
Detailed incident documentation
Case status tracking (Pending, Resolved, Dismissed)
Searchable and filterable records
Complainant and respondent information

📊 Reporting & Analytics

Population statistics by age category
Document request analytics (monthly/yearly)
Gender and civil status demographics
Custom date-range reports
Print-ready report generation
Export capabilities

👔 Employee Management (Admin)

Official registration (Secretary, Captain, Staff)
Account activation/deactivation
Term tracking for officials
Role-based access control
Activity logging and audit trails

💰 Payment Management

Document fee tracking
Multiple payment methods (Cash, Online Payment)
Payment status monitoring
Configurable pricing system
Payment history records


🏗️ System Architecture
Database Structure
┌─────────────────┐
│     USERS       │ (Central entity for all system users)
│  - id           │
│  - username     │
│  - password     │
│  - role         │ (admin, secretary, captain, staff, resident)
│  - status       │ (active, inactive, deleted)
└────────┬────────┘
         │
    ┌────┴─────────────────────────────┐
    │                                  │
┌───▼──────────┐              ┌───────▼─────┐
│  OFFICIALS   │              │  RESIDENTS  │
│  - user_id   │              │  - user_id  │
│  - position  │              │  - age      │
│  - term_start│              │  - gender   │
└──────────────┘              └──────┬──────┘
                                     │
                    ┌────────────────┼────────────────┐
                    │                │                │
            ┌───────▼────────┐ ┌────▼────────┐ ┌────▼─────────┐
            │ DOCUMENT_      │ │  BLOTTER_   │ │ HOUSEHOLDS   │
            │ REQUESTS       │ │  RECORDS    │ │              │
            └────────────────┘ └─────────────┘ └──────────────┘
Key Entities

Users - Base table for all system users
Officials - Extended data for barangay officials (Secretary, Captain, Staff)
Residents - Extended profile data for residents
Document_Requests - Document request tracking
Document_Prices - Configurable document pricing
Blotter_Records - Incident/complaint records
Households - Household grouping data
Activity_Logs - System audit trail


👤 User Roles
🔴 Admin
Capabilities:

Register new officials (Secretary, Captain, Staff)
Activate/Deactivate employee accounts
Manage official terms
Delete employee accounts
View all system activities

Access: Full employee management

🟢 Barangay Captain
Capabilities:

View population statistics
Generate custom reports (Residents, Documents, Blotter)
View demographics and analytics
Monitor document request trends
View age category distributions

Access: Read-only analytics and reporting

🔵 Secretary
Capabilities:

Verify/Reject resident registrations
Process document requests (Approve/Reject)
Record and manage payments
Release approved documents
Manage blotter records
Create and manage households
Update document pricing
View activity logs

Access: Full operational management

🟡 Staff
Capabilities:

View all document requests
View document request status
View blotter records
Check document pricing

Access: Read-only monitoring

🟣 Resident
Capabilities:

Register profile
Request barangay documents
File complaints/blotter reports
Track request status
View personal document history
View complaint history

Access: Self-service operations

🚀 Installation
Prerequisites

PHP 7.4 or higher
MySQL 8.0 or higher
Apache/Nginx web server
phpMyAdmin (optional, for database management)

Step 1: Clone or Download
bash# Clone the repository
git clone https://github.com/sweetdremas404/barangay-system.git

# Or download and extract the ZIP file
Step 2: Move to Web Directory
bash# For XAMPP
mv barangay-system C:/xampp/htdocs/

# For WAMP
mv barangay-system C:/wamp64/www/

# For Linux/Apache
sudo mv barangay-system /var/www/html/
Step 3: Set Permissions (Linux only)
bashsudo chmod -R 755 /var/www/html/barangay-system
sudo chown -R www-data:www-data /var/www/html/barangay-system

💾 Database Setup
Option 1: Using phpMyAdmin

Open phpMyAdmin in your browser
Create a new database:

Database name: barangay_system
Collation: utf8mb4_general_ci


Import the SQL file:

Click on the barangay_system database
Go to the Import tab
Choose database/barangay_system.sql
Click Go



Option 2: Using MySQL Command Line
bash# Create database
mysql -u root -p -e "CREATE DATABASE barangay_system CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"

# Import SQL file
mysql -u root -p barangay_system < database/barangay_system.sql
Default Admin Account
After database setup, a default admin account is created:
Username: admin
Password: admin123
⚠️ IMPORTANT: Change the admin password immediately after first login!

⚙️ Configuration
Database Configuration
Edit config.php:
php<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'barangay_system');
define('DB_USER', 'root');
define('DB_PASS', ''); // Your MySQL password

// For production, use environment variables:
// define('DB_PASS', getenv('DB_PASSWORD'));
Security Settings

Change default admin password
Update database credentials in config.php
Enable HTTPS for production
Set proper file permissions


📖 Usage Guide
For Residents

Registration

Click "Register" on login page
Fill in personal information
Submit and wait for verification


Request Documents

Login to your account
Go to "Request Document"
Select document type and provide purpose
Submit request


File Complaints

Go to "File Complaint"
Fill in incident details
Submit blotter report



For Secretary

Verify Residents

Go to "Residents" section
Review pending registrations
Approve or reject applications


Process Document Requests

Go to "Document Requests"
Review pending requests
Approve with payment details or reject with remarks


Manage Payments

Go to "Payments" section
Record payments for approved documents
Release documents after payment



For Captain

View Analytics

Access dashboard for population overview
View age category statistics
Monitor document request trends


Generate Reports

Select date range
Choose report type (Residents, Documents, Blotter, or All)
Generate and print report



For Admin

Register Officials

Go to "Register Employee"
Fill in official details
Assign role and position


Manage Employees

View all employees
Activate/Deactivate accounts
Delete terminated employees

🛠️ Technologies Used
Backend

PHP 7.4+ - Server-side scripting
MySQL 8.0+ - Database management
PDO - Database abstraction layer

Frontend

HTML5 - Markup
CSS3 - Styling
JavaScript - Client-side interactivity
Responsive Design - Mobile-friendly interface

Libraries & Tools

password_hash() - Secure password hashing
PDO Prepared Statements - SQL injection prevention
Session Management - User authentication


📁 Project Structure
barangay-system/
├── config.php              # Database configuration
├── classes.php             # User classes (Admin, Secretary, Captain, Staff, Resident)
├── login.php               # Login page
├── register.php            # Resident registration
├── index.php               # Main router
├── admin_dashboard.php     # Admin interface
├── secretary_dashboard.php # Secretary interface
├── captain_dashboard.php   # Captain interface
├── staff_dashboard.php     # Staff interface
├── resident_dashboard.php  # Resident interface
├── images/                 # Image assets
├── database/              # SQL files
│   └── barangay_system.sql
└── README.md              # This file

🔒 Security Features

✅ Password Hashing - Using PHP password_hash()
✅ SQL Injection Prevention - PDO prepared statements
✅ XSS Protection - Input sanitization
✅ Session Management - Secure session handling
✅ Role-Based Access Control - Permission-based features
✅ Activity Logging - Complete audit trail
✅ Account Status Management - Active/Inactive/Deleted states


🐛 Known Issues & Limitations

Print functionality may vary across browsers
Date range reports require manual date selection
Auto-cleanup for rejected accounts runs on page load (should be cron job)
No email notifications yet
Limited to single barangay deployment


🔮 Future Enhancements

 Email notifications for request status
 SMS integration for document release alerts
 Digital signature support
 QR code generation for document verification
 Mobile application
 Multi-barangay support
 Advanced analytics dashboard
 Export to Excel/PDF
 Online payment gateway integration
 Automated backup system


🤝 Contributing
Contributions are welcome! Please follow these steps:

Fork the repository
Create a feature branch (git checkout -b feature/AmazingFeature)
Commit your changes (git commit -m 'Add some AmazingFeature')
Push to the branch (git push origin feature/AmazingFeature)
Open a Pull Request

👨‍💻 Developer
John Joshua Bandola

Email: johnjoshubandola1@gmail.com
GitHub: @Sweetdreams404
