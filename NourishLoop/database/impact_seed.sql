INSERT IGNORE INTO `organizations` (`id`, `name`, `charity_number`, `contact_name`, `email`, `phone`, `address`, `postcode`, `description`, `verification_status`, `created_at`) WITH RECURSIVE `seq` AS (
    SELECT 1 AS `n` UNION ALL SELECT `n` + 1 FROM `seq` WHERE `n` < 25
) SELECT
    100 + `n`,
    CONCAT(ELT(`n`, 'Ancoats', 'Rusholme', 'Moss Side', 'Hulme', 'Chorlton', 'Didsbury', 'Withington', 'Fallowfield', 'Longsight', 'Ardwick', 'Openshaw', 'Beswick', 'Clayton', 'Levenshulme', 'Gorton', 'Harpurhey', 'Blackley', 'Crumpsall', 'Prestwich', 'Cheetham Hill', 'Salford', 'Stretford', 'Eccles', 'Altrincham', 'Stockport'), ' ', ELT(`n`, 'Food Collective', 'Community Table', 'Neighbourhood Pantry', 'Food Hub', 'Community Kitchen', 'Food Forest', 'Pantry Project', 'Meal Club', 'Food Share', 'Community Larder', 'Nourish Project')),
    NULL,
    ELT(`n`, 'Ava Thompson', 'Liam Patel', 'Sophie Hughes', 'Noah Williams', 'Isla Campbell', 'Ethan Clarke', 'Mia Richardson', 'Lucas Evans', 'Amelia Scott', 'Oliver Ward', 'Freya Cooper', 'Jack Morris', 'Ruby Foster', 'Henry Bailey', 'Ella Morgan', 'Leo Walker', 'Poppy Reed', 'Oscar Holmes', 'Grace Turner', 'Archie Bennett', 'Lily Brooks', 'Finn Carter', 'Evie Mitchell', 'Theo Russell'),
    CONCAT('partner', `n`, '@nourishloop.example'),
    CONCAT('0161 496 ', LPAD(1000 + `n`, 4, '0')),
    CONCAT(10 + `n`, ' Community Lane, Manchester'),
    ELT(1 + MOD(`n` - 1, 6), 'M1 1AE', 'M4 1LE', 'M14 5AB', 'M15 6PR', 'M20 2RX', 'M21 9QY'),
    'A verified local partner helping neighbours access nutritious surplus food.',
    'verified',
    DATE_SUB(NOW(), INTERVAL 420 DAY)
FROM `seq`;

INSERT IGNORE INTO `users` (`id`, `organization_id`, `name`, `email`, `password`, `role`, `phone`, `address`, `postcode`, `reward_points`, `status`, `created_at`) WITH RECURSIVE `seq` AS (
    SELECT 1 AS `n` UNION ALL SELECT `n` + 1 FROM `seq` WHERE `n` < 22
) SELECT
    100 + `n`,
    NULL,
    CONCAT(ELT(`n`, 'Zack', 'Hannah', 'Neil', 'Grace', 'Priya', 'Marcus', 'Leah', 'Amelia', 'Oliver', 'Freya', 'Jack', 'Ruby', 'Henry', 'Ella', 'Leo', 'Poppy', 'Oscar', 'Archie', 'Lily', 'Finn', 'Evie'), ' ', ELT(1 + MOD(`n` - 1, 11), 'Turner', 'Cole', 'Morgan', 'Bennett', 'Shah', 'Reed', 'Brooks', 'Foster', 'Cooper', 'Ward', 'Scott')),
    CONCAT('impact-donor-', `n`, '@nourishloop.example'),
    '$2y$10$zSnt0yOYZ4X9wTzAw1uUFOiR9CBywoQuaVQE1bIKY9EbbnAcf.ta.',
    'donor',
    CONCAT('07700 91', LPAD(1000 + `n`, 4, '0')),
    CONCAT(20 + `n`, ' Market Street, Manchester'),
    ELT(1 + MOD(`n` - 1, 6), 'M1 2JB', 'M4 5BS', 'M14 5AB', 'M15 6PR', 'M20 2RX', 'M21 9QY'),
    25,
    'active',
    DATE_SUB(NOW(), INTERVAL 400 DAY)
FROM `seq`;

INSERT IGNORE INTO `users` (`id`, `organization_id`, `name`, `email`, `password`, `role`, `phone`, `address`, `postcode`, `reward_points`, `status`, `created_at`) WITH RECURSIVE `seq` AS (
    SELECT 1 AS `n` UNION ALL SELECT `n` + 1 FROM `seq` WHERE `n` < 98
) SELECT
    122 + `n`,
    NULL,
    CONCAT(ELT(1 + MOD(`n` - 1, 14), 'Ava', 'Liam', 'Sophie', 'Noah', 'Isla', 'Ethan', 'Mia', 'Lucas', 'Amelia', 'Oliver', 'Freya', 'Jack', 'Ruby', 'Henry', 'Ella'), ' ', ELT(1 + MOD(`n` - 1, 7), 'Thompson', 'Patel', 'Hughes', 'Williams', 'Campbell', 'Clarke', 'Richardson')),
    CONCAT('impact-recipient-', `n`, '@nourishloop.example'),
    '$2y$10$zSnt0yOYZ4X9wTzAw1uUFOiR9CBywoQuaVQE1bIKY9EbbnAcf.ta.',
    'recipient',
    CONCAT('07700 92', LPAD(1000 + `n`, 4, '0')),
    CONCAT(30 + `n`, ' neighbourhood Road, Manchester'),
    ELT(1 + MOD(`n` - 1, 6), 'M1 3LW', 'M4 5BS', 'M14 5AB', 'M15 6PR', 'M20 2RX', 'M21 9QY'),
    0,
    'active',
    DATE_SUB(NOW(), INTERVAL 380 DAY)
