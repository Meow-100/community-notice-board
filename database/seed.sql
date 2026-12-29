USE community_notice_board;
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO users (id, full_name, email, password_hash, role, status, phone, unit_address, created_at) VALUES
(1, 'Yusof Hussam', 'admin@unimy.com', '$2y$10$.ZXXYkgb45Xi4/Dw5Kkf3.ckFtOWaCnFVoY0RSv7W5x/1mv2MuR7a', 'admin', 'active', '012-3000001', 'Management Office', '2026-09-01 09:00:00'),
(2, 'Wei ern', 'manager@unimy.com', '$2y$10$Zqdu2bVATIkH18bKTmbJ6eWz.olezZFv6S0sxA5VSZQZbkYhb2.j6', 'manager', 'active', '012-3000002', 'Management Office', '2026-09-02 09:00:00'),
(3, 'Muhammad Danial', 'manager2@unimy.com', '$2y$10$/uRwZ1QiEg6gevTZGHD2eesBpAelAv9HnTa4ra1Sso1izb52U/DNu', 'manager', 'active', '012-3000003', 'Management Office', '2026-09-03 09:00:00'),
(4, 'Osman Goni', 'resident@unimy.com', '$2y$10$xwYTNNU0cBfpXbnCQdsFo.fZTHN/K/BDyQmQxoVK12h.dIOB8FViK', 'resident', 'active', '012-3000004', 'Block A-03-05', '2026-09-04 09:00:00'),
(5, 'Pawaan', 'pawaan.raj@unimy.com', '$2y$10$I7Qr7yi3BuO5uQDftatjO.QGrvCWzn4gc7hUvsPI9mYfXyhH/zvE2', 'resident', 'active', '012-3000005', 'Block A-07-02', '2026-09-05 09:00:00'),
(6, 'Ram Sharad', 'ram.sharad@unimy.com', '$2y$10$F.BFoA4nen7.MxfTLNwWUeCyERCdo4yH6G9kdpA6h0biHOIBO73Ua', 'resident', 'active', '012-3000006', 'Block A-11-09', '2026-09-06 09:00:00'),
(7, 'Muhammad Irfan', 'irfan@unimy.com', '$2y$10$1wZeHSthWH0mPEa2cogFNuL8tCfg2fNJ63stLtzchGYImKhfP..py', 'resident', 'active', '012-3000007', 'Block B-02-01', '2026-09-07 09:00:00'),
(8, 'Chloe Wong', 'chloe.wong@unimy.com', '$2y$10$uleM8BSep9sZLqmFwDb1VOwp4wCAt8x37/sD2Er0qzAhgJ2Z839G.', 'resident', 'active', '012-3000008', 'Block B-05-06', '2026-09-08 09:00:00'),
(9, 'Arjun Kumar', 'arjun.kumar@unimy.com', '$2y$10$7kcyHAQgA88CfrZnA2QrPOR9j3FoFtCijAMBSCWtiEiuxM47Q1L.W', 'resident', 'active', '012-3000009', 'Block B-09-04', '2026-09-09 09:00:00'),
(10, 'Siti Aminah', 'siti.aminah@unimy.com', '$2y$10$WbiSMjk./gyc76/CbYftzOtTfs892gzKv/cHdj3bqL9g3v0lZb6LW', 'resident', 'active', '012-3000010', 'Block C-01-08', '2026-09-10 09:00:00'),
(11, 'Marcus Lee', 'marcus.lee@unimy.com', '$2y$10$eT7YxpolAaG4KuxUYXt00.G5jSwWTJmb3Na75Rm/mbKi9e9q7vZD.', 'resident', 'pending', '012-3000011', 'Block C-04-03', '2026-09-11 09:00:00'),
(12, 'Sarah Zainal', 'Sarah.zainal@unimy.com', '$2y$10$MH6KHpoYwyMfQF.VZubhSOc1lZHfkIxgCxNSZ3hfDsQMh7YeIy3dK', 'resident', 'suspended', '012-3000012', 'Block C-08-07', '2026-09-12 09:00:00');

