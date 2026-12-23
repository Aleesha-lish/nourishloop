START TRANSACTION;

INSERT IGNORE INTO `donations` (`id`, `donor_id`, `title`, `description`, `category`, `quantity`, `unit`, `servings`, `weight_kg`, `allergens`, `storage_type`, `storage_instructions`, `use_by`, `pickup_start`, `pickup_end`, `address`, `postcode`, `status`, `created_at`) VALUES
(500, 2, 'Weekend bakery rescue bags', 'A mix of rolls, buns and wrapped bread from the weekend bake. Bagged and labelled for easy community collection.', 'bakery', 18, 'bags', 36, 16, 'Contains gluten. Prepared in a kitchen that handles milk and egg.', 'ambient', 'Keep in a paper bag or freeze on the day of collection.', DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 4 HOUR), DATE_ADD(NOW(), INTERVAL 8 HOUR), '42 Ducie Street, Manchester', 'M1 2JB', 'available', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(501, 2, 'Soup kitchen vegetable crates', 'Seasonal carrots, potatoes, onions and leafy greens packed for a local soup kitchen.', 'produce', 10, 'crates', 50, 35, NULL, 'chilled', 'Keep chilled and use within two days.', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 7 HOUR), '42 Ducie Street, Manchester', 'M1 2JB', 'reserved', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(502, 2, 'Rice and pulse pantry kits', 'Unopened rice, lentils, chickpeas and tinned tomatoes grouped into practical pantry kits.', 'packaged', 12, 'kits', 48, 24, 'Check individual labels for allergens.', 'ambient', 'Store in a clean, dry cupboard.', DATE_ADD(NOW(), INTERVAL 12 DAY), DATE_ADD(NOW(), INTERVAL 4 HOUR), DATE_ADD(NOW(), INTERVAL 8 HOUR), '42 Ducie Street, Manchester', 'M1 2JB', 'available', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(503, 2, 'Event pastry boxes', 'Pastry boxes prepared for a community event that was rescheduled. The listing was closed safely.', 'bakery', 8, 'boxes', 24, 10, 'Contains gluten, milk and egg.', 'ambient', 'No longer available.', DATE_ADD(NOW(), INTERVAL 3 DAY), DATE_ADD(NOW(), INTERVAL 5 HOUR), DATE_ADD(NOW(), INTERVAL 7 HOUR), '42 Ducie Street, Manchester', 'M1 2JB', 'cancelled', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(504, 2, 'Community breakfast bread', 'Fresh loaves collected for a neighbourhood breakfast club and shared the same morning.', 'bakery', 24, 'loaves', 48, 14, 'Contains gluten. Prepared in a kitchen that handles sesame.', 'ambient', 'Distributed immediately after collection.', DATE_ADD(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 8 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 4 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 7 HOUR), '42 Ducie Street, Manchester', 'M1 2JB', 'collected', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(505, 2, 'Fresh pantry vegetable boxes', 'A completed produce collection used to prepare family food boxes and community soup.', 'produce', 10, 'boxes', 36, 30, NULL, 'chilled', 'Prepared and distributed on the day of collection.', DATE_ADD(DATE_SUB(NOW(), INTERVAL 8 DAY), INTERVAL 8 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 8 DAY), INTERVAL 4 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 8 DAY), INTERVAL 7 HOUR), '42 Ducie Street, Manchester', 'M1 2JB', 'collected', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(506, 3, 'Yogurt and oat breakfast pots', 'Sealed yogurt pots and oat breakfast bowls nearing their best-before date but still safely in date.', 'dairy', 20, 'pots', 20, 8, 'Contains milk and oats. Check individual labels.', 'chilled', 'Keep refrigerated at 5°C or below.', DATE_ADD(NOW(), INTERVAL 12 HOUR), DATE_ADD(NOW(), INTERVAL 1 HOUR), DATE_ADD(NOW(), INTERVAL 5 HOUR), '17 Mandela Street, Manchester', 'M1 2DX', 'available', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(507, 3, 'Fruit crates for the youth club', 'Bananas, apples, oranges and pears sorted into crates for a local youth club.', 'produce', 6, 'crates', 60, 36, NULL, 'ambient', 'Store in a cool, dry place and separate damaged fruit.', DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 7 HOUR), '17 Mandela Street, Manchester', 'M1 2DX', 'reserved', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(508, 3, 'Sealed rice and lentil packs', 'Long-life rice, lentils and tinned tomatoes suitable for flexible household meal planning.', 'packaged', 15, 'packs', 45, 22, 'Check individual labels for allergens.', 'ambient', 'Store unopened in a clean, dry cupboard.', DATE_ADD(NOW(), INTERVAL 20 DAY), DATE_ADD(NOW(), INTERVAL 2 HOUR), DATE_ADD(NOW(), INTERVAL 8 HOUR), '17 Mandela Street, Manchester', 'M1 2DX', 'available', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(509, 3, 'Prepared salad bowls', 'This short-dated listing has expired and is retained for transparent reporting.', 'produce', 8, 'bowls', 16, 6, NULL, 'chilled', 'No longer available.', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), '17 Mandela Street, Manchester', 'M1 2DX', 'expired', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(510, 3, 'Supermarket fruit share', 'A completed fruit collection shared with local households through a neighbourhood food table.', 'produce', 12, 'crates', 30, 40, NULL, 'ambient', 'Distributed on the day of collection.', DATE_ADD(DATE_SUB(NOW(), INTERVAL 5 DAY), INTERVAL 8 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 5 DAY), INTERVAL 3 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 5 DAY), INTERVAL 6 HOUR), '17 Mandela Street, Manchester', 'M1 2DX', 'collected', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(511, 3, 'Dairy and egg community packs', 'Mixed dairy and egg packs collected by a pantry team for family food boxes.', 'dairy', 20, 'packs', 60, 24, 'Contains milk and egg.', 'chilled', 'Kept chilled throughout collection and distribution.', DATE_ADD(DATE_SUB(NOW(), INTERVAL 10 DAY), INTERVAL 8 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 10 DAY), INTERVAL 3 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 10 DAY), INTERVAL 6 HOUR), '17 Mandela Street, Manchester', 'M1 2DX', 'collected', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(512, 6, 'Community kitchen meal trays', 'Fresh vegetarian meals prepared for same-day collection by community partners.', 'meals', 30, 'trays', 30, 18, 'Contains celery. Prepared in a kitchen that handles milk and gluten.', 'chilled', 'Refrigerate at 5°C or below and consume within 24 hours.', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 4 HOUR), DATE_ADD(NOW(), INTERVAL 8 HOUR), '24 Oldham Street, Manchester', 'M4 1LE', 'available', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(513, 6, 'Breakfast club fruit crates', 'Fruit sorted for a breakfast club collection and ready for an approved volunteer team.', 'produce', 5, 'crates', 50, 25, NULL, 'ambient', 'Store in a cool, dry place.', DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 5 HOUR), DATE_ADD(NOW(), INTERVAL 9 HOUR), '24 Oldham Street, Manchester', 'M4 1LE', 'reserved', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(514, 6, 'Cooked meal surplus', 'Cooked meals collected after a community cooking session and distributed while fresh.', 'meals', 20, 'meals', 40, 22, 'Contains gluten and celery.', 'chilled', 'Distributed immediately after collection.', DATE_ADD(DATE_SUB(NOW(), INTERVAL 4 DAY), INTERVAL 6 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 4 DAY), INTERVAL 2 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 4 DAY), INTERVAL 5 HOUR), '24 Oldham Street, Manchester', 'M4 1LE', 'collected', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(515, 7, 'Pantry tinned food bundles', 'Tinned beans, tomatoes, soups and pasta grouped into flexible pantry bundles.', 'packaged', 10, 'bundles', 40, 20, 'Check individual labels for allergens.', 'ambient', 'Store unopened in a clean, dry cupboard.', DATE_ADD(NOW(), INTERVAL 15 DAY), DATE_ADD(NOW(), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 7 HOUR), '8 Cheetham Hill Road, Manchester', 'M4 4EE', 'available', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(516, 7, 'Bread and preserve parcels', 'Wrapped bread and sealed preserves prepared for a neighbourhood collection.', 'bakery', 18, 'parcels', 36, 12, 'Contains gluten. Check preserve labels for allergens.', 'ambient', 'Keep bread in a paper bag and preserves in a cupboard.', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 7 HOUR), '8 Cheetham Hill Road, Manchester', 'M4 4EE', 'reserved', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(517, 7, 'Neighbourhood lunch bundles', 'A completed pantry bundle collection used for neighbourhood lunch parcels.', 'packaged', 12, 'bundles', 24, 18, 'Check individual labels for allergens.', 'ambient', 'Distributed on the day of collection.', DATE_ADD(DATE_SUB(NOW(), INTERVAL 6 DAY), INTERVAL 8 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 6 DAY), INTERVAL 3 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 6 DAY), INTERVAL 6 HOUR), '8 Cheetham Hill Road, Manchester', 'M4 4EE', 'collected', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(518, 7, 'Event surplus sandwiches', 'Sandwiches prepared for an event that was cancelled. The listing was closed before collection.', 'meals', 20, 'sandwiches', 20, 9, 'Contains gluten, egg and milk.', 'chilled', 'No longer available.', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 4 HOUR), DATE_ADD(NOW(), INTERVAL 6 HOUR), '8 Cheetham Hill Road, Manchester', 'M4 4EE', 'cancelled', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT IGNORE INTO `donation_requests` (`id`, `donation_id`, `recipient_id`, `quantity`, `message`, `status`, `requested_at`, `decided_at`) VALUES
(500, 501, 4, 2, 'We can collect two crates by bicycle for the community soup kitchen.', 'approved', DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(501, 500, 5, 3, 'Three bags would support our weekend breakfast club.', 'pending', DATE_SUB(NOW(), INTERVAL 1 HOUR), NULL),
(502, 506, 4, 4, 'Could we collect four breakfast pots for this week?', 'pending', DATE_SUB(NOW(), INTERVAL 30 MINUTE), NULL),
(503, 503, 4, 2, 'Request closed after the community event was rescheduled.', 'cancelled', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(504, 504, 5, 24, 'Collected for the neighbourhood breakfast club.', 'collected', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(505, 505, 4, 4, 'Collected for family food boxes and community soup.', 'collected', DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY)),
(506, 507, 5, 2, 'We can collect two crates for the youth club snack table.', 'approved', DATE_SUB(NOW(), INTERVAL 3 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(507, 508, 5, 3, 'Pantry kits would help us plan meals for several families.', 'pending', DATE_SUB(NOW(), INTERVAL 1 HOUR), NULL),
(508, 509, 4, 2, 'The listing expired before a collection could be arranged.', 'rejected', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(509, 510, 4, 4, 'Collected for a neighbourhood fruit table.', 'collected', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
(510, 511, 7, 10, 'Collected with our insulated van for family food boxes.', 'collected', DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY)),
(511, 512, 5, 10, 'We can collect ten trays for an evening meal session.', 'pending', DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL),
(512, 513, 5, 2, 'Approved collection for the breakfast club.', 'approved', DATE_SUB(NOW(), INTERVAL 4 HOUR), DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(513, 514, 5, 20, 'Collected and distributed during the community meal session.', 'collected', DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
(514, 515, 4, 3, 'Three pantry bundles would be useful for household meals.', 'pending', DATE_SUB(NOW(), INTERVAL 1 HOUR), NULL),
(515, 516, 4, 6, 'Approved collection for a neighbourhood breakfast parcel run.', 'approved', DATE_SUB(NOW(), INTERVAL 5 HOUR), DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(516, 517, 4, 8, 'Collected for neighbourhood lunch parcels.', 'collected', DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
(517, 518, 4, 5, 'Request closed after the event was cancelled.', 'cancelled', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(518, 502, 7, 4, 'Our pantry can use four rice and pulse kits.', 'pending', DATE_SUB(NOW(), INTERVAL 45 MINUTE), NULL);

INSERT IGNORE INTO `collections` (`id`, `request_id`, `donation_id`, `recipient_id`, `collector_id`, `charity_id`, `servings_shared`, `weight_kg`, `notes`, `collected_at`) VALUES
(500, 504, 504, 5, 2, NULL, 48, 14, 'Shared at the neighbourhood breakfast club.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(501, 505, 505, 4, 2, NULL, 36, 30, 'Used for family food boxes and community soup.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(502, 509, 510, 4, 3, NULL, 30, 40, 'Distributed through the neighbourhood fruit table.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(503, 510, 511, 7, 3, 2, 60, 24, 'Packed into family food boxes by the pantry team.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(504, 513, 514, 5, 6, NULL, 40, 22, 'Shared during the community meal session.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(505, 516, 517, 4, 7, NULL, 24, 18, 'Distributed as neighbourhood lunch parcels.', DATE_SUB(NOW(), INTERVAL 6 DAY));

INSERT IGNORE INTO `reward_transactions` (`id`, `user_id`, `donation_id`, `points`, `reason`, `created_at`) VALUES
(500, 2, 504, 45, 'Completed donation: 48 servings shared', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(501, 2, 505, 35, 'Completed donation: 36 servings shared', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(502, 3, 510, 30, 'Completed donation: 30 servings shared', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(503, 3, 511, 50, 'Completed donation: 60 servings shared', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(504, 6, 514, 40, 'Completed donation: 40 servings shared', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(505, 7, 517, 20, 'Completed donation: 24 servings shared', DATE_SUB(NOW(), INTERVAL 6 DAY));

UPDATE `users` SET `reward_points` = CASE `id` WHEN 2 THEN 100 WHEN 3 THEN 80 WHEN 6 THEN 50 WHEN 7 THEN 20 ELSE `reward_points` END WHERE `id` IN (2, 3, 6, 7);

INSERT IGNORE INTO `wellness_checkins` (`id`, `user_id`, `checkin_date`, `food_access`, `meals_accessed`, `notes`) VALUES
(500, 4, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'low', 1, 'A difficult week with limited access to fresh food.'),
(501, 4, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'low', 2, 'Local surplus listings helped bridge a gap.'),
(502, 4, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'steady', 3, 'Bread and fruit made breakfasts easier to plan.'),
(503, 4, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'steady', 4, 'Collected vegetables for soups and shared meals.'),
(504, 4, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'good', 5, 'A full week of meals was easier to organise.'),
(505, 4, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'good', 6, 'Fresh produce and pantry staples were available nearby.'),
(506, 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'good', 5, 'Feeling more confident about planning the week ahead.'),
(507, 4, CURDATE(), 'good', 5, 'Another successful collection and a well-stocked cupboard.'),
(508, 5, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'steady', 3, 'Breakfast club supplies were stretched thin.'),
(509, 5, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'steady', 4, 'Bread donations helped keep the breakfast club running.'),
(510, 5, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'good', 5, 'Fruit and dairy donations improved our weekly plan.'),
(511, 5, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'good', 6, 'We could prepare more meals for local families.'),
(512, 5, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'good', 5, 'A reliable collection made a noticeable difference.'),
(513, 5, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'good', 6, 'The community meal session was well supported.'),
(514, 5, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'good', 5, 'Fresh food was available when our usual supply was low.'),
(515, 5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'good', 5, 'Planning the next week feels more manageable.');

INSERT IGNORE INTO `saved_donations` (`user_id`, `donation_id`, `created_at`) VALUES
(4, 500, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(4, 502, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(4, 506, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(4, 508, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(4, 512, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(4, 515, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(5, 500, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(5, 502, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(5, 506, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(5, 508, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(5, 512, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(5, 515, DATE_SUB(NOW(), INTERVAL 7 HOUR)),
(6, 500, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(6, 506, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(6, 515, DATE_SUB(NOW(), INTERVAL 8 HOUR)),
(7, 500, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(7, 502, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(7, 512, DATE_SUB(NOW(), INTERVAL 7 HOUR)),
(8, 500, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(8, 506, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(8, 515, DATE_SUB(NOW(), INTERVAL 4 HOUR));

INSERT IGNORE INTO `funding_contributions` (`id`, `campaign_id`, `user_id`, `contributor_name`, `contributor_email`, `amount`, `message`, `reference`, `status`, `created_at`) VALUES
(500, 1, 2, 'Zack Turner', 'donor@nourishloop.local', 25.00, 'Helping keep pantry essentials within reach.', 'NL-ACCOUNT0002', 'confirmed', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(501, 2, 3, 'Hannah Cole', 'freshmart@nourishloop.local', 15.00, 'Supporting safer local collections.', 'NL-ACCOUNT0003', 'pending', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(502, 3, 4, 'Neil Morgan', 'recipient@nourishloop.local', 12.00, 'Thank you for making community meals possible.', 'NL-ACCOUNT0004', 'confirmed', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(503, 1, 5, 'Grace Bennett', 'daniel@nourishloop.local', 18.00, 'A small contribution to a healthier neighbourhood.', 'NL-ACCOUNT0005', 'cancelled', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(504, 3, 6, 'Priya Shah', 'charity@nourishloop.local', 30.00, 'Proud to support the community meal programme.', 'NL-ACCOUNT0006', 'confirmed', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(505, 2, 7, 'Marcus Reed', 'pantry@nourishloop.local', 10.00, 'Helping neighbours reach collection points.', 'NL-ACCOUNT0007', 'pending', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(506, 1, 8, 'Leah Brooks', 'pending@nourishloop.local', 8.00, 'Looking forward to supporting our new community project.', 'NL-ACCOUNT0008', 'confirmed', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT IGNORE INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `created_at`) VALUES
(500, 1, 'REPORT_GENERATED', 'Generated the weekly community impact report.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(501, 1, 'FUNDING_CONFIRMED', 'Confirmed a verified community pledge.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(502, 1, 'REVIEW_APPROVED', 'Approved a donor review after moderation.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(503, 1, 'CHARITY_VERIFIED', 'Verified a local charity partner.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(504, 1, 'ACCOUNT_ACTIVATED', 'Activated a community member account.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(505, 1, 'WEEKLY_DIGEST', 'Prepared the weekly administrator activity digest.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(506, 2, 'DONATION_CREATED', 'Created Weekend bakery rescue bags.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(507, 2, 'REQUEST_APPROVED', 'Approved a vegetable crate request.', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(508, 2, 'DONATION_COLLECTED', 'Completed Community breakfast bread.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(509, 2, 'REWARD_EARNED', 'Earned 45 reward points for a completed donation.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(510, 2, 'PROFILE_UPDATED', 'Updated collection contact details.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(511, 2, 'DONATION_CANCELLED', 'Closed Event pastry boxes after an event changed.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(512, 3, 'DONATION_CREATED', 'Created Yogurt and oat breakfast pots.', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(513, 3, 'REQUEST_APPROVED', 'Approved a fruit crate request.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(514, 3, 'DONATION_COLLECTED', 'Completed Supermarket fruit share.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(515, 3, 'REWARD_EARNED', 'Earned 30 reward points for a completed donation.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(516, 3, 'PROFILE_UPDATED', 'Updated store collection details.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(517, 3, 'DONATION_CANCELLED', 'Closed an expired salad listing.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(518, 4, 'FOOD_REQUESTED', 'Requested breakfast pots from a local donor.', DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(519, 4, 'DONATION_SAVED', 'Saved a pantry staples listing.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(520, 4, 'WELLNESS_CHECKIN', 'Saved a private food access check-in.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(521, 4, 'COLLECTION_RECEIVED', 'Received a fruit share collection.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(522, 4, 'PROFILE_UPDATED', 'Updated contact and collection details.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(523, 4, 'FUNDING_PLEDGED', 'Pledged to the community meal fund.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(524, 5, 'FOOD_REQUESTED', 'Requested pantry kits for family meal planning.', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(525, 5, 'DONATION_SAVED', 'Saved a fresh produce listing.', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(526, 5, 'WELLNESS_CHECKIN', 'Saved a private food access check-in.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(527, 5, 'COLLECTION_RECEIVED', 'Received bread for the breakfast club.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(528, 5, 'PROFILE_UPDATED', 'Updated collection contact details.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(529, 5, 'FUNDING_PLEDGED', 'Pledged to the pantry essentials fund.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(530, 6, 'COLLECTION_PLANNED', 'Planned an approved breakfast club collection.', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(531, 6, 'REPORT_EXPORTED', 'Exported the monthly organisation impact report.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(532, 6, 'DONATION_CREATED', 'Created Community kitchen meal trays.', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(533, 6, 'REQUEST_APPROVED', 'Approved a fruit crate request.', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(534, 6, 'FUNDING_PLEDGED', 'Pledged to the community meal fund.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(535, 6, 'PROFILE_UPDATED', 'Updated organisation contact details.', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(536, 7, 'COLLECTION_PLANNED', 'Planned an approved bread parcel collection.', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(537, 7, 'REPORT_EXPORTED', 'Exported the pantry collection report.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(538, 7, 'DONATION_CREATED', 'Created Pantry tinned food bundles.', DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(539, 7, 'REQUEST_APPROVED', 'Approved a bread parcel request.', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(540, 7, 'FUNDING_PLEDGED', 'Pledged to the neighbourhood collection fund.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(541, 7, 'PROFILE_UPDATED', 'Updated pantry contact details.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(542, 8, 'ACCOUNT_CREATED', 'Created the Hope Street Project charity account.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(543, 8, 'ORGANISATION_SUBMITTED', 'Submitted organisation details for verification.', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(544, 8, 'DONATION_SAVED', 'Saved a local pantry listing.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(545, 8, 'FUNDING_PLEDGED', 'Pledged to the pantry essentials fund.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(546, 8, 'VERIFICATION_PENDING', 'Organisation verification is awaiting administrator review.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(547, 1, 'DEMO_ACCOUNT_DATA_CREATED', 'Expanded demonstration activity added for every demo role.', NOW());

INSERT IGNORE INTO `donations` (`id`, `donor_id`, `title`, `description`, `category`, `quantity`, `unit`, `servings`, `weight_kg`, `allergens`, `storage_type`, `storage_instructions`, `use_by`, `pickup_start`, `pickup_end`, `address`, `postcode`, `status`, `created_at`) VALUES
(519, 2, 'Charity pantry rice bundles', 'Long-life rice, lentils and tinned tomatoes bundled for a charity pantry collection.', 'packaged', 8, 'bundles', 32, 18, 'Check individual labels for allergens.', 'ambient', 'Store unopened in a clean, dry cupboard.', DATE_ADD(NOW(), INTERVAL 14 DAY), DATE_ADD(NOW(), INTERVAL 4 HOUR), DATE_ADD(NOW(), INTERVAL 8 HOUR), '42 Ducie Street, Manchester', 'M1 2JB', 'available', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(520, 3, 'Community fruit crates', 'Mixed fruit crates available for a community organisation collection.', 'produce', 4, 'crates', 40, 24, NULL, 'ambient', 'Store in a cool, dry place and separate damaged fruit.', DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 7 HOUR), '17 Mandela Street, Manchester', 'M1 2DX', 'available', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(521, 2, 'Volunteer breakfast supplies', 'Wrapped bread, fruit and pantry breakfast items prepared for an approved volunteer collection.', 'bakery', 12, 'parcels', 36, 12, 'Contains gluten. Check individual labels for other allergens.', 'ambient', 'Keep bread in a paper bag and distribute within two days.', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 4 HOUR), DATE_ADD(NOW(), INTERVAL 8 HOUR), '42 Ducie Street, Manchester', 'M1 2JB', 'reserved', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(522, 3, 'Charity breakfast bread collection', 'A completed bread collection used for a charity breakfast programme.', 'bakery', 16, 'loaves', 32, 10, 'Contains gluten. Prepared in a kitchen that handles sesame.', 'ambient', 'Distributed on the day of collection.', DATE_ADD(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 8 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 3 HOUR), DATE_ADD(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 6 HOUR), '17 Mandela Street, Manchester', 'M1 2DX', 'collected', DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT IGNORE INTO `donation_requests` (`id`, `donation_id`, `recipient_id`, `quantity`, `message`, `status`, `requested_at`, `decided_at`) VALUES
(519, 519, 6, 3, 'Our pantry can use three bundles for family food parcels.', 'pending', DATE_SUB(NOW(), INTERVAL 1 HOUR), NULL),
(520, 520, 7, 2, 'We can collect two fruit crates for our community pantry.', 'pending', DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL),
(521, 521, 6, 4, 'Approved volunteer collection for our breakfast programme.', 'approved', DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(522, 522, 6, 16, 'Collected for the charity breakfast programme.', 'collected', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT IGNORE INTO `collections` (`id`, `request_id`, `donation_id`, `recipient_id`, `collector_id`, `charity_id`, `servings_shared`, `weight_kg`, `notes`, `collected_at`) VALUES
(506, 522, 522, 6, 3, 2, 32, 10, 'Used for the charity breakfast programme.', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT IGNORE INTO `reward_transactions` (`id`, `user_id`, `donation_id`, `points`, `reason`, `created_at`) VALUES
(506, 3, 522, 25, 'Completed donation: 32 servings shared', DATE_SUB(NOW(), INTERVAL 2 DAY));

UPDATE `users` SET `reward_points` = 105 WHERE `id` = 3;

INSERT IGNORE INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `created_at`) VALUES
(548, 6, 'FOOD_REQUESTED', 'Requested charity pantry rice bundles.', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(549, 6, 'COLLECTION_APPROVED', 'Volunteer breakfast collection approved.', DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(550, 6, 'COLLECTION_RECEIVED', 'Received bread for the charity breakfast programme.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(551, 7, 'FOOD_REQUESTED', 'Requested community fruit crates.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(552, 3, 'DONATION_CREATED', 'Created Community fruit crates.', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(553, 2, 'DONATION_CREATED', 'Created Volunteer breakfast supplies.', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(554, 2, 'REQUEST_APPROVED', 'Approved a volunteer breakfast collection.', DATE_SUB(NOW(), INTERVAL 30 MINUTE));

COMMIT;
