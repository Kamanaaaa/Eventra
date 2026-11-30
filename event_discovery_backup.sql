-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 26, 2026 at 07:41 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `event_discovery`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `event_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `payment_status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `booking_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `event_id`, `quantity`, `total_amount`, `payment_status`, `payment_method`, `transaction_id`, `booking_date`) VALUES
(1, 2, 3, 1, 38.50, 'completed', 'stripe', 'TXN17771177043810', '2026-04-25 11:48:24'),
(2, 2, 3, 1, 38.50, 'completed', 'stripe', 'TXN17771177399410', '2026-04-25 11:48:59'),
(3, 2, 3, 1, 38.50, 'completed', 'card', 'TXN17771177546658', '2026-04-25 11:49:14'),
(4, 2, 3, 1, 38.50, 'completed', 'card', 'TXN17771186601547', '2026-04-25 12:04:20'),
(5, 2, 3, 1, 38.50, 'completed', 'card', 'TXN17771193413214', '2026-04-25 12:15:41'),
(6, 3, 12, 1, 164.99, 'completed', 'card', 'TXN17771809079059', '2026-04-26 05:21:47');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `icon` varchar(100) DEFAULT 'fas fa-star'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `icon`) VALUES
(1, 'Music', 'fas fa-music'),
(2, 'Sports', 'fas fa-football-ball'),
(3, 'Comedy', 'fas fa-laugh'),
(4, 'Workshop', 'fas fa-chalkboard-teacher'),
(5, 'Conference', 'fas fa-users'),
(6, 'Arts', 'fas fa-palette'),
(7, 'Food & Drink', 'fas fa-utensils'),
(8, 'Festival', 'fas fa-flag');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `venue` varchar(200) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `time` time DEFAULT NULL,
  `organizer_id` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `total_tickets` int(11) DEFAULT NULL,
  `available_tickets` int(11) DEFAULT NULL,
  `featured` tinyint(1) DEFAULT 0,
  `status` enum('upcoming','ongoing','completed','cancelled') DEFAULT 'upcoming',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `description`, `category`, `image`, `venue`, `address`, `city`, `date`, `time`, `organizer_id`, `price`, `total_tickets`, `available_tickets`, `featured`, `status`, `created_at`) VALUES
(1, 'Summer Music Festival 2024', 'The biggest music festival of the year featuring top artists from around the world. Experience unforgettable performances across multiple stages.', 'Music', 'assets/images/event1.jpg', 'Central Park Arena', '123 Park Avenue', 'New York', '2024-07-15', '18:00:00', 1, 89.99, 5000, 4850, 1, 'upcoming', '2026-04-24 12:56:58'),
(2, 'Tech Conference 2024', 'Join industry leaders and innovators for three days of cutting-edge technology discussions, workshops, and networking opportunities.', 'Conference', 'assets/images/event2.jpg', 'Convention Center', '456 Tech Street', 'San Francisco', '2024-06-20', '09:00:00', 1, 299.00, 1000, 750, 1, 'upcoming', '2026-04-24 12:56:58'),
(3, 'Stand-Up Comedy Night', 'Laugh out loud with the best comedians in town! A night full of humor, wit, and entertainment guaranteed to lift your spirits.', 'Comedy', 'assets/images/event3.jpg', 'Comedy Club Downtown', '789 Laugh Lane', 'Los Angeles', '2024-05-25', '20:00:00', 1, 35.00, 300, 245, 1, 'upcoming', '2026-04-24 12:56:58'),
(4, 'Food & Wine Festival', 'Indulge in gourmet cuisine and fine wines from local and international chefs. Cooking demonstrations, tastings, and culinary workshops.', 'Food & Drink', 'assets/images/event4.jpg', 'Riverside Plaza', '321 Culinary Court', 'Chicago', '2024-08-10', '12:00:00', 1, 75.00, 2000, 1800, 1, 'upcoming', '2026-04-24 12:56:58'),
(5, 'Marathon Championship', 'Annual city marathon with professional and amateur categories. Run through scenic routes and challenge yourself in this prestigious event.', 'Sports', 'assets/images/event5.jpg', 'City Stadium', '555 Sports Drive', 'Boston', '2024-09-05', '07:00:00', 1, 50.00, 10000, 8500, 1, 'upcoming', '2026-04-24 12:56:58'),
(6, 'Digital Marketing Workshop', 'Learn the latest digital marketing strategies from industry experts. Hands-on sessions covering SEO, social media, and content marketing.', 'Workshop', 'assets/images/event6.jpg', 'Business Hub', '888 Market Street', 'Austin', '2024-06-15', '10:00:00', 1, 149.00, 150, 120, 1, 'upcoming', '2026-04-24 12:56:58'),
(7, 'Art Exhibition Gala', 'Explore contemporary art from emerging and established artists. Gallery opening with live music, drinks, and networking.', 'Arts', 'assets/images/event7.jpg', 'Modern Art Gallery', '999 Canvas Road', 'Miami', '2024-07-01', '19:00:00', 1, 25.00, 500, 450, 0, 'upcoming', '2026-04-24 12:56:58'),
(8, 'Jazz Night Under Stars', 'Enjoy smooth jazz performances in an intimate outdoor setting. World-class musicians in a magical atmosphere.', 'Music', 'assets/images/event8.jpg', 'Rooftop Lounge', '111 Jazz Avenue', 'New Orleans', '2024-06-30', '20:30:00', 1, 45.00, 200, 180, 0, 'upcoming', '2026-04-24 12:56:58'),
(9, 'Startup Pitch Competition', 'Watch innovative startups pitch their ideas to top investors. Network with entrepreneurs and venture capitalists.', 'Conference', 'assets/images/event9.jpg', 'Innovation Center', '222 Venture Blvd', 'Seattle', '2024-07-20', '14:00:00', 1, 0.00, 400, 350, 0, 'upcoming', '2026-04-24 12:56:58'),
(10, 'Halloween Costume Party', 'The spookiest party of the year! Costume contest, DJ, themed cocktails, and prizes for best dressed.', 'Festival', 'assets/images/event10.jpg', 'Grand Ballroom', '333 Party Place', 'Las Vegas', '2024-10-31', '21:00:00', 1, 60.00, 800, 700, 1, 'upcoming', '2026-04-24 12:56:58'),
(12, 'Mardi Trek', '5 days Mardi Trekking', 'Sports', 'uploads/event_1777125258_4880.jpg', 'Kathmandu', 'BG Mall', 'Kathma\\ndu', '2026-05-09', '06:00:00', 1, 149.99, 19, 18, 1, 'upcoming', '2026-04-25 13:54:18');

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `event_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `favorites`
--

