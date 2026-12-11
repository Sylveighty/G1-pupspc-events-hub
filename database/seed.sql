-- PUPSPC Events Hub: demo data
--
-- Import AFTER schema.sql. Every person, student number and email below is fictional.
-- Event dates are relative to the day you import, so "upcoming" events stay upcoming.
--
-- Demo logins (passwords are stored only as password_hash() output):
--   admin@explicit.test        Admin@12345     super admin
--   admin2@explicit.test       Admin@12345     super admin
--   arms.admin@explicit.test   OrgAdmin@12345  org admin of ARMS (used in Stage 13)
--   student1..5@explicit.test  Student@12345   students (student5 is deactivated)

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- Organizations
-- The group should replace full_name and description with the official details.
-- ARMS starts inactive so multi-org mode can be shown by switching it on.
-- ---------------------------------------------------------------------------
INSERT INTO organizations (id, acronym, full_name, slug, course_college, description, logo_path, is_active) VALUES
(1, 'EXPLICIT', 'EXPLICIT BSIT Student Organization', 'explicit', 'BSIT',
 'The student organization of the BSIT program. EXPLICIT runs seminars, workshops, competitions and outreach activities that help IT students build skills beyond the classroom.',
 NULL, 1),
(2, 'ARMS', 'ARMS Student Organization', 'arms', NULL,
 'Placeholder description for ARMS. Replace with the official organization details before activating.',
 NULL, 0),
(3, 'JPIA', 'Junior Philippine Institute of Accountants', 'jpia', NULL, NULL, NULL, 1),
(4, 'JPMAP', 'Junior People Management Association of the Philippines', 'jpmap', NULL, NULL, NULL, 1),
(5, 'GEMS', 'Guild of English Majors', 'gems', NULL, NULL, NULL, 1),
(6, 'JEMMA', 'Junior Executive Marketing Management Association', 'jemma', NULL, NULL, NULL, 1);

-- ---------------------------------------------------------------------------
-- Users
-- ---------------------------------------------------------------------------
INSERT INTO users (id, student_no, full_name, email, course_section, password_hash, role, is_active) VALUES
(1, '2021-90001-SP-0', 'Carmela Dizon',     'admin@explicit.test',      'BSIT 4-1',
 '$2y$10$Pt5wt23h3OsZ2eIo2mDYx.6u5GAPhzdulfsl3e4HcqZGKx56xP3ky', 'super_admin', 1),
(2, '2021-90002-SP-0', 'Rafael Mendoza',    'admin2@explicit.test',     'BSIT 4-2',
 '$2y$10$Pt5wt23h3OsZ2eIo2mDYx.6u5GAPhzdulfsl3e4HcqZGKx56xP3ky', 'super_admin', 1),
(3, '2022-90003-SP-0', 'Bianca Soriano',    'arms.admin@explicit.test', 'BSBA-MM 3-1',
 '$2y$10$6moV9/U23kApRNX5dC5NOexKakkVO5FnjbSw7Jnhkkj455VOJ0VUa', 'org_admin',   1),
(4, '2023-90004-SP-0', 'Joshua Ramirez',    'student1@explicit.test',   'BSIT 3-1',
 '$2y$10$2F.BUwEDBPmWIXrnizK3WeDURLM5mwAN4MT5wR5cNEj9C83HGAlO6', 'student',     1),
(5, '2024-90005-SP-0', 'Kristine Bautista', 'student2@explicit.test',   'BSIT 2-2',
 '$2y$10$2F.BUwEDBPmWIXrnizK3WeDURLM5mwAN4MT5wR5cNEj9C83HGAlO6', 'student',     1),
(6, '2024-90006-SP-0', 'Miguel Torres',     'student3@explicit.test',   'BSBA-HRM 2-1',
 '$2y$10$2F.BUwEDBPmWIXrnizK3WeDURLM5mwAN4MT5wR5cNEj9C83HGAlO6', 'student',     1),
(7, '2025-90007-SP-0', 'Angela Navarro',    'student4@explicit.test',   'BSEd-ENG 1-1',
 '$2y$10$2F.BUwEDBPmWIXrnizK3WeDURLM5mwAN4MT5wR5cNEj9C83HGAlO6', 'student',     1),
