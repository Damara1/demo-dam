# ElectMonitor — Individual Files

Every part of the system is saved as its own file.

## Root pages
| File | Purpose |
|------|---------|
| `index.php` | Public home page |
| `login.php` | Agent / admin login |
| `register.php` | Agent registration |
| `logout.php` | End session |
| `router.php` | PHP built-in server router |
| `setup.sh` | Database setup script |
| `.htaccess` | Apache rewrite rules |
| `README.md` | Project documentation |

## Config & shared includes
| File | Purpose |
|------|---------|
| `config/database.php` | MySQL connection settings |
| `includes/auth.php` | Login, CSRF, helpers |
| `includes/header.php` | Shared HTML header / nav |
| `includes/footer.php` | Shared HTML footer / scripts |

## Admin (individual pages)
| File | Purpose |
|------|---------|
| `admin/index.php` | Real-time dashboard |
| `admin/agents.php` | Agent approval / suspend |
| `admin/results.php` | Review & verify results |
| `admin/map.php` | Map monitoring |
| `admin/collation.php` | Final collation |
| `admin/polling_units.php` | Manage polling units |

## Agent (individual pages)
| File | Purpose |
|------|---------|
| `agent/index.php` | Agent workspace |
| `agent/upload_result.php` | Result upload + GPS |
| `agent/my_results.php` | Submission history |

## API (individual endpoints)
| File | Purpose |
|------|---------|
| `api/stats.php` | Live dashboard JSON |
| `api/map_data.php` | Map markers JSON |

## Assets (individual CSS / JS)
| File | Purpose |
|------|---------|
| `assets/css/style.css` | All styles |
| `assets/js/app.js` | Nav + GPS capture |
| `assets/js/dashboard.js` | Real-time dashboard refresh |
| `assets/js/map.js` | Leaflet map monitoring |
| `assets/uploads/` | Result sheet uploads folder |

## Database (individual SQL files)
| File | Purpose |
|------|---------|
| `database/schema.sql` | Full schema + seed (one-shot install) |
| `database/install.sql` | Install runner notes |
| `database/tables/states.sql` | `states` table |
| `database/tables/lgas.sql` | `lgas` table |
| `database/tables/wards.sql` | `wards` table |
| `database/tables/polling_units.sql` | `polling_units` table |
| `database/tables/users.sql` | `users` table |
| `database/tables/users_fk.sql` | Users → polling unit FK |
| `database/tables/elections.sql` | `elections` table |
| `database/tables/candidates.sql` | `candidates` table |
| `database/tables/results.sql` | `results` table |
| `database/tables/result_votes.sql` | `result_votes` table |
| `database/tables/location_logs.sql` | `location_logs` table |
| `database/tables/activity_logs.sql` | `activity_logs` table |
| `database/tables/seed_data.sql` | Demo seed data |

## Download
A zip of all individual files is in `dist/ElectMonitor-individual-files.zip`.
