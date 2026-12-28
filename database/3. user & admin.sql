-- Local coursework accounts only. Password: 12345678
-- Select the PeakGear database before importing.
START TRANSACTION;
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `emergency_contact`, `role`) VALUES
('Amir Hakim', 'admin@peakgear.com', '$2y$12$tq2O0Lh03IXjl47B6owecu3UWtrQvNtreZQHjge4Spnp/9qKbJrs6', '+60120000001', '+60120000002', 'admin'),
('Nur Aisyah', 'user1@peakgear.com', '$2y$12$7356WPumLs0c9bI7.Ve0d.7ZTYgcweQceFPI15YT1IfkvDTSEGWC6', '+60120000003', '+60120000004', 'hiker'),
('Daniel Lim', 'user2@peakgear.com', '$2y$12$YrcAm4IGeMUs0CMUgFp91umZP5OahZkdVFlNV48kSZ8XfUXOz87ca', '+60120000005', '+60120000006', 'hiker');
COMMIT;
