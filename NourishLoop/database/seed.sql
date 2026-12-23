INSERT INTO `organizations` (`id`, `name`, `charity_number`, `contact_name`, `email`, `phone`, `address`, `postcode`, `description`, `verification_status`) VALUES
(1, 'Community Kitchen Manchester', '1185221', 'Priya Shah', 'hello@communitykitchen.org', '0161 496 0123', '24 Oldham Street, Manchester', 'M4 1LE', 'Community meals, food education and emergency grocery support across central Manchester.', 'verified'),
(2, 'Northside Community Pantry', '1200348', 'Marcus Reed', 'team@northsidepantry.org', '0161 496 0456', '8 Cheetham Hill Road, Manchester', 'M4 4EE', 'A volunteer-led pantry supporting local families with nutritious surplus food.', 'verified'),
(3, 'Corner Table Bakery', NULL, 'Zack Turner', 'zack@cornertable.example', '0161 496 0789', '42 Ducie Street, Manchester', 'M1 2JB', 'An independent neighbourhood bakery donating unsold bread and pastries.', 'verified'),
(4, 'Hope Street Project', '1199054', 'Leah Brooks', 'hello@hopestreet.example', '0161 496 0321', '15 Hope Street, Salford', 'M3 6HH', 'A new community food project awaiting administrator verification.', 'pending');

INSERT INTO `users` (`id`, `organization_id`, `name`, `email`, `password`, `role`, `phone`, `address`, `postcode`, `reward_points`, `status`) VALUES
(1, NULL, 'admin', 'admin@nourishloop.local', '$2y$10$zSnt0yOYZ4X9wTzAw1uUFOiR9CBywoQuaVQE1bIKY9EbbnAcf.ta.', 'admin', '0161 496 0000', 'NourishLoop, Manchester', 'M1 1AE', 0, 'active'),
(2, 3, 'Zack Turner', 'donor@nourishloop.local', '$2y$10$zSnt0yOYZ4X9wTzAw1uUFOiR9CBywoQuaVQE1bIKY9EbbnAcf.ta.', 'donor', '0161 496 0789', '42 Ducie Street, Manchester', 'M1 2JB', 20, 'active'),
(3, NULL, 'Hannah Cole', 'freshmart@nourishloop.local', '$2y$10$zSnt0yOYZ4X9wTzAw1uUFOiR9CBywoQuaVQE1bIKY9EbbnAcf.ta.', 'donor', '0161 496 0234', '17 Mandela Street, Manchester', 'M1 2DX', 0, 'active'),
(4, NULL, 'Neil Morgan', 'recipient@nourishloop.local', '$2y$10$zSnt0yOYZ4X9wTzAw1uUFOiR9CBywoQuaVQE1bIKY9EbbnAcf.ta.', 'recipient', '07700 900123', '31 Cable Street, Manchester', 'M4 5BS', 0, 'active'),
(5, NULL, 'Grace Bennett', 'daniel@nourishloop.local', '$2y$10$zSnt0yOYZ4X9wTzAw1uUFOiR9CBywoQuaVQE1bIKY9EbbnAcf.ta.', 'recipient', '07700 900456', '9 Elizabeth Street, Manchester', 'M1 3LW', 0, 'active'),
(6, 1, 'Priya Shah', 'charity@nourishloop.local', '$2y$10$zSnt0yOYZ4X9wTzAw1uUFOiR9CBywoQuaVQE1bIKY9EbbnAcf.ta.', 'charity', '0161 496 0123', '24 Oldham Street, Manchester', 'M4 1LE', 10, 'active'),
(7, 2, 'Marcus Reed', 'pantry@nourishloop.local', '$2y$10$zSnt0yOYZ4X9wTzAw1uUFOiR9CBywoQuaVQE1bIKY9EbbnAcf.ta.', 'charity', '0161 496 0456', '8 Cheetham Hill Road, Manchester', 'M4 4EE', 0, 'active'),
(8, 4, 'Leah Brooks', 'pending@nourishloop.local', '$2y$10$zSnt0yOYZ4X9wTzAw1uUFOiR9CBywoQuaVQE1bIKY9EbbnAcf.ta.', 'charity', '0161 496 0321', '15 Hope Street, Salford', 'M3 6HH', 0, 'active');