(8, '2022-90008-SP-0', 'Daniel Aquino',     'student5@explicit.test',   'BSIT 4-1',
 '$2y$10$2F.BUwEDBPmWIXrnizK3WeDURLM5mwAN4MT5wR5cNEj9C83HGAlO6', 'student',     0);

INSERT INTO org_admins (user_id, organization_id) VALUES
(3, 2);

-- ---------------------------------------------------------------------------
-- Categories and venues
-- ---------------------------------------------------------------------------
INSERT INTO categories (id, name) VALUES
(1, 'Seminar'),
(2, 'Workshop'),
(3, 'Sportsfest'),
(4, 'Outreach'),
(5, 'Competition');

INSERT INTO venues (id, name, location, max_capacity) VALUES
(1, 'Multi-Purpose Hall',     'Main Building, Ground Floor', 300),
(2, 'Computer Laboratory 1',  'IT Building, 2nd Floor',      40),
(3, 'Audio-Visual Room',      'Main Building, 3rd Floor',    120),
(4, 'Campus Open Grounds',    'Campus Quadrangle',           500);

-- ---------------------------------------------------------------------------
-- Events
--  1  published, upcoming, open
--  2  published, upcoming, nearly full (4 of 5 slots taken)
--  3  published, upcoming, registration deadline already passed
--  4  published, upcoming, requires approval
--  5  draft
--  6  cancelled
--  7  completed, with check-ins and certificates
--  8  completed, with check-ins and certificates
--  9  ARMS event, published but hidden while ARMS is inactive
-- ---------------------------------------------------------------------------
INSERT INTO events (id, organization_id, title, description, category_id, venue_id,
                    start_at, end_at, registration_deadline, capacity, requires_approval,
                    banner_path, status, created_by) VALUES
(1, 1, 'Intro to Web Development with PHP and MySQL',
 'A hands-on afternoon workshop for beginners. Build a small guestbook app with PHP and MySQL, learn how forms send data to the server, and see why prepared statements matter. Bring a laptop with XAMPP installed.',
 2, 2,
 TIMESTAMP(CURDATE() + INTERVAL 10 DAY, '13:00:00'), TIMESTAMP(CURDATE() + INTERVAL 10 DAY, '17:00:00'),
 TIMESTAMP(CURDATE() + INTERVAL 8 DAY, '23:59:00'), 35, 0, NULL, 'published', 1),

(2, 1, 'Cybersecurity Awareness Seminar',
 'Learn how phishing, weak passwords and public Wi-Fi put your accounts at risk, and the simple habits that keep you safe. Includes a live demo of common scams and a short quiz with prizes.',
 1, 3,
 TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '09:00:00'), TIMESTAMP(CURDATE() + INTERVAL 14 DAY, '12:00:00'),
 TIMESTAMP(CURDATE() + INTERVAL 12 DAY, '23:59:00'), 5, 0, NULL, 'published', 1),

(3, 1, 'UI/UX Design Fundamentals',
 'An introduction to user-centered design: user research, wireframing, and turning feedback into better screens. Participants redesign a sample mobile app screen in small groups.',
 2, 2,
 TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '13:00:00'), TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '16:00:00'),
 TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '23:59:00'), 30, 0, NULL, 'published', 2),

(4, 1, 'Code for the Community Hackathon',
 'A two-day hackathon where teams of three build a working prototype that solves a problem in the local community. Slots are limited, so officers review each registration before approving it.',
 5, 1,
 TIMESTAMP(CURDATE() + INTERVAL 21 DAY, '08:00:00'), TIMESTAMP(CURDATE() + INTERVAL 22 DAY, '17:00:00'),
 TIMESTAMP(CURDATE() + INTERVAL 15 DAY, '23:59:00'), 60, 1, NULL, 'published', 1),

(5, 1, 'Tech Career Talk: Life After BSIT',
 'Alumni working as developers, analysts and IT support specialists share how they found their first job and what they wish they had learned earlier. Open forum to follow.',
 1, 3,
 TIMESTAMP(CURDATE() + INTERVAL 30 DAY, '14:00:00'), TIMESTAMP(CURDATE() + INTERVAL 30 DAY, '17:00:00'),
 TIMESTAMP(CURDATE() + INTERVAL 28 DAY, '23:59:00'), 100, 0, NULL, 'draft', 2),

