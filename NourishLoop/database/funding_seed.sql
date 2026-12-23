INSERT IGNORE INTO `funding_campaigns` (`id`, `title`, `slug`, `summary`, `description`, `goal_amount`, `image`, `payment_instructions`, `status`, `created_at`) VALUES
(1, 'Pantry essentials fund', 'pantry-essentials', 'Keep community shelves stocked with nutritious, everyday food.', 'Funding helps local pantries buy staple ingredients, refrigerate fresh donations and package balanced food boxes for families.', 3000.00, 'pantry-staples.jpg', 'Demonstration campaign. No payment is taken in this preview.', 'active', DATE_SUB(NOW(), INTERVAL 45 DAY)),
(2, 'Neighbourhood collection fund', 'neighbourhood-collections', 'Help good food reach neighbours who cannot collect it themselves.', 'Contributions support safe insulated transport, volunteer mileage and collection equipment for local food redistribution.', 1500.00, 'campaign-collection.jpg', 'Demonstration campaign. No payment is taken in this preview.', 'active', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(3, 'Community meal fund', 'community-meals', 'Turn surplus ingredients into warm, welcoming community meals.', 'Support shared cooking sessions, kitchen supplies and inclusive meal events that bring neighbours together.', 2500.00, 'campaign-meal.jpg', 'Demonstration campaign. No payment is taken in this preview.', 'active', DATE_SUB(NOW(), INTERVAL 20 DAY));

INSERT IGNORE INTO `funding_contributions` (`id`, `campaign_id`, `user_id`, `contributor_name`, `contributor_email`, `amount`, `message`, `reference`, `status`, `created_at`) WITH RECURSIVE `seq` AS (
    SELECT 1 AS `n` UNION ALL SELECT `n` + 1 FROM `seq` WHERE `n` < 24
) SELECT
    `n`,
    1 + MOD(`n` - 1, 3),
    IF(`n` <= 6, ELT(`n`, 2, 3, 4, 5, 6, 7), NULL),
    CONCAT(ELT(1 + MOD(`n` - 1, 12), 'Amelia', 'Oliver', 'Freya', 'Jack', 'Ruby', 'Henry', 'Ella', 'Leo', 'Poppy', 'Oscar', 'Archie', 'Lily'), ' ', ELT(1 + MOD(`n` - 1, 8), 'Hart', 'James', 'Foster', 'Cooper', 'Ward', 'Scott', 'Turner', 'Brooks')),
    CONCAT('supporter', `n`, '@nourishloop.example'),
    10 + `n` * 5,
    ELT(1 + MOD(`n` - 1, 6), 'Happy to help keep the pantry shelves full.', 'Every neighbour deserves access to good food.', 'Supporting safer collections in our community.', 'Thank you for bringing people together.', 'A small contribution to a healthier neighbourhood.', 'Proud to support the community meal programme.'),
    CONCAT('NL-DEMO', LPAD(`n`, 4, '0')),
    IF(`n` <= 20, 'confirmed', IF(`n` <= 22, 'pending', 'cancelled')),
    DATE_SUB(NOW(), INTERVAL `n` * 3 DAY)
FROM `seq`;
