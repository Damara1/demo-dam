-- Election Result Collection & Monitoring System
-- Default credentials: root / (empty password)
-- Import via phpMyAdmin or: mysql -u root < schema.sql

CREATE DATABASE IF NOT EXISTS election_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE election_system;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS result_candidates;
DROP TABLE IF EXISTS results;
DROP TABLE IF EXISTS agents;
DROP TABLE IF EXISTS polling_units;
DROP TABLE IF EXISTS wards;
DROP TABLE IF EXISTS lgas;
DROP TABLE IF EXISTS states;
DROP TABLE IF EXISTS candidates;
DROP TABLE IF EXISTS parties;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS elections;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE elections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    election_type VARCHAR(80) NOT NULL DEFAULT 'General',
    election_date DATE NOT NULL,
    status ENUM('upcoming','active','closed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE states (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE lgas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lga_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (lga_id) REFERENCES lgas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE polling_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ward_id INT NOT NULL,
    code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    registered_voters INT DEFAULT 0,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE parties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    acronym VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    color VARCHAR(20) DEFAULT '#1a5f2a'
) ENGINE=InnoDB;

CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    party_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE,
    FOREIGN KEY (party_id) REFERENCES parties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE agents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(30) NOT NULL,
    password VARCHAR(255) NOT NULL,
    polling_unit_id INT DEFAULT NULL,
    id_number VARCHAR(60) DEFAULT NULL,
    status ENUM('pending','approved','rejected','suspended') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (polling_unit_id) REFERENCES polling_units(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    polling_unit_id INT NOT NULL,
    agent_id INT NOT NULL,
    accredited_voters INT NOT NULL DEFAULT 0,
    total_votes_cast INT NOT NULL DEFAULT 0,
    rejected_votes INT NOT NULL DEFAULT 0,
    result_sheet VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10,7) DEFAULT NULL,
    longitude DECIMAL(10,7) DEFAULT NULL,
    location_verified TINYINT(1) DEFAULT 0,
    distance_meters DECIMAL(10,2) DEFAULT NULL,
    status ENUM('submitted','verified','flagged','rejected') DEFAULT 'submitted',
    submitted_at DATETIME NOT NULL,
    verified_at DATETIME DEFAULT NULL,
    verified_by INT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    UNIQUE KEY uniq_pu_election (election_id, polling_unit_id),
    FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE,
    FOREIGN KEY (polling_unit_id) REFERENCES polling_units(id) ON DELETE CASCADE,
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE result_candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    result_id INT NOT NULL,
    candidate_id INT NOT NULL,
    votes INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_result_candidate (result_id, candidate_id),
    FOREIGN KEY (result_id) REFERENCES results(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Default admin: admin@election.local / admin123
INSERT INTO admins (full_name, email, password) VALUES
('System Administrator', 'admin@election.local', '$2y$10$SkM9kk/lzBropLX.bX//I.i7.uGHn/EGG8.x.rCgKB0e3xJYGDwS2');

INSERT INTO elections (title, election_type, election_date, status) VALUES
('2026 General Election', 'Presidential', '2026-02-14', 'active');

INSERT INTO parties (acronym, name, color) VALUES
('PDP', 'People\'s Democratic Party', '#d32f2f'),
('APC', 'All Progressives Congress', '#1565c0'),
('LP', 'Labour Party', '#2e7d32'),
('NNPP', 'New Nigeria Peoples Party', '#f9a825');

INSERT INTO candidates (election_id, party_id, full_name) VALUES
(1, 1, 'Chukwuma Okeke'),
(1, 2, 'Amina Bello'),
(1, 3, 'Tunde Adeyemi'),
(1, 4, 'Fatima Yusuf');

INSERT INTO states (name) VALUES ('Lagos'), ('Abuja FCT'), ('Kano');

INSERT INTO lgas (state_id, name) VALUES
(1, 'Ikeja'), (1, 'Eti-Osa'), (1, 'Surulere'),
(2, 'Municipal Area Council'), (2, 'Bwari'),
(3, 'Nassarawa'), (3, 'Dala');

INSERT INTO wards (lga_id, name) VALUES
(1, 'Ikeja Ward A'), (1, 'Ikeja Ward B'),
(2, 'Victoria Island Ward'), (2, 'Lekki Ward'),
(3, 'Surulere Central'),
(4, 'Garki Ward'), (4, 'Wuse Ward'),
(5, 'Bwari Central'),
(6, 'Nassarawa Ward 1'),
(7, 'Dala Ward 1');

INSERT INTO polling_units (ward_id, code, name, address, latitude, longitude, registered_voters) VALUES
(1, 'LA/IK/01/001', 'Ikeja Primary School PU1', 'Obafemi Awolowo Way, Ikeja', 6.6018000, 3.3515000, 850),
(1, 'LA/IK/01/002', 'Ikeja Grammar School PU2', 'Allen Avenue, Ikeja', 6.6052000, 3.3489000, 720),
(2, 'LA/IK/02/001', 'Alausa Secretariat PU', 'Alausa, Ikeja', 6.6180000, 3.3590000, 640),
(3, 'LA/EO/01/001', 'VI Primary School PU', 'Ahmadu Bello Way, VI', 6.4281000, 3.4219000, 910),
(4, 'LA/EO/02/001', 'Lekki Phase 1 PU', 'Admiralty Way, Lekki', 6.4474000, 3.4721000, 780),
(5, 'LA/SU/01/001', 'Surulere Stadium PU', 'National Stadium Area', 6.4969000, 3.3614000, 890),
(6, 'FC/MU/01/001', 'Garki Area 1 PU', 'Area 1, Garki, Abuja', 9.0331000, 7.4839000, 950),
(7, 'FC/MU/02/001', 'Wuse Zone 2 PU', 'Zone 2, Wuse, Abuja', 9.0700000, 7.4800000, 820),
(8, 'FC/BW/01/001', 'Bwari Market PU', 'Bwari Main Market', 9.2800000, 7.3800000, 560),
(9, 'KN/NA/01/001', 'Nassarawa Primary PU', 'Nassarawa GRA, Kano', 12.0022000, 8.5919000, 1100),
(10, 'KN/DA/01/001', 'Dala Community Hall PU', 'Dala LGA, Kano', 12.0167000, 8.5167000, 980);

-- Demo approved agents: agent@election.local / agent123
INSERT INTO agents (full_name, email, phone, password, polling_unit_id, id_number, status) VALUES
('Ibrahim Musa', 'agent@election.local', '08012345678', '$2y$10$n98O1aYPBI0.M9JwQsg7vOqoBkzAOfQoDwHciqyOGV6HVfZ7pPUFS', 1, 'AG-2026-001', 'approved'),
('Blessing Okoro', 'blessing@election.local', '08098765432', '$2y$10$n98O1aYPBI0.M9JwQsg7vOqoBkzAOfQoDwHciqyOGV6HVfZ7pPUFS', 4, 'AG-2026-002', 'approved'),
('Yusuf Hassan', 'yusuf@election.local', '08123456789', '$2y$10$n98O1aYPBI0.M9JwQsg7vOqoBkzAOfQoDwHciqyOGV6HVfZ7pPUFS', NULL, 'AG-2026-003', 'pending');