INSERT INTO `favorites` (`id`, `user_id`, `event_id`, `created_at`) VALUES
(1, 2, 3, '2026-04-24 18:36:22');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `event_id` int(11) DEFAULT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('user','organizer','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `role`, `created_at`) VALUES
(1, 'admin', 'admin@eventhub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', NULL, 'admin', '2026-04-24 12:56:58'),
(2, 'kamana', 'kamana@gmail.com', '$2y$10$Rl51OizpG7bBd6xL.vg3hOBM3cx9yA42AbV4ePoqQ8.4Y0DBFaJU.', 'kamana shrestha', '9812344331', 'user', '2026-04-24 18:19:56'),
(3, 'Daya', 'daya@gmail.com', '$2y$10$UBLsy.dim2RI21zLMdTkiO9IZyJw/oXhifynDYUMnhdQJCzi5.Dni', 'Daya Cid', '9749832341', 'user', '2026-04-26 05:15:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bookings_user` (`user_id`),
  ADD KEY `idx_bookings_event` (`event_id`),
  ADD KEY `idx_bookings_status` (`payment_status`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `organizer_id` (`organizer_id`),
  ADD KEY `idx_events_date` (`date`),
  ADD KEY `idx_events_status` (`status`),
  ADD KEY `idx_events_category` (`category`),
  ADD KEY `idx_events_city` (`city`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_favorite` (`user_id`,`event_id`),
  ADD KEY `idx_favorites_user` (`user_id`),
  ADD KEY `idx_favorites_event` (`event_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`organizer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