INSERT INTO categories (id, name, slug, description, colour, is_active, created_by, created_at) VALUES
(1, 'Announcements', 'announcements', 'General news from the management office', '#0d6efd', 1, 1, '2026-09-15 10:00:00'),
(2, 'Maintenance', 'maintenance', 'Repairs, servicing and planned interruptions', '#fd7e14', 1, 1, '2026-09-15 10:00:00'),
(3, 'Safety and Security', 'safety-security', 'Security alerts and safety advice', '#dc3545', 1, 1, '2026-09-15 10:00:00'),
(4, 'Events', 'events', 'Community gatherings and activities', '#6f42c1', 1, 1, '2026-09-15 10:00:00'),
(5, 'Facilities', 'facilities', 'Pool, hall, gym and parking updates', '#20c997', 1, 1, '2026-09-15 10:00:00'),
(6, 'Health', 'health', 'Health campaigns and hygiene notices', '#198754', 1, 1, '2026-09-15 10:00:00'),
(7, 'Environment', 'environment', 'Recycling, cleaning and landscaping', '#2e7d32', 1, 1, '2026-09-15 10:00:00'),
(8, 'Fees and Billing', 'fees-billing', 'Maintenance fees and payment reminders', '#795548', 1, 1, '2026-09-15 10:00:00'),
(9, 'Lost and Found', 'lost-found', 'Items and pets reported lost or found', '#6c757d', 1, 1, '2026-09-15 10:00:00'),
(10, 'Volunteering', 'volunteering', 'Opportunities to help the community', '#d63384', 1, 1, '2026-09-15 10:00:00');

INSERT INTO notices (id, category_id, author_id, title, body, priority, status, publish_at, expires_at, comments_enabled, created_at) VALUES
(1, 2, 2, 'Water supply interruption in Block A', 'Water to Block A will be off from 9:00 AM to 3:00 PM on 5 January 2027 for tank cleaning. Please store enough water beforehand.', 'urgent', 'published', '2026-12-18 09:00:00', '2027-01-06 00:00:00', 1, '2026-12-18 09:00:00'),
(2, 4, 3, 'New Year community gathering', 'Join us at the multipurpose hall on 2 January 2027 from 6:00 PM. Bring a dish to share.', 'normal', 'published', '2026-12-10 10:00:00', '2027-01-03 00:00:00', 1, '2026-12-10 10:00:00'),
(3, 3, 2, 'Visitor registration at the guardhouse', 'All visitors must register their vehicle number and the unit they are visiting. Please inform your guests.', 'important', 'published', '2026-11-02 08:00:00', NULL, 1, '2026-11-02 08:00:00'),
(4, 5, 3, 'Swimming pool closed for resurfacing', 'The pool is closed from 14 December 2026 to 15 January 2027 while tiles are replaced.', 'important', 'published', '2026-12-08 12:00:00', '2027-01-16 00:00:00', 1, '2026-12-08 12:00:00'),
(5, 6, 2, 'Dengue prevention reminder', 'Remove standing water from balconies and flower pots at least once a week.', 'important', 'published', '2026-11-20 09:30:00', '2027-03-01 00:00:00', 1, '2026-11-20 09:30:00'),
(6, 7, 3, 'Recycling bins relocated', 'Recycling bins are now beside the Block B car park entrance.', 'normal', 'published', '2026-11-25 14:00:00', NULL, 1, '2026-11-25 14:00:00'),
(7, 8, 2, 'Quarterly maintenance fee due', 'Fees for January to March 2027 are due by 15 January 2027. Pay at the office or by bank transfer.', 'important', 'published', '2026-12-15 09:00:00', '2027-01-16 00:00:00', 0, '2026-12-15 09:00:00'),
(8, 9, 3, 'Found: set of keys at the playground', 'A set of keys with a blue tag was found on 16 December. Collect it from the guardhouse with proof of ownership.', 'normal', 'published', '2026-12-16 17:00:00', '2027-01-16 00:00:00', 1, '2026-12-16 17:00:00'),
(9, 10, 2, 'Volunteers needed for garden day', 'Help us replant the front garden on 23 January 2027. Gloves and tools are provided.', 'normal', 'published', '2026-12-19 08:30:00', '2027-01-24 00:00:00', 1, '2026-12-19 08:30:00'),
(10, 1, 3, 'Management office holiday hours', 'The office will be closed on 25 December 2026 and 1 January 2027.', 'normal', 'published', '2026-12-12 09:00:00', '2027-01-02 00:00:00', 1, '2026-12-12 09:00:00'),
(11, 2, 2, 'Lift servicing in Block B', 'Lift 2 in Block B will be serviced on 29 December 2026 from 10:00 AM to 1:00 PM.', 'important', 'published', '2026-12-20 11:00:00', '2026-12-30 00:00:00', 1, '2026-12-20 11:00:00'),
(12, 4, 3, 'Merdeka Day celebration recap', 'Thank you to everyone who joined the Merdeka Day breakfast and games.', 'normal', 'archived', '2026-09-02 10:00:00', '2026-10-02 00:00:00', 0, '2026-09-02 10:00:00'),
(13, 5, 2, 'Gym equipment upgrade plan', 'Draft: proposed replacement of two treadmills. Awaiting quotations.', 'normal', 'draft', NULL, NULL, 1, '2026-12-21 10:00:00'),
(14, 3, 3, 'Fire drill schedule', 'Draft: annual fire drill, date to be confirmed with the fire department.', 'important', 'draft', NULL, NULL, 1, '2026-12-21 10:00:00');

