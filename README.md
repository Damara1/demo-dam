# ElectMonitor — Election Result Collection & Monitoring System

A full-stack web application for collecting, verifying, and collating election results from polling units in real time.

## Stack

- **HTML / CSS / JavaScript** — front end & live UI
- **PHP 8** — application logic
- **MySQL / MariaDB** — data store
- **Leaflet** — map monitoring

## Features

1. **Admin dashboard** — coverage, live feed, running totals
2. **Agent registration & login** — approval workflow
3. **Result upload** — candidate votes, result-sheet photo, accredited voters, votes cast, rejected votes, exact submission timestamp
4. **Location verification** — GPS capture vs polling-unit geofence
5. **Real-time dashboard** — auto-refreshing stats
6. **Map monitoring** — polling units colored by submission status
7. **Final collation** — verified tallies by candidate and LGA, with finalize lock

## Quick start

### 1. Requirements

- PHP 8+ with extensions: `pdo_mysql`, `gd`/`fileinfo`, `mbstring`
- MySQL or MariaDB
- Web server (Apache/Nginx) or PHP built-in server

### 2. Database

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p -e "CREATE USER IF NOT EXISTS 'election'@'localhost' IDENTIFIED BY 'election_pass';
GRANT ALL PRIVILEGES ON election_monitor.* TO 'election'@'localhost'; FLUSH PRIVILEGES;"
```

Update credentials in `config/database.php` if needed.

### 3. Configure DB user (XAMPP)

Edit `config/database.php` if needed:

```php
define('DB_USER', 'root');
define('DB_PASS', '');
```

Asset/CSS paths auto-detect your folder (e.g. `http://localhost/ElectMonitor/`).  
If CSS still fails, set:

```php
define('BASE_URL_OVERRIDE', '/ElectMonitor'); // your folder name
```

### 4. Run

**XAMPP:** copy the project into `htdocs/ElectMonitor` and open  
`http://localhost/ElectMonitor/`

**PHP built-in server:**

```bash
mkdir -p assets/uploads
chmod 775 assets/uploads
php -S 0.0.0.0:8080 -t .
```

Open `http://localhost:8080`

### Demo accounts

| Role  | Email               | Password     |
|-------|---------------------|--------------|
| Admin | admin@election.gov  | password123  |
| Agent | amina@agent.gov     | password123  |
| Agent | chidi@agent.gov     | password123  |

`fatima@agent.gov` is pending approval (password `password123`).

## Project layout

```
admin/          Admin dashboard, agents, results, map, collation
agent/          Agent workspace & result upload
api/            JSON endpoints for live dashboard & map
assets/         CSS, JS, uploads
config/         Database config
database/       SQL schema + seed data
includes/       Auth helpers, layout
```

## Notes

- Location verification uses the browser Geolocation API and Haversine distance against each unit’s stored coordinates and radius.
- Each polling unit may submit **one** result per election.
- Candidate votes + rejected votes must equal total votes cast.
- Final collation promotes verified results to `collated` and locks the election.

## Individual files

See [FILES.md](FILES.md) for the complete list of every file.
A zip of all files is available at `dist/ElectMonitor-individual-files.zip`.