FROM `seq`;

INSERT IGNORE INTO `donations` (`id`, `donor_id`, `title`, `description`, `category`, `quantity`, `unit`, `servings`, `weight_kg`, `allergens`, `storage_type`, `storage_instructions`, `use_by`, `pickup_start`, `pickup_end`, `address`, `postcode`, `status`, `created_at`) WITH RECURSIVE `seq` AS (
    SELECT 1 AS `n` UNION ALL SELECT `n` + 1 FROM `seq` WHERE `n` < 30
) SELECT
    100 + `n`,
    IF(MOD(`n`, 24) = 0, 2, IF(MOD(`n`, 24) = 1, 3, 99 + MOD(`n`, 24))),
    CONCAT(ELT(1 + MOD(`n` - 1, 6), 'Fresh vegetable', 'Artisan bread', 'Community meal', 'Fruit and dairy', 'Pantry staples', 'Mixed grocery'), ' rescue #', `n`),
    'A completed community food donation retained for transparent impact reporting.',
    ELT(1 + MOD(`n` - 1, 6), 'produce', 'bakery', 'meals', 'dairy', 'packaged', 'other'),
    20,
    'boxes',
    220 + (`n` - 1) * 12,
    140 + (`n` - 1) * 8,
    'Check individual labels for allergens.',
    ELT(1 + MOD(`n` - 1, 3), 'ambient', 'chilled', 'frozen'),
    'Handled and distributed according to the collection plan.',
    DATE_ADD(DATE_SUB(NOW(), INTERVAL `n` * 6 DAY), INTERVAL 1 DAY),
    DATE_SUB(DATE_SUB(NOW(), INTERVAL `n` * 6 DAY), INTERVAL 2 HOUR),
    DATE_ADD(DATE_SUB(NOW(), INTERVAL `n` * 6 DAY), INTERVAL 1 HOUR),
    CONCAT(20 + `n`, ' Market Street, Manchester'),
    ELT(1 + MOD(`n` - 1, 6), 'M1 2JB', 'M4 5BS', 'M14 5AB', 'M15 6PR', 'M20 2RX', 'M21 9QY'),
    'collected',
    DATE_SUB(DATE_SUB(NOW(), INTERVAL `n` * 6 DAY), INTERVAL 1 DAY)
FROM `seq`;

INSERT IGNORE INTO `donation_requests` (`id`, `donation_id`, `recipient_id`, `quantity`, `message`, `status`, `requested_at`, `decided_at`) WITH RECURSIVE `seq` AS (
    SELECT 1 AS `n` UNION ALL SELECT `n` + 1 FROM `seq` WHERE `n` < 30
) SELECT
    100 + `n`,
    100 + `n`,
    IF(MOD(`n`, 100) = 0, 4, IF(MOD(`n`, 100) = 1, 5, 121 + MOD(`n`, 100))),
    1,
    'Collected and shared through a local community partner.',
    'collected',
    DATE_SUB(DATE_SUB(NOW(), INTERVAL `n` * 6 DAY), INTERVAL 3 HOUR),
    DATE_SUB(NOW(), INTERVAL `n` * 6 DAY)
FROM `seq`;

INSERT IGNORE INTO `collections` (`request_id`, `donation_id`, `recipient_id`, `collector_id`, `charity_id`, `servings_shared`, `weight_kg`, `notes`, `collected_at`) WITH RECURSIVE `seq` AS (
    SELECT 1 AS `n` UNION ALL SELECT `n` + 1 FROM `seq` WHERE `n` < 30
) SELECT
    100 + `n`,
    100 + `n`,
    IF(MOD(`n`, 100) = 0, 4, IF(MOD(`n`, 100) = 1, 5, 121 + MOD(`n`, 100))),
    IF(MOD(`n`, 24) = 0, 2, IF(MOD(`n`, 24) = 1, 3, 99 + MOD(`n`, 24))),
    IF(MOD(`n`, 28) = 0, 1, IF(MOD(`n`, 28) = 1, 2, IF(MOD(`n`, 28) = 2, 3, 98 + MOD(`n`, 28)))),
    220 + (`n` - 1) * 12,
    140 + (`n` - 1) * 8,
    'Shared with local families and community meal programmes.',
    DATE_SUB(NOW(), INTERVAL `n` * 6 DAY)
FROM `seq`;

INSERT INTO `activity_logs` (`user_id`, `action`, `details`)
SELECT NULL, 'DEMO_IMPACT_CREATED', 'Expanded demonstration impact history added for NourishLoop.'
WHERE NOT EXISTS (
    SELECT 1 FROM `activity_logs` WHERE `action` = 'DEMO_IMPACT_CREATED'
);
