-- Demo data (all fake). Run AFTER schema.sql, on the same database.

INSERT INTO users (username, password_hash, role) VALUES
('admin', '$2y$10$hMSb62eqEEwdVaUQeQojD.SG1ag/6SvlEFzL6pl47BWG/e434Kj.u', 'admin'),
('user', '$2y$10$A7xll0jqfXUwHgBv5ZUxcuMyD3Y3HOkTTMxB9kN5n9IZSGec2GeDy', 'user');

INSERT INTO departments (name) VALUES
('Human Resources'),
('IT'),
('Finance'),
('Logistics'),
('Safety (HSE)');

INSERT INTO people (id, full_name, job) VALUES
('101', 'Amira Haddad', 'HR Officer'),
('102', 'Yacine Benali', 'Network Technician'),
('103', 'Lina Mansouri', 'Accountant'),
('104', 'Omar Djelloul', 'Fleet Manager'),
('105', 'Sara Belkacem', 'Safety Engineer'),
('106', 'Nadir Cherif', 'IT Support'),
('107', 'Meriem Ziani', 'Dispatcher'),
('108', 'Walid Ferhat', 'Finance Analyst');

INSERT INTO materials (type, serial_number, department_id, status) VALUES
('Laptop', 'LT-0001', (SELECT id FROM departments WHERE name='IT'), 'ok'),
('Laptop', 'LT-0002', (SELECT id FROM departments WHERE name='IT'), 'ok'),
('Laptop', 'LT-0003', (SELECT id FROM departments WHERE name='IT'), 'ok'),
('Laptop', 'LT-0004', (SELECT id FROM departments WHERE name='IT'), 'ok'),
('Laptop', 'LT-0005', (SELECT id FROM departments WHERE name='IT'), 'ok'),
('Laptop', 'LT-0006', (SELECT id FROM departments WHERE name='IT'), 'ok'),
('Desktop PC', 'PC-0001', (SELECT id FROM departments WHERE name='Finance'), 'ok'),
('Desktop PC', 'PC-0002', (SELECT id FROM departments WHERE name='Finance'), 'ok'),
('Desktop PC', 'PC-0003', (SELECT id FROM departments WHERE name='Finance'), 'ok'),
('Desktop PC', 'PC-0004', (SELECT id FROM departments WHERE name='Finance'), 'ok'),
('Monitor', 'MN-0001', (SELECT id FROM departments WHERE name='IT'), 'ok'),
('Monitor', 'MN-0002', (SELECT id FROM departments WHERE name='IT'), 'ok'),
('Monitor', 'MN-0003', (SELECT id FROM departments WHERE name='IT'), 'broken'),
('Monitor', 'MN-0004', (SELECT id FROM departments WHERE name='IT'), 'ok'),
('Monitor', 'MN-0005', (SELECT id FROM departments WHERE name='IT'), 'ok'),
('Printer', 'PR-0001', (SELECT id FROM departments WHERE name='Human Resources'), 'ok'),
('Printer', 'PR-0002', (SELECT id FROM departments WHERE name='Human Resources'), 'ok'),
('Phone', 'PH-0001', (SELECT id FROM departments WHERE name='Logistics'), 'ok'),
('Phone', 'PH-0002', (SELECT id FROM departments WHERE name='Logistics'), 'broken'),
('Phone', 'PH-0003', (SELECT id FROM departments WHERE name='Logistics'), 'ok'),
('Barcode scanner', 'SC-0001', (SELECT id FROM departments WHERE name='Logistics'), 'ok'),
('Barcode scanner', 'SC-0002', NULL, 'ok');

INSERT INTO assignments (material_serial, person_id, given_at, returned_at) VALUES
('LT-0001', '102', '2026-08-10', NULL),
('LT-0002', '106', '2026-08-19', NULL),
('LT-0003', '103', '2026-08-28', NULL),
('LT-0004', '101', '2026-09-06', NULL),
('PC-0001', '104', '2026-09-15', NULL),
('PC-0002', '108', '2026-09-24', NULL),
('MN-0001', '102', '2026-10-03', NULL),
('MN-0002', '106', '2026-10-12', NULL),
('PH-0001', '104', '2026-10-21', NULL),
('PH-0003', '107', '2026-10-30', NULL),
('SC-0001', '107', '2026-11-08', NULL),
('PR-0001', '101', '2026-11-17', NULL),
('LT-0005', '105', '2026-05-22', '2026-10-09');

INSERT INTO item_checks (serial_number, kind, problem, note, username, created_at, solved_at) VALUES
('LT-0001','checked',NULL,NULL,'admin','2026-12-05 09:12:00',NULL),
('PC-0001','checked',NULL,NULL,'user','2026-12-03 14:40:00',NULL),
('MN-0003','problem','broken','Screen flickers, needs replacement','user','2026-12-06 11:05:00',NULL),
('PH-0002','problem','broken','Does not charge','admin','2026-11-30 16:30:00',NULL),
('PR-0002','problem','part','Out of toner','user','2026-11-26 10:00:00','2026-11-28 08:15:00');