INSERT INTO comments (id, notice_id, user_id, body, status, moderated_by, moderated_at, created_at) VALUES
(1, 1, 4, 'Will the water be back before dinner time?', 'approved', NULL, NULL, '2026-12-18 10:15:00'),
(2, 1, 2, 'Yes, we expect supply to return by 3:00 PM.', 'approved', NULL, NULL, '2026-12-18 11:00:00'),
(3, 2, 5, 'Happy to bring some satay.', 'approved', NULL, NULL, '2026-12-10 18:20:00'),
(4, 2, 6, 'Are children welcome?', 'approved', NULL, NULL, '2026-12-11 09:05:00'),
(5, 2, 3, 'Of course, families are welcome.', 'approved', NULL, NULL, '2026-12-11 10:00:00'),
(6, 3, 7, 'Can regular visitors register once only?', 'approved', NULL, NULL, '2026-11-03 20:10:00'),
(7, 4, 8, 'Will the wading pool stay open?', 'approved', NULL, NULL, '2026-12-09 08:45:00'),
(8, 5, 9, 'Please also check the drain behind Block B.', 'approved', NULL, NULL, '2026-11-21 07:30:00'),
(9, 6, 10, 'The new location is much easier to reach.', 'approved', NULL, NULL, '2026-11-26 12:00:00'),
(10, 8, 4, 'Those may be my neighbour''s keys. I will tell him.', 'approved', NULL, NULL, '2026-12-16 19:00:00'),
(11, 9, 5, 'Count me in for the garden day.', 'pending', NULL, NULL, '2026-12-20 09:00:00'),
(12, 9, 6, 'What time should volunteers arrive?', 'pending', NULL, NULL, '2026-12-20 13:30:00'),
(13, 5, 12, 'Buy my cleaning service, cheap prices!', 'hidden', 2, '2026-11-22 09:00:00', '2026-11-21 23:00:00'),
(14, 10, 7, 'Can parcels still be collected on those days?', 'approved', NULL, NULL, '2026-12-13 15:00:00'),
(15, 11, 8, 'Will Lift 1 stay in service?', 'approved', NULL, NULL, '2026-12-20 12:00:00'),
(16, 11, 2, 'Yes, Lift 1 will operate as normal.', 'approved', NULL, NULL, '2026-12-20 14:00:00');

INSERT INTO attachments (id, notice_id, uploaded_by, original_name, stored_name, mime_type, file_size, created_at) VALUES
(1, 1, 2, 'water-interruption-schedule.pdf', '1ed736e8eda4627187d21dc348b96e9e.pdf', 'application/pdf', 663, '2026-12-18 09:00:00'),
(2, 2, 3, 'gathering-programme.pdf', 'b25c6fda6320efb47730894d6d6ca1d5.pdf', 'application/pdf', 655, '2026-12-10 10:00:00'),
(3, 3, 2, 'visitor-registration-guide.pdf', 'c1583c4b9d05378b2f5baf046c2dc6e0.pdf', 'application/pdf', 662, '2026-11-02 08:00:00'),
(4, 4, 3, 'pool-works-timeline.pdf', '2b7e0cdcd95c1a986d4325965c3dc0ba.pdf', 'application/pdf', 655, '2026-12-08 12:00:00'),
(5, 5, 2, 'dengue-prevention-checklist.pdf', '34523eb3a3cb372223fdf4946c0a4cf8.pdf', 'application/pdf', 663, '2026-11-20 09:30:00'),
(6, 6, 3, 'recycling-bin-map.pdf', '575dcb6dee50ff611ffc3b3a194076e4.pdf', 'application/pdf', 653, '2026-11-25 14:00:00'),
(7, 7, 2, 'fee-payment-instructions.pdf', 'a99d51bdb85f1aa1a0dff46e1638bc68.pdf', 'application/pdf', 660, '2026-12-15 09:00:00'),
(8, 9, 2, 'garden-day-sign-up-sheet.pdf', 'd75a1ce6c3e0650ef77cf94425cc9022.pdf', 'application/pdf', 660, '2026-12-19 08:30:00'),
(9, 10, 3, 'office-holiday-hours.pdf', 'c73a86a1221a9821142f8e61a273c72e.pdf', 'application/pdf', 656, '2026-12-12 09:00:00'),
(10, 11, 2, 'lift-servicing-notice.pdf', '40f8f61f17e5efefbaee400974714c23.pdf', 'application/pdf', 657, '2026-12-20 11:00:00');

