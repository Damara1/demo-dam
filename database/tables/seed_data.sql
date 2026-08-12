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
