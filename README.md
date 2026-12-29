# SwiftRide — Online Bus Reservation System

**University of Embu | Department of Computer Science | Final Year Project 2026**
TechCentric Group

---

## Project Overview

SwiftRide is a web-based bus ticket reservation system built for the Kenyan travel market. The system allows passengers to search for available buses, select seats interactively, pay via simulated M-Pesa, and receive a digital e-ticket. A full administrative dashboard allows bus operators to manage routes, buses, bookings, payments, users, and promotional codes.

The name SwiftRide comes from the Swahili word *safari* (journey/travel), reflecting the platform's purpose of connecting Kenyan travellers with reliable bus services.

---

## Technologies Used

| Layer        | Technology                     |
|-------------|--------------------------------|
| Frontend    | HTML5, CSS3, JavaScript        |
| Backend     | PHP 7.4+                       |
| Database    | MySQL (via XAMPP)              |
| Server      | Apache (XAMPP)                 |
| Development | Visual Studio Code             |
| Charts      | Chart.js 4.4                   |
| Fonts       | Google Fonts (Poppins, DM Sans)|

---

## System Requirements

- Windows 10 or 11
- XAMPP (Apache + MySQL + PHP 7.4+)
- Visual Studio Code (recommended editor)
- Any modern web browser (Chrome, Firefox, Edge)
- Internet connection (for Google Fonts and Unsplash images)

---

## Installation and Setup

### Step 1 — Install XAMPP

Download and install XAMPP from https://www.apachefriends.org.

### Step 2 — Copy the Project

Copy the `bus-reservation-system` folder into your XAMPP htdocs directory:

```
C:\xampp\htdocs\bus-reservation-system\
```

After copying, your folder structure should look like:

```
C:\xampp\htdocs\bus-reservation-system\
  index.php
  login.php
  register.php
  search.php
  seats.php
  book.php
  payment.php
  confirmation.php
  my_bookings.php
  review.php
  about.php
  logout.php
  config\
    db.php
    security.php
    mailer.php
  css\
    style.css
  admin\
    dashboard.php
    login.php
    ...
  database\
    bus_system.sql
```

### Step 3 — Start XAMPP

1. Open XAMPP Control Panel
2. Click **Start** next to **Apache**
3. Click **Start** next to **MySQL**

Both status indicators should turn green.

### Step 4 — Create the Database

1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **New** in the left sidebar
3. Enter the database name: `bus_system`
4. Set collation to: `utf8mb4_general_ci`
5. Click **Create**

### Step 5 — Import the SQL File

1. Click on `bus_system` in the left sidebar to select it
2. Click the **Import** tab at the top
3. Click **Choose File**
4. Navigate to: `C:\xampp\htdocs\bus-reservation-system\database\bus_system.sql`
5. Click **Go** at the bottom of the page
6. You should see the message: *"Import has been successfully finished"*

### Step 6 — Run the Application

Open your browser and go to:

```
http://localhost/bus-reservation-system/
```

The SwiftRide homepage should load with the full design.

---

## Default Login Credentials

### Passenger Account
Register a new account at `/register.php` using any email and password.

### Admin Panel
The admin panel is at a separate URL not linked from the public site:

```
http://localhost/bus-reservation-system/admin/login.php
```

| Field    | Value     |
|----------|-----------|
| Username | admin     |
| Password | admin123  |

**Important:** Change this password after first login via the Settings page.

---

## Database Configuration

The default settings work with a standard XAMPP installation (user `root`, no password, database `bus_system`).

To use other details, choose one:

- Open `setup.php` and fill in the form. It saves them in `config/local.php`. It opens only from localhost; on a live server, first upload an empty file named `config/allow_setup.txt` to unlock it.
- Set `DB_HOST`, `DB_USER`, `DB_PASSWORD` and `DB_NAME` in the server's environment.