INSERT INTO `reviews` (`user_id`, `rating`, `review`, `status`, `created_at`) VALUES
(2, 5, 'Listing our bakery surplus used to feel like extra admin. NourishLoop makes it simple to share quickly, and the pickup reminders help us keep every collection organised.', 'approved', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(3, 5, 'The clear quantities, allergen prompts and collection windows give our team confidence. We know where our surplus is going and how many meals it supports.', 'approved', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(4, 5, 'I found fresh vegetables close to home without a complicated referral process. Being able to save listings and arrange a respectful collection made a difficult week easier.', 'approved', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(5, 5, 'The breakfast club received lovely bread and fruit for our families. The updates were clear, the donor was flexible and we could plan meals with confidence.', 'approved', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(6, 5, 'We coordinated a community dinner with surplus ingredients and could see the servings shared straight away. The reports are useful for our trustees and volunteers.', 'approved', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(7, 5, 'NourishLoop helps our pantry reach donors we would never have met. Collection planning is straightforward and the impact totals make the difference easy to explain.', 'approved', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(8, 4, 'The onboarding and verification steps were clear from the start. We are looking forward to connecting our new community project with local food donors.', 'pending', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO `donations` (`id`, `donor_id`, `title`, `description`, `category`, `quantity`, `unit`, `servings`, `weight_kg`, `allergens`, `storage_type`, `storage_instructions`, `use_by`, `pickup_start`, `pickup_end`, `address`, `postcode`, `status`) VALUES
(1, 2, 'Seasonal vegetable rescue boxes', 'A mix of peppers, carrots, potatoes, leafy greens and apples from our weekly delivery. All produce is fresh and checked this morning.', 'produce', 12, 'boxes', 60, 48, NULL, 'chilled', 'Keep refrigerated and use vegetables within two days.', DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 5 HOUR), DATE_ADD(NOW(), INTERVAL 8 HOUR), '42 Ducie Street, Manchester', 'M1 2JB', 'available'),
(2, 3, 'Fresh sourdough and seeded loaves', 'Assorted artisan loaves baked this morning. Ideal for community breakfasts, sandwiches or freezing for later.', 'bakery', 20, 'loaves', 40, 12, 'Contains gluten. Prepared in a kitchen that handles sesame.', 'ambient', 'Store in a paper bag or freeze on the day of collection.', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 7 HOUR), '17 Mandela Street, Manchester', 'M1 2DX', 'available'),
(3, 6, 'Chilled vegetarian meal boxes', 'Freshly prepared rice, roasted vegetables, lentils and seasonal salad. Each box is labelled with ingredients and preparation date.', 'meals', 25, 'boxes', 25, 15, 'Contains celery. Prepared in a kitchen that handles milk and gluten.', 'chilled', 'Refrigerate at 5°C or below and consume within 24 hours.', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 4 HOUR), DATE_ADD(NOW(), INTERVAL 8 HOUR), '24 Oldham Street, Manchester', 'M4 1LE', 'available'),
(4, 3, 'Milk, yogurt and free-range eggs', 'Short-dated dairy and eggs that are still safe to enjoy. Mixed packs are available for households or community groups.', 'dairy', 10, 'packs', 30, 8, 'Contains milk and egg.', 'chilled', 'Keep refrigerated. Check individual use-by dates on collection.', DATE_ADD(NOW(), INTERVAL 12 HOUR), DATE_ADD(NOW(), INTERVAL 2 HOUR), DATE_ADD(NOW(), INTERVAL 6 HOUR), '17 Mandela Street, Manchester', 'M1 2DX', 'available'),
(5, 2, 'Frozen homemade soup portions', 'Individual portions of tomato and basil, lentil and seasonal vegetable soup. Prepared in sealed food-safe containers.', 'meals', 15, 'portions', 15, 9, 'Contains celery.', 'frozen', 'Keep frozen until reheating. Defrost safely in a refrigerator.', DATE_ADD(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 6 HOUR), DATE_ADD(NOW(), INTERVAL 10 HOUR), '42 Ducie Street, Manchester', 'M1 2JB', 'available'),
(6, 6, 'Fruit crates for community breakfasts', 'Bananas, oranges, apples and pears, sorted into crates. Great for breakfast clubs, school snacks or family food boxes.', 'produce', 8, 'crates', 80, 40, NULL, 'ambient', 'Store in a cool, dry place and separate any damaged fruit.', DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 5 HOUR), DATE_ADD(NOW(), INTERVAL 9 HOUR), '24 Oldham Street, Manchester', 'M4 1LE', 'available'),
(7, 3, 'Pantry staples bundle', 'Unopened pasta, tinned tomatoes, chickpeas and rice. Suitable for a household of four for several meals.', 'packaged', 4, 'bundles', 24, 16, 'Contains gluten. Check individual labels for allergens.', 'ambient', 'Store in a clean, dry cupboard.', DATE_ADD(NOW(), INTERVAL 20 DAY), DATE_ADD(NOW(), INTERVAL 2 HOUR), DATE_ADD(NOW(), INTERVAL 8 HOUR), '17 Mandela Street, Manchester', 'M1 2DX', 'reserved'),
(8, 2, 'Bakery afternoon collection', 'A collection of rolls, pastries and bread that was safely stored and shared the same day.', 'bakery', 10, 'bags', 30, 10, 'Contains gluten, milk and egg.', 'ambient', 'Collected and distributed immediately.', DATE_ADD(DATE_SUB(NOW(), INTERVAL 1 DAY), INTERVAL 8 HOUR), DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), '42 Ducie Street, Manchester', 'M1 2JB', 'collected'),
(9, 6, 'Community dinner surplus', 'Hot vegetarian pasta meals donated after our community cooking session.', 'meals', 55, 'meals', 55, 20, 'Contains gluten and celery.', 'chilled', 'Distributed immediately after collection.', DATE_ADD(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 6 HOUR), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), '24 Oldham Street, Manchester', 'M4 1LE', 'collected'),
(10, 3, 'Past collection date salad', 'This listing is retained for reporting and has automatically expired.', 'produce', 6, 'bowls', 12, 4, NULL, 'chilled', 'No longer available.', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), '17 Mandela Street, Manchester', 'M1 2DX', 'expired');

