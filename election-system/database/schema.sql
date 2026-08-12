-- Election Result Collection and Monitoring System
-- Default MySQL settings: host=localhost, user=root, password=(empty)

CREATE DATABASE IF NOT EXISTS election_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE election_system;

-- Administrators
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    username VARCHAR(80) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- States / Regions
CREATE TABLE IF NOT EXISTS states (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    code VARCHAR(10) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Local Government Areas
CREATE TABLE IF NOT EXISTS lgas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_lga (state_id, name)
) ENGINE=InnoDB;

-- Wards
CREATE TABLE IF NOT EXISTS wards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lga_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    FOREIGN KEY (lga_id) REFERENCES lgas(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_ward (lga_id, name)
) ENGINE=InnoDB;

-- Polling Units
CREATE TABLE IF NOT EXISTS polling_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ward_id INT NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10, 7) DEFAULT NULL,
    longitude DECIMAL(10, 7) DEFAULT NULL,
    registered_voters INT DEFAULT 0,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Political Parties
CREATE TABLE IF NOT EXISTS parties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    acronym VARCHAR(20) NOT NULL UNIQUE,
    color VARCHAR(20) DEFAULT '#2563eb'
) ENGINE=InnoDB;

-- Candidates
CREATE TABLE IF NOT EXISTS candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    party_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    position VARCHAR(100) DEFAULT 'Presidential',
    photo VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (party_id) REFERENCES parties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Field Agents
CREATE TABLE IF NOT EXISTS agents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    polling_unit_id INT DEFAULT NULL,
    status ENUM('pending','approved','rejected','suspended') DEFAULT 'pending',
    id_document VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approved_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (polling_unit_id) REFERENCES polling_units(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Result Submissions
CREATE TABLE IF NOT EXISTS results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    polling_unit_id INT NOT NULL,
    agent_id INT NOT NULL,
    accredited_voters INT NOT NULL DEFAULT 0,
    total_votes_cast INT NOT NULL DEFAULT 0,
    rejected_votes INT NOT NULL DEFAULT 0,
    result_sheet VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10, 7) DEFAULT NULL,
    longitude DECIMAL(10, 7) DEFAULT NULL,
    location_verified TINYINT(1) DEFAULT 0,
    location_distance_m DECIMAL(10, 2) DEFAULT NULL,
    status ENUM('submitted','verified','flagged','collated') DEFAULT 'submitted',
    notes TEXT DEFAULT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    verified_at TIMESTAMP NULL DEFAULT NULL,
    verified_by INT DEFAULT NULL,
    FOREIGN KEY (polling_unit_id) REFERENCES polling_units(id) ON DELETE CASCADE,
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES admins(id) ON DELETE SET NULL,
    UNIQUE KEY uniq_pu_result (polling_unit_id)
) ENGINE=InnoDB;

-- Votes per Candidate per Result
CREATE TABLE IF NOT EXISTS result_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    result_id INT NOT NULL,
    candidate_id INT NOT NULL,
    votes INT NOT NULL DEFAULT 0,
    FOREIGN KEY (result_id) REFERENCES results(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_result_candidate (result_id, candidate_id)
) ENGINE=InnoDB;

