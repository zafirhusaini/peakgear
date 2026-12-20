START TRANSACTION;
INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-TENT-001', '2-Person Camping Tent', 'Camping Tents', 'Lightweight waterproof tent suitable for two campers.', 'assets/images/pg-tent-001.webp', '25.0', '15', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-TENT-001');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-TENT-002', '4-Person Family Tent', 'Camping Tents', 'Spacious camping tent with ventilation and rain protection.', 'assets/images/pg-tent-002.webp', '45.0', '10', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-TENT-002');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-TENT-003', '6-Person Family Tent', 'Camping Tents', 'Large family tent suitable for group camping trips.', 'assets/images/pg-tent-003.webp', '65.0', '5', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-TENT-003');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-BAG-001', '30L Day Hiking Backpack', 'Hiking Backpacks', 'Compact hiking backpack with adjustable shoulder straps.', 'assets/images/pg-bag-001.webp', '12.0', '20', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-BAG-001');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-BAG-002', '50L Trekking Backpack', 'Hiking Backpacks', 'Multi-compartment backpack suitable for overnight trekking.', 'assets/images/pg-bag-002.webp', '20.0', '12', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-BAG-002');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-BAG-003', '70L Expedition Backpack', 'Hiking Backpacks', 'High-capacity backpack for extended outdoor expeditions.', 'assets/images/pg-bag-003.webp', '30.0', '8', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-BAG-003');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-SLEEP-001', 'Lightweight Sleeping Bag', 'Sleeping Equipment', 'Comfortable and portable sleeping bag for outdoor camping.', 'assets/images/pg-sleep-001.webp', '10.0', '20', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-SLEEP-001');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-SLEEP-002', 'Inflatable Sleeping Mat', 'Sleeping Equipment', 'Compact inflatable mat providing cushioning and insulation.', 'assets/images/pg-sleep-002.webp', '12.0', '15', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-SLEEP-002');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-SLEEP-003', 'Camping Air Mattress', 'Sleeping Equipment', 'Inflatable air mattress for comfortable overnight camping.', 'assets/images/pg-sleep-003.webp', '18.0', '10', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-SLEEP-003');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-POLE-001', 'Adjustable Aluminium Trekking Poles', 'Trekking Poles', 'Adjustable aluminium poles for stability during hiking.', 'assets/images/pg-pole-001.webp', '8.0', '20', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-POLE-001');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-POLE-002', 'Carbon Fibre Trekking Poles', 'Trekking Poles', 'Lightweight trekking poles designed for longer hikes.', 'assets/images/pg-pole-002.webp', '15.0', '10', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-POLE-002');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-POLE-003', 'Foldable Trekking Poles', 'Trekking Poles', 'Compact folding trekking poles for convenient transportation.', 'assets/images/pg-pole-003.webp', '12.0', '12', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-POLE-003');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-COOK-001', 'Portable Camping Stove', 'Cooking Equipment', 'Compact camping stove for outdoor meal preparation. Fuel excluded.', 'assets/images/pg-cook-001.webp', '15.0', '10', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-COOK-001');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-COOK-002', 'Camping Cookware Set', 'Cooking Equipment', 'Portable cookware set containing pots, pans and utensils.', 'assets/images/pg-cook-002.webp', '12.0', '15', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-COOK-002');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-COOK-003', 'Portable Camping Grill', 'Cooking Equipment', 'Portable outdoor grill suitable for group camping meals.', 'assets/images/pg-cook-003.webp', '25.0', '6', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-COOK-003');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-LIGHT-001', 'Rechargeable LED Headlamp', 'Lighting Equipment', 'Hands-free rechargeable headlamp for hiking and camping.', 'assets/images/pg-light-001.webp', '8.0', '25', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-LIGHT-001');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-LIGHT-002', 'Rechargeable Camping Lantern', 'Lighting Equipment', 'Portable LED lantern with adjustable brightness settings.', 'assets/images/pg-light-002.webp', '10.0', '15', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-LIGHT-002');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-LIGHT-003', 'Outdoor LED Flashlight', 'Lighting Equipment', 'Compact flashlight suitable for outdoor nighttime activities.', 'assets/images/pg-light-003.webp', '6.0', '20', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-LIGHT-003');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-ACC-001', 'Foldable Camping Chair', 'Outdoor Accessories', 'Portable folding chair for relaxing at campsites.', 'assets/images/pg-acc-001.webp', '10.0', '20', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-ACC-001');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-ACC-002', 'Portable Camping Table', 'Outdoor Accessories', 'Lightweight folding table suitable for outdoor dining.', 'assets/images/pg-acc-002.webp', '15.0', '10', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-ACC-002');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-ACC-003', 'Waterproof Dry Bag 20L', 'Outdoor Accessories', 'Waterproof storage bag for protecting personal belongings.', 'assets/images/pg-acc-003.webp', '5.0', '20', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-ACC-003');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-SAFE-001', 'Outdoor First Aid Kit', 'Safety Equipment', 'Portable first aid kit containing basic emergency supplies.', 'assets/images/pg-safe-001.webp', '10.0', '15', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-SAFE-001');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-SAFE-002', 'Emergency Survival Kit', 'Safety Equipment', 'Compact emergency kit containing essential survival accessories.', 'assets/images/pg-safe-002.webp', '12.0', '10', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-SAFE-002');

INSERT INTO equipment_items (item_code, name, category, description, image, daily_rate, total_stock, company_hold_stock, damaged_stock, is_active)
SELECT 'PG-SAFE-003', 'Compass and Navigation Kit', 'Safety Equipment', 'Outdoor navigation kit for basic route finding.', 'assets/images/pg-safe-003.webp', '8.0', '12', '0', '0', '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM equipment_items WHERE item_code = 'PG-SAFE-003');
COMMIT;