INSERT IGNORE INTO `saved_donations` (`user_id`, `donation_id`) VALUES
(4, 1),
(4, 6);

INSERT INTO `donation_requests` (`id`, `donation_id`, `recipient_id`, `quantity`, `message`, `status`, `requested_at`, `decided_at`) VALUES
(1, 1, 5, 2, 'We can collect by bicycle and share the produce with our breakfast club.', 'pending', DATE_SUB(NOW(), INTERVAL 3 HOUR), NULL),
(2, 7, 4, 1, 'This would help our household meals this week. Thank you.', 'approved', DATE_SUB(NOW(), INTERVAL 5 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(3, 3, 7, 20, 'We can collect with our insulated van for the evening meal service.', 'pending', DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL),
(4, 6, 5, 1, 'Please could we collect one crate for a family support session?', 'pending', DATE_SUB(NOW(), INTERVAL 1 HOUR), NULL),
(5, 8, 5, 10, 'Collected for the neighbourhood lunch club.', 'collected', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 9, 4, 55, 'Collected and distributed at the community dinner.', 'collected', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO `collections` (`request_id`, `donation_id`, `recipient_id`, `collector_id`, `charity_id`, `servings_shared`, `weight_kg`, `notes`, `collected_at`) VALUES
(5, 8, 5, 2, 2, 30, 10, 'Shared with the neighbourhood lunch club.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(6, 9, 4, 6, 1, 55, 20, 'Distributed during the community dinner.', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO `reward_transactions` (`user_id`, `donation_id`, `points`, `reason`) VALUES
(2, 8, 20, 'Completed donation: 30 servings shared'),
(6, 9, 10, 'Completed donation: 55 servings shared');

INSERT INTO `wellness_checkins` (`user_id`, `checkin_date`, `food_access`, `meals_accessed`, `notes`) VALUES
(4, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'low', 1, 'Access to fresh food was limited before using NourishLoop.'),
(4, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'steady', 3, 'Collected a pantry bundle and some fresh vegetables.'),
(4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'good', 5, 'A community meal and surplus produce helped this week.'),
(5, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'steady', 3, 'Bread and fruit supported our breakfast club.'),
(5, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'good', 5, 'Fresh donations made it easier to plan regular meals.'),
(5, CURDATE(), 'good', 4, 'Checking in after another successful collection.');

INSERT INTO `activity_logs` (`user_id`, `action`, `details`) VALUES
(1, 'DEMO_DATA_CREATED', 'Demonstration data seeded for NourishLoop.'),
(2, 'DONATION_COLLECTED', 'Bakery afternoon collection completed.'),
(6, 'DONATION_COLLECTED', 'Community dinner surplus distributed.'),
(1, 'CHARITY_VERIFIED', 'Community Kitchen Manchester and Northside Community Pantry verified.');