INSERT INTO user_notice_views (id, user_id, notice_id, view_count, first_viewed_at, last_viewed_at) VALUES
(1, 4, 1, 3, '2026-12-18 10:00:00', '2026-12-18 15:00:00'),
(2, 4, 2, 1, '2026-12-10 11:00:00', '2026-12-10 11:00:00'),
(3, 4, 8, 2, '2026-12-16 18:00:00', '2026-12-16 23:00:00'),
(4, 5, 2, 2, '2026-12-10 11:00:00', '2026-12-10 16:00:00'),
(5, 5, 9, 1, '2026-12-19 09:30:00', '2026-12-19 09:30:00'),
(6, 6, 2, 1, '2026-12-10 11:00:00', '2026-12-10 11:00:00'),
(7, 6, 9, 2, '2026-12-19 09:30:00', '2026-12-19 14:30:00'),
(8, 7, 3, 1, '2026-11-02 09:00:00', '2026-11-02 09:00:00'),
(9, 7, 10, 1, '2026-12-12 10:00:00', '2026-12-12 10:00:00'),
(10, 8, 4, 2, '2026-12-08 13:00:00', '2026-12-08 18:00:00'),
(11, 8, 11, 1, '2026-12-20 12:00:00', '2026-12-20 12:00:00'),
(12, 9, 5, 1, '2026-11-20 10:30:00', '2026-11-20 10:30:00'),
(13, 10, 6, 1, '2026-11-25 15:00:00', '2026-11-25 15:00:00'),
(14, 12, 5, 1, '2026-11-21 22:50:00', '2026-11-21 22:50:00'),
(15, 5, 1, 1, '2026-12-18 10:00:00', '2026-12-18 10:00:00'),
(16, 9, 7, 2, '2026-12-15 10:00:00', '2026-12-15 15:00:00');

INSERT INTO bookmarks (id, user_id, notice_id, created_at) VALUES
(1, 4, 1, '2026-12-18 11:00:00'),
(2, 4, 8, '2026-12-16 19:00:00'),
(3, 5, 2, '2026-12-10 12:00:00'),
(4, 5, 9, '2026-12-19 10:30:00'),
(5, 6, 2, '2026-12-10 12:00:00'),
(6, 7, 3, '2026-11-02 10:00:00'),
(7, 7, 10, '2026-12-12 11:00:00'),
(8, 8, 4, '2026-12-08 14:00:00'),
(9, 8, 11, '2026-12-20 13:00:00'),
(10, 9, 5, '2026-11-20 11:30:00'),
(11, 10, 6, '2026-11-25 16:00:00'),
(12, 9, 7, '2026-12-15 11:00:00');

INSERT INTO notifications (id, user_id, notice_id, type, title, message, read_at, created_at) VALUES
(1, 4, 1, 'new_notice', 'New urgent notice', 'Water supply interruption in Block A', '2026-12-18 10:00:00', '2026-12-18 09:00:00'),
(2, 5, 1, 'new_notice', 'New urgent notice', 'Water supply interruption in Block A', '2026-12-18 12:00:00', '2026-12-18 09:00:00'),
(3, 6, 1, 'new_notice', 'New urgent notice', 'Water supply interruption in Block A', NULL, '2026-12-18 09:00:00'),
(4, 2, 1, 'new_comment', 'New comment', 'Nurul Huda commented on your water supply notice.', '2026-12-18 10:50:00', '2026-12-18 10:15:00'),
(5, 3, 2, 'new_comment', 'New comment', 'Jason Tan commented on your gathering notice.', '2026-12-11 09:00:00', '2026-12-10 18:20:00'),
(6, 3, 2, 'new_comment', 'New comment', 'Kavitha Raj commented on your gathering notice.', '2026-12-11 09:55:00', '2026-12-11 09:05:00'),
(7, 7, 7, 'new_notice', 'Fee reminder', 'Quarterly maintenance fee due', NULL, '2026-12-15 09:00:00'),
(8, 8, 7, 'new_notice', 'Fee reminder', 'Quarterly maintenance fee due', NULL, '2026-12-15 09:00:00'),
(9, 2, 9, 'new_comment', 'Comment awaiting review', 'Jason Tan commented on the garden day notice.', NULL, '2026-12-20 09:00:00'),
(10, 2, 9, 'new_comment', 'Comment awaiting review', 'Kavitha Raj commented on the garden day notice.', NULL, '2026-12-20 13:30:00'),
(11, 8, 11, 'new_notice', 'New notice', 'Lift servicing in Block B', NULL, '2026-12-20 11:00:00'),
(12, 9, 11, 'new_notice', 'New notice', 'Lift servicing in Block B', NULL, '2026-12-20 11:00:00'),
(13, 1, NULL, 'account', 'New registration', 'Marcus Lee has registered and is awaiting approval.', NULL, '2026-09-11 09:00:00'),
(14, 4, NULL, 'account', 'Welcome', 'Your resident account is ready to use.', '2026-09-04 10:00:00', '2026-09-04 09:00:00');

