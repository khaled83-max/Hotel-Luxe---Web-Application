# Hotel Luxe - Web Application

A PHP and Javascript based web application for managing hotel room bookings, checking availability, and handling payments.

## Features
- Search for available rooms
- Book rooms and select payment methods
- Secure admin dashboard for managing reservations and rooms
- Responsive, premium design

## Setup Instructions

1. **Clone the repository**
2. **Database Setup**
   - Import the `database.sql` file into your MySQL database to create the required tables.
   - Run `database_patch.sql` to insert or update the admin credentials.
3. **Configuration**
   - Rename `.env.example` to `.env` (if provided) or create a new `.env` file in the root directory.
   - Update the `.env` file with your database and SMTP credentials.
     ```env
     DB_HOST="127.0.0.1"
     DB_PORT=3306
     DB_USER="root"
     DB_PASS=""
     DB_NAME="hotel_luxe"

     SMTP_HOST="smtp.gmail.com"
     SMTP_PORT=587
     SMTP_USER="your_email@gmail.com"
     SMTP_PASS="your_app_password"
     ```
4. **Run**
   - Host the application using XAMPP, WAMP, or any other PHP development server.
   - Navigate to the project folder in your browser.

## Technologies Used
- PHP (Vanilla)
- MySQL (PDO)
- HTML/CSS/Vanilla JS
