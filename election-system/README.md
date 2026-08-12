# Election Result Collection & Monitoring System (ERCMS)

Full-stack web application built with **HTML, CSS, JavaScript, PHP & MySQL**.

## Features

1. **Admin Dashboard** — live stats, candidate totals, latest submissions  
2. **Agent Registration & Login** — agents register; admin approves & assigns polling units  
3. **Result Upload** (at polling unit)  
   - Enter candidate results  
   - Upload photo/scan of official result sheet  
   - Enter accredited voters, total votes cast, rejected/invalid votes  
   - Submit with exact server submission timestamp  
4. **Location Verification** — GPS checked against registered polling-unit coordinates  
5. **Real-Time Dashboard** — auto-refresh every 20 seconds  
6. **Map Monitoring** — Leaflet/OpenStreetMap markers by status  
7. **Final Collation** — national & LGA aggregates from verified results  

## Quick Start (XAMPP / WAMP / Laragon)

1. Start **Apache** and **MySQL**.
2. Copy the `election-system` folder into your web root:
   - XAMPP: `C:\xampp\htdocs\election-system`
   - WAMP: `C:\wamp64\www\election-system`
   - Laragon: `C:\laragon\www\election-system`
3. Open in browser: `http://localhost/election-system/install.php`
4. Keep default DB settings (`localhost`, `root`, empty password, DB `election_system`) and click **Install**.
5. Open `http://localhost/election-system/`

### Manual DB import (optional)

```bash
mysql -u root < database/schema.sql
```

Then open the site (skip installer if `config/database.php` already matches your settings).

## Demo Accounts

| Role  | Email                   | Password  |
|-------|-------------------------|-----------|
| Admin | admin@election.local    | admin123  |
| Agent | agent@election.local    | agent123  |

## Folder Structure

```
election-system/
├── admin/          Admin login, dashboard, agents, results, map, collation
├── agent/          Agent register/login, upload result, location check
├── api/            JSON APIs for live dashboard, map, GPS verify
├── assets/css|js|uploads
├── config/         database.php
├── database/       schema.sql
├── includes/       shared PHP helpers & layout
├── index.php       Landing page
└── install.php     One-click installer
```

## Requirements

- PHP 8.0+ with PDO MySQL, fileinfo, gd (optional)
- MySQL 5.7+ / MariaDB 10.3+
- Modern browser with geolocation (for GPS features)

## Notes

- Upload folder: `assets/uploads/` (must be writable)
- Location tolerance: 500 meters (change `LOCATION_TOLERANCE_METERS` in `config/database.php`)
- Candidate votes + rejected votes must equal total votes cast
- One result per polling unit per election