INSERT INTO settings (id, setting_key, setting_value, value_type, description, updated_by, updated_at) VALUES
(1, 'site_name', 'Community Notice Board', 'string', 'Name shown in the header', 1, '2026-09-15 10:00:00'),
(2, 'contact_email', 'office@example.com', 'string', 'Management office email', 1, '2026-09-15 10:00:00'),
(3, 'contact_phone', '03-0000 0000', 'string', 'Management office phone', 1, '2026-09-15 10:00:00'),
(4, 'notices_per_page', '9', 'int', 'Notices shown on each page', 1, '2026-09-15 10:00:00'),
(5, 'allow_registration', '1', 'bool', 'Allow public registration', 1, '2026-09-15 10:00:00'),
(6, 'require_user_approval', '0', 'bool', 'New residents need admin approval', 1, '2026-09-15 10:00:00'),
(7, 'comment_moderation', '0', 'bool', 'Hold new comments for review', 1, '2026-09-15 10:00:00'),
(8, 'max_upload_mb', '5', 'int', 'Maximum attachment size in MB', 1, '2026-09-15 10:00:00'),
(9, 'allowed_file_types', 'pdf,jpg,jpeg,png', 'string', 'Permitted attachment extensions', 1, '2026-09-15 10:00:00'),
(10, 'footer_text', 'Keeping our community informed.', 'string', 'Footer message', 1, '2026-09-15 10:00:00');

INSERT INTO audit_logs (id, user_id, action, entity_type, entity_id, description, ip_address, created_at) VALUES
(1, 3, 'notice.create', 'notice', 12, 'Created Merdeka Day celebration recap', '127.0.0.1', '2026-09-02 10:00:00'),
(2, 1, 'auth.login', 'user', 1, 'Administrator signed in', '127.0.0.1', '2026-09-15 09:55:00'),
(3, 1, 'category.create', 'category', 1, 'Created category Announcements', '127.0.0.1', '2026-09-15 10:00:00'),
(4, 1, 'settings.update', 'setting', 1, 'Updated site name', '127.0.0.1', '2026-09-15 10:00:00'),
(5, 2, 'notice.create', 'notice', 3, 'Published visitor registration notice', '127.0.0.1', '2026-11-02 08:00:00'),
(6, 2, 'notice.create', 'notice', 5, 'Published dengue reminder', '127.0.0.1', '2026-11-20 09:30:00'),
(7, 2, 'comment.hide', 'comment', 13, 'Hid an advertising comment', '127.0.0.1', '2026-11-22 09:00:00'),
(8, 1, 'user.suspend', 'user', 12, 'Suspended account for advertising', '127.0.0.1', '2026-11-22 09:30:00'),
(9, 3, 'notice.create', 'notice', 4, 'Published pool closure', '127.0.0.1', '2026-12-08 12:00:00'),
(10, 3, 'notice.create', 'notice', 2, 'Published New Year gathering', '127.0.0.1', '2026-12-10 10:00:00'),
(11, 2, 'notice.create', 'notice', 1, 'Published water interruption', '127.0.0.1', '2026-12-18 09:00:00'),
(12, 4, 'auth.login', 'user', 4, 'Resident signed in', '127.0.0.1', '2026-12-18 10:00:00'),
(13, NULL, 'auth.login_failed', NULL, NULL, 'Failed sign in for unknown email', '127.0.0.1', '2026-12-19 02:14:00'),
(14, 2, 'notice.create', 'notice', 11, 'Published lift servicing notice', '127.0.0.1', '2026-12-20 11:00:00');

COMMIT;
