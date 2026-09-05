# PUP Biñan Campus Website

A dynamic campus information and content management website developed for the **Polytechnic University of the Philippines — Biñan Campus**.

The system provides students, visitors, and campus personnel with access to university information, announcements, events, academic programs, admissions information, student services, campus offices, and other campus resources.

It also includes an **administrative dashboard** for managing website content, users, announcements, events, forms, campus information, analytics, and other site features.

---

## Overview

The PUP Biñan Campus Website serves as a centralized digital platform for campus information and communication.

The public-facing website allows users to browse important campus information, while the administration system allows authorized personnel to manage the content displayed throughout the website.

The project also includes website analytics and a lightweight FAQ retrieval system that helps visitors find information from existing campus pages.

---

## Main Features

### Public Website

The public website provides information and resources including:

* Campus announcements
* Campus events
* Admission information
* Academic programs
* Student services
* Campus life
* Campus offices
* Campus officials
* Frequently Asked Questions
* Contact information
* Downloadable forms and resources
* Campus gallery
* Social media links
* Visitor and page-view tracking

The homepage dynamically retrieves content from the database, including announcements, events, website settings, social links, and analytics information.

---

## Admin Dashboard

The system contains a dedicated administration area where authorized users can manage campus website content.

Administrative functionality includes:

* Admin authentication
* Admin user management
* Role-based administrative access
* Password change functionality
* Forgot-password and password-reset workflow
* Announcement management
* Event management
* Campus office management
* Campus official management
* Form management
* Website history/content management
* Freedom Wall moderation
* CSV analytics
* Website statistics
* Site configuration and settings

The admin system allows the website to be maintained without manually editing the public pages every time campus information changes.

---

## Announcements and Events

Announcements and campus events are stored in the database and displayed dynamically on the website.

The system supports information such as:

* Event title
* Description
* Start date
* End date
* Location
* Author
* Creator
* Approval information
* Homepage visibility

This provides a centralized source for campus activities and announcements.

---

## Campus Content Management

Administrators can maintain information about the campus through the dashboard.

Managed content includes:

* Campus offices
* Campus officials
* Campus history
* Campus gallery
* Website settings
* Social links
* Forms and downloadable resources

This allows website information to be updated through administrative interfaces instead of modifying the source code directly.

---

## Freedom Wall

The project includes a **Freedom Wall** where users can submit posts through the public website.

The system includes API endpoints for:

* Submitting Freedom Wall posts
* Retrieving Freedom Wall posts
* Moderating submitted posts through the admin dashboard

The Freedom Wall has its own database structure and administrative management interface.

---

## Campus FAQ Assistant

The website contains a lightweight retrieval-based FAQ assistant.

The assistant searches information from important campus pages such as:

* FAQs
* About
* Admissions
* Academic Programs
* Student Services
* Campus Life
* Contact information

Instead of using an external Large Language Model, the system performs local text retrieval.

The workflow is approximately:

```text
User Question
     ↓
Normalize and tokenize the question
     ↓
Search indexed campus page content
     ↓
Score passages using TF-IDF-like matching
     ↓
Select the most relevant information
     ↓
Return answer, related questions, and sources
```

This makes the chatbot lightweight because it does not require an external AI API.

---

## Website Analytics

The project includes a custom analytics system.

The application records information such as:

* Website visitors
* Page visits
* Page views
* CSV-based analytics data
* Homepage visitor statistics

Analytics functionality is separated into the `DATAANALYTICS` module and is also accessible through the administration dashboard.

---

## Email and Password Recovery

The project uses **PHPMailer** for email-related functionality.

Composer dependency:

```json
{
    "require": {
        "phpmailer/phpmailer": "^7.0"
    }
}
```

The admin system also contains password recovery functionality including reset and OTP-related database fields.

---

# Technology Stack

## Backend

* PHP
* MySQL / MariaDB
* MySQLi
* PHP Sessions
* JSON-based PHP API endpoints

## Frontend

* HTML5
* CSS3
* JavaScript
* PHP-rendered pages

