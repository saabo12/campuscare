# CampusCare - Campus Reporting System

Web application built with PHP and MySQL (course: Web Application Dev - PHP & MySQL, class CA23s).
Students report campus maintenance problems (chairs, projectors, computers, electricity, water, restrooms),
add a photo and location, and follow each report until its status is Resolved.

## Group members
1: saabiriin mohamud mohamed 
2: nabiila abdulahi yusuf
3: zamzam abdirahman mohamud
4: nafiza ahmed mohamud

## How to run
1. Install XAMPP and start Apache and MySQL.
2. Copy this folder to `htdocs/campuscare`.
3. In phpMyAdmin, import `database.sql`.
4. Open http://localhost/campuscare/login.php
5. Default admin login: `admin` / `Admin@123`

## Current features
- Registration with validation and profile picture upload
- Login with sessions, "remember me" cookie, and password reset
- Logout that destroys the session and cookie
- Automatic session expiry after 5 minutes of inactivity
- Students submit reports (category, title, location, details, photo) and track their status
- Students can edit or delete their own reports while they are Pending
- Admins see all reports, filter by status, change status (Pending / In Progress / Resolved) and delete
- Public home page with header, navigation, sidebar (categories), content (latest reports, status counts) and footer
- Admin: manage users (add, edit, delete, set type and status) and manage categories (add, rename, delete)
- My profile: every user can update their details, picture and password
