-- ElectMonitor — run individual table files in this order
-- From project root:
--   mysql -u root -p < database/schema.sql
--
-- Or from database/tables/ (individual files):
--   mysql -u root -p election_monitor < states.sql
--   mysql -u root -p election_monitor < lgas.sql
--   ... etc (see FILES.md)

CREATE DATABASE IF NOT EXISTS election_monitor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE election_monitor;

-- Order:
-- 1. states.sql
-- 2. lgas.sql
-- 3. wards.sql
-- 4. polling_units.sql
-- 5. users.sql
-- 6. users_fk.sql
-- 7. elections.sql
-- 8. candidates.sql
-- 9. results.sql
-- 10. result_votes.sql
-- 11. location_logs.sql
-- 12. activity_logs.sql
-- 13. seed_data.sql