## Database

* MySQL / MariaDB
* SQL migration/setup scripts

## Package Management

* Composer

## Email

* PHPMailer

## Server

The application can run using a PHP/Apache/MySQL development environment such as:

* XAMPP
* WAMP
* LAMP
* Standalone Apache + PHP + MySQL

---

# Project Structure

A simplified representation of the repository is:

```text
PUPBinanWebsite/
│
├── admin/
│   ├── api/
│   ├── includes/
│   ├── admin_users.php
│   ├── announcements.php
│   ├── campus_offices.php
│   ├── campus_officials.php
│   ├── change_password.php
│   ├── csv_analytics.php
│   ├── dashboard.php
│   ├── forgot_password.php
│   ├── forms.php
│   ├── freedom-wall.php
│   ├── history.php
│   └── ...
│
├── api/
│   ├── calendar.php
│   ├── chatbot.php
│   ├── csv_data.php
│   ├── get-freedom-wall-posts.php
│   ├── save-freedom-wall-post.php
│   └── search.php
│
├── asset/
│
├── components/
│   ├── hero-video.php
│   ├── hero-video-examples.php
│   └── README-hero-video.md
│
├── DATAANALYTICS/
│   ├── db.php
│   ├── page_visits.php
│   ├── page_views.php
│   └── ...
│
├── database/
│   ├── events_table.sql
│   ├── campus_gallery_table.sql
│   ├── campus_offices_table.sql
│   ├── campus_officials_table.sql
│   ├── freedom_wall_posts.sql
│   ├── csv_uploads_table.sql
│   └── ...
│
├── files/
│
├── images/
│
├── pages/
│   ├── about.php
│   ├── admission_guide.php
│   ├── campuslife.php
│   ├── contact.php
│   ├── faq.php
│   ├── programs.php
│   ├── services.php
│   └── ...
│
├── homepage.php
├── composer.json
├── composer.lock
├── .htaccess
└── README.md
```

---

# How the Application Works

At a high level, the application follows this flow:

```text
Visitor
   ↓
PHP Public Pages
   ↓
PHP Backend Logic
   ↓
MySQL Database
   ↓
Dynamic Website Content
```

For administrators:

```text
Administrator
   ↓
Admin Login
   ↓
Admin Dashboard
   ↓
Manage Website Content
   ↓
PHP / MySQL
   ↓
Updated Public Website
```

This means most website content can be stored and managed through the database instead of being permanently hard-coded into individual pages.

---

# Local Development Setup

## 1. Requirements

Make sure the following are installed:

* PHP
* MySQL or MariaDB
* Apache or another PHP-compatible web server
* Composer

Using **XAMPP** is one of the easiest options for local development.

---

## 2. Clone the Repository

```bash
git clone https://github.com/Loyd22/PUPBinanWebsite.git
```

Move into the project directory:

```bash
cd PUPBinanWebsite
```

---

## 3. Install PHP Dependencies

Run:

```bash
composer install
```

This installs the PHP packages defined in `composer.json`, including PHPMailer.

---

## 4. Create the Database

Create a MySQL database for the application.

The current development configuration uses:

```text
pupbcadmin6
```

You may create it through phpMyAdmin or MySQL:

```sql
CREATE DATABASE pupbcadmin6
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

---

## 5. Import Database Tables

The `/database` directory contains SQL scripts used to create or modify different parts of the database.

Examples include:

```text
events_table.sql
campus_gallery_table.sql
campus_offices_table.sql
campus_officials_table.sql
freedom_wall_posts.sql
csv_uploads_table.sql
admin_password_resets.sql
```

Import the required SQL files using:

* phpMyAdmin

or:

```bash
mysql -u root -p pupbcadmin6 < database/events_table.sql
```

Repeat this for the database scripts required by your environment.

---

## 6. Configure the Database Connection

The database connection is currently located in:

```text
DATAANALYTICS/db.php
```

Example development configuration:

```php
$host = "127.0.0.1:3307";
$user = "root";
$pass = "";
$database = "pupbcadmin6";
```

Change these values according to your local MySQL configuration.

For example, a default XAMPP MySQL configuration commonly uses:

```php
$host = "127.0.0.1:3306";
$user = "root";
$pass = "";
$database = "pupbcadmin6";
```

---

## 7. Start the Development Server

If using XAMPP:

1. Start **Apache**
2. Start **MySQL**
3. Place the repository inside the `htdocs` directory

Example:

```text
C:\xampp\htdocs\PUPBinanWebsite
```

Then open:

```text
http://localhost/PUPBinanWebsite/
```

Depending on the Apache configuration, the homepage can also be accessed through:

```text
http://localhost/PUPBinanWebsite/homepage.php
```

---

# API Endpoints

The application contains several PHP API endpoints.

### Calendar

```text
api/calendar.php
```

Handles calendar/event-related requests.

### Campus FAQ Assistant

```text
api/chatbot.php
```

Accepts a user question and searches campus website content for relevant information.

Expected request format:

```json
{
    "q": "What programs are available?"
}
```

The response may contain:

```json
{
    "answer": "...",
    "related": [],
    "sources": []
}
```

### Freedom Wall

Retrieve posts:

```text
api/get-freedom-wall-posts.php
```

Submit posts:

```text
api/save-freedom-wall-post.php
```

### Analytics Data

```text
api/csv_data.php
```

Provides data used by the site's CSV analytics functionality.

---

# Database Design

The application uses multiple tables for different website modules.

Some of the main entities include:

```text
Admins
Events
Announcements
Visitors
Page Visits
Page Views
Campus Offices
Campus Officials
Campus Gallery
Freedom Wall Posts
CSV Uploads
Site Settings
Social Links
Password Resets
```

Database schema changes and table creation scripts are maintained inside:

```text
database/
```

---

# Security Features

The project contains several security-related mechanisms, including:

* Admin authentication
* Password management
* Password reset functionality
* OTP/reset-related fields
* Prepared SQL statements in parts of the application
* Input validation
* HTTP method validation for API routes
* HTML sanitization
* Administrative access controls
* Admin role support

For production deployment, sensitive configuration such as database credentials and email credentials should be moved to environment variables instead of being stored directly inside PHP source files.

Example future configuration:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pupbcadmin6
DB_USERNAME=root
DB_PASSWORD=
```

---

# Development Notes

The application currently follows a traditional PHP architecture where:

```text
Page
 ↓
PHP logic
 ↓
Database query
 ↓
HTML response
```

Some functionality has already been separated into:

* API endpoints
* reusable components
* database scripts
* analytics modules
* admin includes
* helper functions

This provides a foundation for further modularization as the application grows.

---

# Potential Future Improvements

Possible future improvements include:

* Move database credentials to environment variables
* Create a centralized application configuration layer
* Consolidate database migrations
* Separate database access from page rendering
* Introduce repository/service layers
* Add automated PHPUnit tests
* Add API integration tests
* Add CSRF protection to administrative forms
* Improve role-based authorization
* Add centralized logging and error handling
* Add Docker development environment
* Add CI/CD using GitHub Actions
* Improve accessibility
* Improve responsive/mobile UI
* Add database backup procedures
* Add deployment documentation
* Expand the FAQ assistant with semantic search or a full RAG pipeline

---

# Project Purpose

This project demonstrates the development of a complete dynamic campus website combining:

* Web development
* Backend development
* Database management
* Administrative content management
* Authentication
* Analytics
* API development
* Information retrieval
* Website maintenance tools

The objective is to provide the **PUP Biñan Campus community** with a centralized and maintainable platform for accessing campus information and services.

---

# Repository

GitHub:

```text
https://github.com/Loyd22/PUPBinanWebsite
```

---

## Institution

**Polytechnic University of the Philippines**
**Biñan Campus**
Biñan, Laguna, Philippines

---

## Disclaimer

This repository is intended for the development and maintenance of the PUP Biñan Campus website.

University names, logos, images, and other official materials remain the property of their respective owners.