Emails (booking, cancellation and password reset) need a [Resend](https://resend.com) key. Set `RESEND_API_KEY`, `RESEND_FROM` and `SITE_URL` in the environment. Without a key no email is sent, and the password reset page tells passengers to contact you.

### Updating from an older version

Copy the new files over the old ones, but keep a copy of your old `config/db.php` if you changed it. The first page you open adds the new booking columns by itself. Existing routes become daily routes, which is how they already behaved.

---

## System Features

### Passenger Features

**Homepage**
- Search form with origin, destination and travel date
- Popular routes section with route images
- Scrolling gallery of Kenyan destinations
- Recent passenger reviews
- How It Works section

**Booking Flow**
1. Search for available buses by origin, destination and date
2. View available buses with times, prices and available seats
3. Select a seat on the seat map. Seats are sold per travel date and held for 30 minutes
4. Confirm the booking details, and add a promo code if you have one
5. Enter M-Pesa phone number and transaction code (simulated payment)
6. Receive a digital e-ticket with booking reference number
7. Leave a star rating and written review after travel

**User Account**
- Create account with email and password
- View all past and upcoming bookings
- Cancel a booking or move it to another date, up to the number of hours set by the admin
- Reset a forgotten password by email

### Admin Features

All admin pages require login and are protected from unauthorised access.

**Dashboard**
- Total bookings, revenue, users and pending payment counts
- 7-day revenue and booking trend chart (dual-axis)
- 6-month bar chart
- Popular routes with occupancy bars
- Recent bookings table
- Top passengers by spending

**Bookings Management**
- View all bookings with search and filter tabs (All, Confirmed, Pending, Cancelled)
- Pagination with 15 records per page
- Export to CSV
- Cancel individual bookings

**Payments**
- View all M-Pesa transaction records
- Filter by status (completed, pending, failed)
- Revenue summary statistics
- Export to CSV

**Reports and Analytics**
- 12-month revenue bar chart
- Booking status distribution doughnut chart
- Monthly booking trend line chart
- Bookings by day of week chart
- Route performance table with revenue and occupancy
- Bus utilisation bars

**Fleet Management**
- Add buses with name, number plate, seat count and class
- Auto-generates all seats when a bus is added
- View routes count and total trips per bus

**Route Management**
- Add routes with origin, destination, times and prices
- Assign buses to routes
- Set travel dates
- View booking count per route

**User Management**
- View all registered passengers
- Search by name or email
- Block or unblock accounts
- Delete users (removes their bookings, payments and reviews too)

**Trip Management**
- View all routes with passenger manifests
- See passenger names, seats and amounts per trip
- Track occupancy percentage per trip

**Seat Manager**
- Select any bus to view its visual seat map
- Green seats are available, red are booked
- Occupancy progress bar per bus

**Promo Codes**
- Create discount codes (percentage or fixed amount)
- Set maximum uses, expiry dates and descriptions
- Enable or disable codes
- View redemption counts

**Audit Logs**
- Complete timeline of bookings, payments and registrations
- Filter by module type (Booking, Payment, User)

**Settings**
- Update site name, contact details and M-Pesa paybill
- Enable or disable maintenance mode
- Change admin password
- View database table sizes and PHP version

---

## Security Implementation

The following security measures have been implemented as part of the system:

| Feature | Implementation |
|---------|---------------|
| Password hashing | bcrypt (cost 12) — replaces MD5 |
| SQL injection prevention | Prepared statements (mysqli) throughout |
| CSRF protection | Token per session on all POST forms |
| Rate limiting | Login (5 attempts/15 min), Registration (5/10 min), Payment (10/hr) |
| Session security | httponly cookies, strict mode, 30-minute rotation |
| IDOR prevention | All resources checked against logged-in user ID |
| Input sanitisation | safe_str(), safe_int(), safe_email() on all inputs |
| Admin access control | assert_admin() on every admin page |
| Security logging | Events logged to security_log table |
| XSS prevention | htmlspecialchars() on all output |
| Security headers | X-Frame-Options, X-XSS-Protection, Referrer-Policy |

---

## Database Schema

The system uses 13 tables:

| Table           | Purpose                                    |
|----------------|--------------------------------------------|
| users          | Registered passenger accounts              |
| admin          | Admin login credentials                    |
| buses          | Bus fleet (name, number, seats, class)     |
| routes         | Routes with times, prices and assigned bus |
| seats          | Individual seat records per bus            |
| bookings       | Passenger bookings with status             |
| payments       | M-Pesa payment records                     |
| reviews        | Star ratings and written reviews           |
| promo_codes    | Discount codes and usage tracking          |
| system_settings| Admin-configurable site settings           |
| login_attempts | Rate limiting records                      |
| auth_tokens    | Password reset tokens                      |
| security_log   | Security event audit trail                 |

---

## Email Integration (Optional)

The system supports transactional email via the Resend API. Emails are sent for:

- Welcome message on registration
- Booking confirmation after payment
- Password reset (token link)
- Booking cancellation

To enable emails:
1. Create a free account at https://resend.com
2. Generate an API key
3. Open `config/mailer.php`
4. Replace `re_xxxxxxxxx` with your actual API key

Without a configured API key the system runs normally — emails are simply skipped. This feature is optional and does not affect core functionality.

---

## Folder Structure

```
bus-reservation-system/
|
|-- index.php               Homepage with search and hero section
|-- login.php               User login (split-screen design)
|-- register.php            User registration
|-- logout.php              Destroys session and redirects
|-- search.php              Bus search results listing
|-- seats.php               Interactive seat selection map
|-- book.php                Booking confirmation page
|-- payment.php             M-Pesa payment entry and simulation
|-- confirmation.php        E-ticket display page
|-- my_bookings.php         User booking history
|-- review.php              Star rating and written review form
|-- about.php               About SwiftRide and TechCentric Group
|
|-- config/
|   |-- db.php              Database connection and session setup
|   |-- security.php        Security functions (CSRF, rate limit, bcrypt)
|   |-- mailer.php          Resend email API integration
|
|-- css/
|   |-- style.css           Main stylesheet for user-facing pages
|
|-- admin/
|   |-- _layout.php         Shared admin sidebar and topbar
|   |-- _footer.php         Shared admin page closing
|   |-- login.php           Admin-only login page
|   |-- logout.php          Admin session destroy
|   |-- dashboard.php       Overview charts and statistics
|   |-- view_bookings.php   Booking management and CSV export
|   |-- payments.php        Payment records
|   |-- reports.php         Charts and analytics
|   |-- manage_buses.php    Bus fleet management
|   |-- manage_routes.php   Route and schedule management
|   |-- manage_users.php    User management (block/delete)
|   |-- trip_management.php Passenger manifests per trip
|   |-- seat_manager.php    Visual seat map per bus
|   |-- promo_codes.php     Discount code management
|   |-- audit_logs.php      Security and activity log
|   |-- settings.php        System settings and password change
|   |-- css/
|       |-- admin.css       Admin panel stylesheet
|
|-- database/
|   |-- bus_system.sql              Database import file
|
|-- migrate_security.php    One-time security migration (delete after use)
|-- setup.php               Browser-based DB config (delete after use)
|-- README.md               This file
```

---

## Test Data Included

The SQL file includes sample data to demonstrate all features immediately after import:

- 4 buses (Nairobi Express, Coast Shuttle, Mountain View Bus, Capital Coach)
- 6 routes (Nairobi–Mombasa, Nairobi–Kisumu, Nairobi–Nakuru, Nairobi–Embu, return routes)
- Seats auto-generated for all buses
- 3 promo codes (JAMBO20, SAFARI10, EMBU50)
- Admin account (admin / admin123)

---

## Known Limitations

1. The M-Pesa payment is simulated — no real STK push is integrated. Users enter a reference code manually to simulate payment confirmation.
2. Email sending requires a Resend API key. The system works without one.
3. Images are loaded from Unsplash CDN — an internet connection is required to display them.
4. The system is built for a local XAMPP development environment. Moving to a live server requires updating `config/db.php` with the server's database credentials.

---

## Project Information

- **Project Title:** SwiftRide — Online Bus Reservation System
- **Institution:** University of Embu
- **Department:** Computer Science
- **Group:** TechCentric Group
- **Year:** 2026
- **Version:** 1.0
- **Copyright:** © 2026 SwiftRide — by TechCentric Group, University of Embu

---

## Tests

With Docker installed, this starts the whole site with a throwaway database and checks it:

```
docker build -t swiftride-test tests
docker run --rm --tmpfs /d -v "%cd%:/r:ro" swiftride-test
```

In PowerShell, write `${PWD}` instead of `%cd%`.