(6, 1, 'IT Week Fun Run',
 'A 3 km fun run around the campus to open IT Week. This event was cancelled because of the weather forecast and will be rescheduled.',
 3, 4,
 TIMESTAMP(CURDATE() + INTERVAL 7 DAY, '06:00:00'), TIMESTAMP(CURDATE() + INTERVAL 7 DAY, '09:00:00'),
 TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '23:59:00'), 200, 0, NULL, 'cancelled', 1),

(7, 1, 'Git and GitHub Crash Course',
 'Version control from zero: commits, branches, pull requests and resolving merge conflicts. Every participant pushed their first repository by the end of the session.',
 2, 2,
 TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '13:00:00'), TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '17:00:00'),
 TIMESTAMP(CURDATE() - INTERVAL 32 DAY, '23:59:00'), 40, 0, NULL, 'completed', 1),

(8, 1, 'Digital Literacy Outreach for Youth Volunteers',
 'EXPLICIT members taught basic computer skills, safe browsing and online privacy to youth volunteers from a partner community center.',
 4, 1,
 TIMESTAMP(CURDATE() - INTERVAL 60 DAY, '08:00:00'), TIMESTAMP(CURDATE() - INTERVAL 60 DAY, '12:00:00'),
 TIMESTAMP(CURDATE() - INTERVAL 63 DAY, '23:59:00'), 25, 0, NULL, 'completed', 2),

(9, 2, 'ARMS General Assembly',
 'Placeholder ARMS event used to demonstrate multi-organization mode. It stays hidden from the public site until ARMS is activated.',
 1, 3,
 TIMESTAMP(CURDATE() + INTERVAL 12 DAY, '13:00:00'), TIMESTAMP(CURDATE() + INTERVAL 12 DAY, '16:00:00'),
 TIMESTAMP(CURDATE() + INTERVAL 10 DAY, '23:59:00'), 100, 0, NULL, 'published', 3);

-- ---------------------------------------------------------------------------
-- Registrations (every status is represented; "attended" = checked_in_at set)
-- ---------------------------------------------------------------------------
INSERT INTO registrations (id, event_id, user_id, status, ticket_code, registered_at, checked_in_at) VALUES
-- Event 1: open workshop
(1,  1, 4, 'approved',  '2YYZUCT2HH', NOW() - INTERVAL 3 DAY, NULL),
(2,  1, 5, 'cancelled', '7AXR5PAW2L', NOW() - INTERVAL 4 DAY, NULL),
(3,  1, 6, 'approved',  '83UKFMP39U', NOW() - INTERVAL 2 DAY, NULL),
-- Event 2: nearly full (4 of 5)
(4,  2, 4, 'approved',  '88DXNMCV4C', NOW() - INTERVAL 5 DAY, NULL),
(5,  2, 5, 'approved',  '8JK9J75JLE', NOW() - INTERVAL 5 DAY, NULL),
(6,  2, 6, 'approved',  '9RLBBSKZYC', NOW() - INTERVAL 4 DAY, NULL),
(7,  2, 7, 'approved',  'A4GSJP3TLL', NOW() - INTERVAL 1 DAY, NULL),
-- Event 3: deadline passed
(8,  3, 4, 'approved',  'BUA6HU4UT3', NOW() - INTERVAL 6 DAY, NULL),
(9,  3, 7, 'approved',  'CA3M3A2FDP', NOW() - INTERVAL 7 DAY, NULL),
-- Event 4: requires approval
(10, 4, 4, 'pending',   'CCSKE29PW8', NOW() - INTERVAL 2 DAY, NULL),
(11, 4, 5, 'pending',   'DRAH3KNBMM', NOW() - INTERVAL 1 DAY, NULL),
(12, 4, 6, 'rejected',  'HLWBKNZVAR', NOW() - INTERVAL 3 DAY, NULL),
(13, 4, 7, 'approved',  'M8DZENUM89', NOW() - INTERVAL 3 DAY, NULL),
-- Event 6: cancelled event
(14, 6, 4, 'cancelled', 'NF77DC6KKK', NOW() - INTERVAL 8 DAY, NULL),
(15, 6, 5, 'cancelled', 'NPALJKCDNQ', NOW() - INTERVAL 8 DAY, NULL),
(16, 6, 6, 'cancelled', 'PBDXJKTBR2', NOW() - INTERVAL 7 DAY, NULL),
-- Event 7: completed (registration 19 was a no-show)
(17, 7, 4, 'approved',  'SDFD382AV2', NOW() - INTERVAL 38 DAY, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '13:05:00')),
(18, 7, 5, 'approved',  'USAGJX63EU', NOW() - INTERVAL 37 DAY, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '13:10:00')),
(19, 7, 6, 'approved',  'VYMQT75HQT', NOW() - INTERVAL 36 DAY, NULL),
(20, 7, 7, 'approved',  'VYUQQUQXCF', NOW() - INTERVAL 35 DAY, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '13:12:00')),
-- Event 8: completed
(21, 8, 4, 'approved',  'WFYFF3UYUL', NOW() - INTERVAL 70 DAY, TIMESTAMP(CURDATE() - INTERVAL 60 DAY, '08:05:00')),
(22, 8, 6, 'approved',  'YMP9A5QWYU', NOW() - INTERVAL 69 DAY, TIMESTAMP(CURDATE() - INTERVAL 60 DAY, '08:10:00')),
(23, 8, 8, 'approved',  'YRVE6K2NHQ', NOW() - INTERVAL 68 DAY, TIMESTAMP(CURDATE() - INTERVAL 60 DAY, '08:15:00'));

