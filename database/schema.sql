-- Election Result Collection and Monitoring System
CREATE DATABASE IF NOT EXISTS election_monitor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE election_monitor;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'agent') NOT NULL DEFAULT 'agent',
    status ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'pending',
    polling_unit_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE states (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    code VARCHAR(10) DEFAULT NULL
);

CREATE TABLE lgas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE CASCADE
);

CREATE TABLE wards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lga_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (lga_id) REFERENCES lgas(id) ON DELETE CASCADE
);

CREATE TABLE polling_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    ward_id INT NOT NULL,
    registered_voters INT NOT NULL DEFAULT 0,
    latitude DECIMAL(10, 7) DEFAULT NULL,
    longitude DECIMAL(10, 7) DEFAULT NULL,
    radius_meters INT NOT NULL DEFAULT 200,
    status ENUM('open', 'closed', 'submitted') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE
);

ALTER TABLE users
    ADD CONSTRAINT fk_users_polling_unit
    FOREIGN KEY (polling_unit_id) REFERENCES polling_units(id) ON DELETE SET NULL;

CREATE TABLE elections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    election_date DATE NOT NULL,
    status ENUM('upcoming', 'ongoing', 'closed', 'collated') NOT NULL DEFAULT 'upcoming',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    party_name VARCHAR(100) NOT NULL,
    party_abbrev VARCHAR(20) NOT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    color_hex VARCHAR(7) DEFAULT '#1a5f4a',
    FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE
);

CREATE TABLE results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    polling_unit_id INT NOT NULL,
    agent_id INT NOT NULL,
    accredited_voters INT NOT NULL DEFAULT 0,
    total_votes_cast INT NOT NULL DEFAULT 0,
    rejected_votes INT NOT NULL DEFAULT 0,
    result_sheet_path VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10, 7) DEFAULT NULL,
    longitude DECIMAL(10, 7) DEFAULT NULL,
    location_verified TINYINT(1) NOT NULL DEFAULT 0,
    location_distance_m DECIMAL(10, 2) DEFAULT NULL,
    status ENUM('pending', 'verified', 'rejected', 'collated') NOT NULL DEFAULT 'pending',
    admin_notes TEXT,
    submitted_at DATETIME NOT NULL,
    verified_at DATETIME DEFAULT NULL,
    verified_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_election_pu (election_id, polling_unit_id),
    FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE,
    FOREIGN KEY (polling_unit_id) REFERENCES polling_units(id) ON DELETE CASCADE,
    FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE result_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    result_id INT NOT NULL,
    candidate_id INT NOT NULL,
    votes INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_result_candidate (result_id, candidate_id),
    FOREIGN KEY (result_id) REFERENCES results(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE
);

CREATE TABLE location_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    result_id INT DEFAULT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    accuracy_m DECIMAL(10, 2) DEFAULT NULL,
    action VARCHAR(50) NOT NULL DEFAULT 'checkin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (result_id) REFERENCES results(id) ON DELETE SET NULL
);

CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Seed data
INSERT INTO states (name, code) VALUES
('Lagos', 'LA'),
('FCT', 'FC'),
('Kano', 'KN');

INSERT INTO lgas (state_id, name) VALUES
(1, 'Ikeja'),
(1, 'Eti-Osa'),
(2, 'Municipal Area Council'),
(3, 'Nassarawa');

INSERT INTO wards (lga_id, name) VALUES
(1, 'Ikeja GRA'),
(1, 'Alausa'),
(2, 'Victoria Island'),
(3, 'Garki'),
(4, 'Hotoro');

INSERT INTO polling_units (code, name, ward_id, registered_voters, latitude, longitude, radius_meters) VALUES
('PU-LA-001', 'Ikeja City Hall', 1, 850, 6.6018, 3.3515, 250),
('PU-LA-002', 'Alausa Secretariat', 2, 920, 6.6180, 3.3605, 250),
('PU-LA-003', 'VI Primary School', 3, 780, 6.4281, 3.4219, 250),
('PU-FC-001', 'Garki Area 2 School', 4, 1100, 9.0350, 7.4890, 300),
('PU-KN-001', 'Hotoro Primary School', 5, 980, 11.9780, 8.5620, 250);

-- Password for all demo accounts: password123
INSERT INTO users (full_name, email, phone, password_hash, role, status, polling_unit_id) VALUES
('System Administrator', 'admin@election.gov', '08000000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', NULL),
('Amina Yusuf', 'amina@agent.gov', '08011112222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent', 'active', 1),
('Chidi Okonkwo', 'chidi@agent.gov', '08022223333', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent', 'active', 2),
('Fatima Bello', 'fatima@agent.gov', '08033334444', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent', 'pending', 3);

INSERT INTO elections (title, election_date, status, description) VALUES
('2026 General Election - Presidential', '2026-02-25', 'ongoing', 'National presidential election result collection and monitoring.');

INSERT INTO candidates (election_id, full_name, party_name, party_abbrev, color_hex) VALUES
(1, 'Adaobi Nwosu', 'Progressive Alliance Party', 'PAP', '#1a5f4a'),
(1, 'Ibrahim Musa', 'National Unity Congress', 'NUC', '#c45c26'),
(1, 'Grace Okoro', 'People First Movement', 'PFM', '#2c5f8a'),
(1, 'Tunde Adebayo', 'Democratic Renewal Party', 'DRP', '#8b4513');