-- Activity Log
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('admin','agent') NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(120) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Final Collation Snapshot
CREATE TABLE IF NOT EXISTS collation_summary (
    id INT AUTO_INCREMENT PRIMARY KEY,
    total_polling_units INT NOT NULL DEFAULT 0,
    reported_units INT NOT NULL DEFAULT 0,
    total_accredited INT NOT NULL DEFAULT 0,
    total_votes_cast INT NOT NULL DEFAULT 0,
    total_rejected INT NOT NULL DEFAULT 0,
    status ENUM('open','closed') DEFAULT 'open',
    closed_at TIMESTAMP NULL DEFAULT NULL,
    closed_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (closed_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ===================== SEED DATA =====================

INSERT INTO admins (full_name, email, username, password) VALUES
('System Administrator', 'admin@election.local', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- Default password: password

INSERT INTO states (name, code) VALUES
('Lagos', 'LA'),
('Abuja FCT', 'FC'),
('Kano', 'KN'),
('Rivers', 'RI'),
('Oyo', 'OY');

INSERT INTO lgas (state_id, name) VALUES
(1, 'Ikeja'),
(1, 'Eti-Osa'),
(1, 'Surulere'),
(2, 'Municipal Area Council'),
(2, 'Bwari'),
(3, 'Nassarawa'),
(3, 'Fagge'),
(4, 'Port Harcourt'),
(4, 'Obio-Akpor'),
(5, 'Ibadan North');

INSERT INTO wards (lga_id, name) VALUES
(1, 'Ikeja Ward 1'),
(1, 'Ikeja Ward 2'),
(2, 'Victoria Island Ward'),
(3, 'Surulere Central'),
(4, 'Garki Ward'),
(4, 'Wuse Ward'),
(5, 'Bwari Central'),
(6, 'Nassarawa Ward A'),
(8, 'PH Ward 1'),
(10, 'Bodija Ward');

INSERT INTO polling_units (ward_id, code, name, address, latitude, longitude, registered_voters) VALUES
(1, 'LA/IKE/001', 'Ikeja Primary School PU', 'Obafemi Awolowo Way, Ikeja', 6.6018000, 3.3515000, 850),
(1, 'LA/IKE/002', 'Ikeja Community Hall PU', 'Allen Avenue, Ikeja', 6.6052000, 3.3491000, 720),
(2, 'LA/IKE/003', 'GRA Primary School PU', 'GRA Ikeja', 6.5801000, 3.3624000, 640),
(3, 'LA/ETI/001', 'VI Grammar School PU', 'Ahmadu Bello Way, VI', 6.4281000, 3.4219000, 980),
(4, 'LA/SUR/001', 'Surulere Stadium PU', 'National Stadium Road', 6.4962000, 3.3614000, 1100),
(5, 'FC/GAR/001', 'Garki Model School PU', 'Area 10, Garki', 9.0331000, 7.4869000, 900),
(6, 'FC/WUS/001', 'Wuse Zone 4 PU', 'Wuse Zone 4', 9.0643000, 7.4691000, 780),
(7, 'FC/BWA/001', 'Bwari Secondary School PU', 'Bwari Town', 9.2876000, 7.3853000, 560),
(8, 'KN/NAS/001', 'Nassarawa Primary PU', 'Nassarawa GRA', 11.9964000, 8.5362000, 1200),
(9, 'RI/PH/001', 'PH Township School PU', 'Azikiwe Road, PH', 4.8156000, 7.0498000, 950),
(10, 'OY/BOD/001', 'Bodija Community PU', 'Bodija Estate', 7.4301000, 3.9132000, 670);

INSERT INTO parties (name, acronym, color) VALUES
('People''s Democratic Party', 'PDP', '#d32f2f'),
('All Progressives Congress', 'APC', '#1565c0'),
('Labour Party', 'LP', '#2e7d32'),
('New Nigeria Peoples Party', 'NNPP', '#f9a825'),
('African Democratic Congress', 'ADC', '#6a1b9a');

INSERT INTO candidates (party_id, full_name, position) VALUES
(1, 'Chinedu Okonkwo', 'Presidential'),
(2, 'Amina Bello', 'Presidential'),
(3, 'Tunde Adeyemi', 'Presidential'),
(4, 'Fatima Yusuf', 'Presidential'),
(5, 'Emeka Nwosu', 'Presidential');

-- Sample approved agent (password: password)
INSERT INTO agents (full_name, email, phone, username, password, polling_unit_id, status, approved_at) VALUES
('John Agent', 'agent@election.local', '08012345678', 'agent1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'approved', NOW()),
('Mary Field', 'mary@election.local', '08087654321', 'agent2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 6, 'approved', NOW());

INSERT INTO collation_summary (total_polling_units, reported_units, total_accredited, total_votes_cast, total_rejected, status)
SELECT COUNT(*), 0, 0, 0, 0, 'open' FROM polling_units;
