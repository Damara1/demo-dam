# Election Result Collection & Monitoring System (ERCMS)

Full-stack web application built with **HTML, PHP, CSS, MySQL, and JavaScript**.

## Features

1. **Admin Dashboard** — live coverage stats, candidate totals, submission feed  
2. **Agent Registration & Login** — agents register and await admin approval; role-based login  
3. **Result Upload** — candidate votes, result sheet photo/scan, accredited voters, votes cast, rejected votes, exact submission timestamp  
4. **Location Verification** — browser GPS compared to polling unit coordinates (within 500m)  
5. **Real-Time Dashboard** — auto-refreshing stats and feed (every 8 seconds)  
6. **Map Monitoring** — Leaflet map of all polling units colored by status  
7. **Final Collation** — national candidate tally, state breakdown, close/lock collation  

## Requirements

- PHP 8.0+ with `mysqli`, `gd`/`fileinfo`  
- MySQL 5.7+ / MariaDB 10+  
- Apache (XAMPP / WAMP / LAMP) or PHP built-in server  

## Default Database Settings

| Setting  | Value             |
|----------|-------------------|
| Host     | `127.0.0.1` / `localhost` |
| User     | `root`            |
| Password | *(empty)*         |
| Database | `election_system` |

Configured in `config/database.php`.

## Quick Install (XAMPP / WAMP)

1. Extract this folder into `htdocs` (XAMPP) or `www` (WAMP), e.g.  
   `C:\xampp\htdocs\election-system`
2. Start **Apache** and **MySQL** from the control panel.
3. Open in browser:  
   `http://localhost/election-system/install.php`
4. Click **Run Installation** (imports `database/schema.sql`).
5. Go to `http://localhost/election-system/` and log in.

### Manual import (optional)

Import `database/schema.sql` via phpMyAdmin, then open `index.php`.

## Demo Accounts

| Role  | Username | Password   |
|-------|----------|------------|
| Admin | `admin`  | `password` |
| Agent | `agent1` | `password` |

## Project Structure

```
election-system/
├── index.php              Home / entry
├── login.php              Admin & agent login
├── register.php           Agent registration
├── logout.php
├── install.php            One-click DB setup
├── config/database.php    DB connection
├── database/schema.sql    Schema + seed data
├── includes/              Shared PHP (auth, header, footer)
├── assets/css/style.css
├── assets/js/             app, dashboard, map, upload
├── assets/uploads/results/  Result sheet files
├── admin/                 Admin pages + JSON APIs
└── agent/                 Agent portal & upload
```

## Using PHP Built-in Server

```bash
cd election-system
php -S localhost:8080
```

Then open `http://localhost:8080/install.php`.

## Notes

- Result sheet uploads: JPG, PNG, WEBP, PDF (max 5MB).  
- One result per polling unit.  
- Closing final collation marks open results as collated and blocks new uploads.  
