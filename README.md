# 🎉 Eventra - Event Discovery Platform

A modern, full-featured event discovery and booking platform built with PHP, MySQL, and vanilla JavaScript.

## ✨ Features

### User Features
- 🎫 Browse and search events with advanced filters
- 🔍 Auto-scrolling homepage carousel
- 💳 Secure ticket booking with payment processing
- 📱 Fully responsive design (mobile, tablet, desktop)
- ⭐ Favorite events
- 📊 Personal dashboard with booking history
- 🎟️ Digital tickets with QR codes
- ⚡ Real-time ticket availability

### Admin Features
- 📈 Analytics dashboard with statistics
- ➕ Add/Edit/Delete events
- 🖼️ Image upload management
- 📋 View all bookings
- 👥 User management
- ⚠️ Low ticket alerts

## 🛠️ Technology Stack

- **Frontend:** HTML5, CSS3, JavaScript (Vanilla)
- **Backend:** PHP 8.2
- **Database:** MySQL
- **Server:** Apache (XAMPP)
- **Icons:** Font Awesome 6.4
- **Fonts:** Google Fonts (Poppins, Inter)

## 📦 Installation

### Prerequisites
- XAMPP (or similar) with PHP 8+ and MySQL
- Web browser (Chrome, Firefox, Edge)

### Setup Steps

1. **Clone/Download** the project to `C:\xampp\htdocs\event-discovery\`

2. **Start XAMPP**
   - Start Apache
   - Start MySQL

3. **Create Database**
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Create database: `event_discovery`
   - Import the SQL file (if provided) or run the setup queries

4. **Configure Database**
   - Edit `config/database.php`
   - Update credentials if needed (default: root/no password)

5. **Set Permissions**
   - Ensure `/uploads/` folder is writable

6. **Access the Site**
   - Homepage: `http://localhost/event-discovery/`
   - Admin Panel: `http://localhost/event-discovery/admin/`

## 🔐 Default Login Credentials

### Admin Account
- Email: `admin@eventhub.com`
- Password: `admin123`

### Test User (Create via registration)
- Use the Sign Up page to create test accounts

## 📁 Project Structure