# Agent Allocation System - Installation Guide

A PHP-based web application for managing agent allocation requests with role-based access control.

## Features
- ✅ Role-based authentication (Main Manager vs Team Managers)
- ✅ Request submission form with emergency support option
- ✅ Agent allocation dashboard
- ✅ Request tracking and logging
- ✅ User and agent management
- ✅ MySQL database backend

## Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx) with PHP support
- Modern web browser

## Installation Steps

### 1. Upload Files to Your Server
Upload all PHP files to your web server directory:
- index.php (login page - this is your main entry point)
- config.php
- dashboard.php
- submit_request.php
- request_log.php
- manage_users.php
- logout.php
- database.sql

### 2. Create MySQL Database
Option A - Using phpMyAdmin:
1. Log into phpMyAdmin (usually at yourdomain.com/phpmyadmin)
2. Click "Import" tab
3. Choose the `database.sql` file
4. Click "Go" to execute

Option B - Using MySQL Command Line:
```bash
mysql -u your_username -p < allocateUsers.sql
```

### 3. Configure Database Connection
Edit the `config.php` file and update these lines:

```php
define('DB_HOST', 'localhost');              // Usually 'localhost'
define('DB_USER', 'your_db_username');       // Your MySQL username
define('DB_PASS', 'your_db_password');       // Your MySQL password
define('DB_NAME', 'agent_allocation');       // Database name
```

### 4. Set File Permissions
Ensure PHP can read all files:
```bash
chmod 644 *.php
```

### 5. Access the Application
Open your browser and go to:
```
http://yourdomain.com/
```

## Default Login Credentials

### Main Manager
- **Username:** admin
- **Password:** admin123

### Sample Team Manager
- **Username:** sarah.johnson
- **Password:** manager123

⚠️ **IMPORTANT:** Change these default passwords immediately after first login!

## User Roles

### Main Manager
- View all pending requests
- Allocate agents to requests
- View request log/history
- Create/delete managers and agents
- Access to full dashboard

### Team Manager
- Submit agent requests
- View only the request submission form
- Cannot access dashboard or logs

## How to Use

### For Team Managers:
1. Log in with your credentials
2. Fill out the agent request form
3. Submit your request
4. Wait for the main manager to allocate agents

### For Main Manager:
1. Log in with main manager credentials
2. View pending requests in the dashboard
3. Click on a request to select it
4. Select appropriate agents from the list
5. Click "Allocate Selected Agents"
6. View request history in the log

### Creating New Users/Agents:
1. Log in as main manager
2. Click "Manage Users" button
3. Fill out the forms to create new managers or agents
4. New users can log in immediately

## Database Structure

### Tables:
- **users** - Managers and main manager accounts
- **agents** - Available agents with schedules and subgroups
- **requests** - Agent allocation requests
- **allocations** - Links requests to assigned agents

## Troubleshooting

### "Connection failed" error:
- Check your database credentials in config.php
- Ensure MySQL service is running
- Verify database name exists

### Can't log in:
- Check username/password (case-sensitive)
- Ensure database.sql was imported correctly
- Clear browser cookies/cache

### Pages redirect to login:
- PHP sessions might not be working
- Check PHP session configuration
- Ensure cookies are enabled in browser

### Blank white page:
- Enable PHP error reporting temporarily:
  Add to top of config.php:
  ```php
  error_reporting(E_ALL);
  ini_set('display_errors', 1);
  ```

## Security Recommendations

1. **Change default passwords immediately**
2. Use HTTPS (SSL certificate) for production
3. Use strong passwords for all accounts
4. Regularly backup your database
5. Keep PHP and MySQL updated
6. Restrict database user permissions
7. Consider adding rate limiting for login attempts

## Database Backup

To backup your database:
```bash
mysqldump -u your_username -p agent_allocation > backup.sql
```

To restore:
```bash
mysql -u your_username -p agent_allocation < backup.sql
```

## Support

For issues or questions:
1. Check the troubleshooting section
2. Review PHP error logs
3. Verify all installation steps were completed
4. Check MySQL error logs

## File Structure
```
/
├── index.php              # Login page (START HERE)
├── config.php             # Database configuration
├── dashboard.php          # Main manager dashboard
├── submit_request.php     # Request submission form
├── request_log.php        # Request history
├── manage_users.php       # User/agent management
├── logout.php             # Logout handler
├── database.sql           # Database setup script
└── README.md              # This file
```

## Version
Version 1.0 - February 2026