-- ---------------------------------------------------------------------------
-- Certificates (only for checked-in registrations)
-- ---------------------------------------------------------------------------
INSERT INTO certificates (id, registration_id, certificate_no, issued_at) VALUES
(1, 21, CONCAT('EXPLICIT-', YEAR(CURDATE() - INTERVAL 58 DAY), '-000001'), TIMESTAMP(CURDATE() - INTERVAL 58 DAY, '10:00:00')),
(2, 22, CONCAT('EXPLICIT-', YEAR(CURDATE() - INTERVAL 58 DAY), '-000002'), TIMESTAMP(CURDATE() - INTERVAL 58 DAY, '10:00:00')),
(3, 23, CONCAT('EXPLICIT-', YEAR(CURDATE() - INTERVAL 58 DAY), '-000003'), TIMESTAMP(CURDATE() - INTERVAL 58 DAY, '10:00:00')),
(4, 17, CONCAT('EXPLICIT-', YEAR(CURDATE() - INTERVAL 28 DAY), '-000004'), TIMESTAMP(CURDATE() - INTERVAL 28 DAY, '10:00:00')),
(5, 18, CONCAT('EXPLICIT-', YEAR(CURDATE() - INTERVAL 28 DAY), '-000005'), TIMESTAMP(CURDATE() - INTERVAL 28 DAY, '10:00:00')),
(6, 20, CONCAT('EXPLICIT-', YEAR(CURDATE() - INTERVAL 28 DAY), '-000006'), TIMESTAMP(CURDATE() - INTERVAL 28 DAY, '10:00:00'));

-- ---------------------------------------------------------------------------
-- Announcements (Section 5.9): one site-wide, one per org, one hidden.
-- The ARMS one appears once ARMS is switched on.
-- ---------------------------------------------------------------------------
INSERT INTO announcements (id, organization_id, title, body, is_visible, created_by, created_at) VALUES
(1, NULL, 'Welcome to the PUPSPC Events Hub',
 'Browse upcoming events, register with your student account and keep your QR tickets in one place. Certificates appear in My registrations after you attend.',
 1, 1, NOW() - INTERVAL 10 DAY),
(2, 1, 'Bring your laptop to the next workshop',
 'Participants of the next EXPLICIT hands-on workshop should bring a charged laptop. Power outlets in the lab are limited.',
 1, 1, NOW() - INTERVAL 2 DAY),
(3, 2, 'ARMS general assembly',
 'Placeholder announcement for ARMS. It is shown on the site once ARMS is active.',
 1, 3, NOW() - INTERVAL 1 DAY),
(4, 1, 'Draft: venue change notice',
 'Hidden example. Officers can prepare an announcement and show it later.',
 0, 1, NOW() - INTERVAL 1 DAY);
