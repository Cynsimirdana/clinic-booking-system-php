# Clinic Appointment Booking System (PHP & MySQL)

A full-stack web application for booking and managing clinic appointments with role-based dashboards for patients and administrators.

## Features
- **Authentication & Security:** User registration and login using `password_hash()`, `password_verify()`, and PHP Sessions.
- **Database Integration:** Built with MySQL and PHP Data Objects (PDO) using prepared statements to prevent SQL injection.
- **Role-Based Dashboards:**
  - **Clients:** Book appointments, view status badges (`Pending`, `Confirmed`, `Completed`, `Cancelled`), and cancel upcoming visits.
  **Admins:** View all patient bookings via SQL `JOIN` and confirm, complete, or cancel appointments.
- **Double-Booking Prevention:** Automatically blocks conflicting bookings for the same service, date, and time.


## How to Run Locally
1. Copy the `booking-system` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in XAMPP.
3. Import `database.sql` in **phpMyAdmin** (`http://localhost/phpmyadmin`).
4. Open `http://localhost/booking-system/` in your browser.
