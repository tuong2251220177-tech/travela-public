-- Travela schema only: no customer/account/payment rows
SET FOREIGN_KEY_CHECKS=0;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_account_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `userId` int(10) unsigned NOT NULL,
  `purpose` varchar(20) NOT NULL,
  `tokenHash` varchar(64) NOT NULL,
  `expiresAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_account_tokens_userid_purpose_unique` (`userId`,`purpose`),
  UNIQUE KEY `tbl_account_tokens_tokenhash_unique` (`tokenHash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_admin` (
  `adminid` int(15) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(50) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `createData` timestamp NULL DEFAULT current_timestamp(),
  `fullName` varchar(255) NOT NULL DEFAULT 'Admin',
  `address` varchar(255) DEFAULT NULL,
  `guideEnabled` tinyint(1) NOT NULL DEFAULT 1,
  `phone` varchar(20) DEFAULT NULL,
  `birthDate` varchar(10) DEFAULT NULL,
  `specialties` varchar(1000) DEFAULT NULL,
  `languages` varchar(1000) DEFAULT NULL,
  `qualifications` varchar(1000) DEFAULT NULL,
  `guideInactive` tinyint(1) NOT NULL DEFAULT 0,
  `role` varchar(20) NOT NULL DEFAULT 'guide',
  PRIMARY KEY (`adminid`),
  KEY `tbl_admin_role_index` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_admin_notification_reads` (
  `notificationId` bigint(20) unsigned NOT NULL,
  `adminUsername` varchar(100) NOT NULL,
  `readAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notificationId`,`adminUsername`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_admin_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bookingId` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tbl_admin_notifications_bookingid_index` (`bookingId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_assignment_resolution_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tour_id` bigint(20) unsigned NOT NULL,
  `groupNumber` int(10) unsigned NOT NULL,
  `actor` varchar(255) NOT NULL,
  `action` varchar(255) NOT NULL,
  `reason` text NOT NULL,
  `before_data` longtext NOT NULL,
  `after_data` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_attendance_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tour_id` bigint(20) unsigned NOT NULL,
  `groupNumber` int(10) unsigned NOT NULL,
  `bookingId` bigint(20) unsigned NOT NULL,
  `passengerNumber` int(10) unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `guide_id` bigint(20) unsigned NOT NULL,
  `actor` varchar(255) NOT NULL,
  `before_status` varchar(20) NOT NULL,
  `after_status` varchar(20) NOT NULL,
  `before_note` text DEFAULT NULL,
  `after_note` text DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `attendance_history_group_day` (`tour_id`,`groupNumber`,`attendance_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_booking` (
  `bookingId` int(11) NOT NULL AUTO_INCREMENT,
  `tourId` int(11) NOT NULL,
  `userId` int(11) NOT NULL,
  `bookingDate` datetime DEFAULT NULL,
  `numAdults` int(11) NOT NULL,
  `numChildren` int(11) NOT NULL,
  `totalPrice` double NOT NULL,
  `depositAmount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `depositDueAt` datetime DEFAULT NULL,
  `depositStatus` varchar(20) NOT NULL DEFAULT 'pending',
  `depositPaidAt` datetime DEFAULT NULL,
  `bookingStatus` varchar(255) NOT NULL,
  `specialRequestes` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `fullName` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phoneNumber` varchar(30) DEFAULT NULL,
  `requestKey` varchar(64) DEFAULT NULL,
  `transferReportedAt` timestamp NULL DEFAULT NULL,
  `cancelStatus` varchar(20) DEFAULT NULL,
  `cancelReason` text DEFAULT NULL,
  `cancelNote` text DEFAULT NULL,
  `cancelRequestedAt` timestamp NULL DEFAULT NULL,
  `cancelReviewedAt` timestamp NULL DEFAULT NULL,
  `refundStatus` varchar(20) DEFAULT NULL,
  `amountPaid` decimal(15,0) NOT NULL DEFAULT 0,
  `couponCode` varchar(40) DEFAULT NULL,
  `discountAmount` decimal(15,0) NOT NULL DEFAULT 0,
  `groupNumber` int(10) unsigned NOT NULL DEFAULT 1,
  `transportType` varchar(20) NOT NULL DEFAULT 'standard',
  `transportFee` bigint(20) unsigned NOT NULL DEFAULT 0,
  `transportOptionId` bigint(20) unsigned DEFAULT NULL,
  `transportName` varchar(100) DEFAULT NULL,
  `paymentPlan` varchar(10) NOT NULL DEFAULT 'deposit',
  PRIMARY KEY (`bookingId`),
  UNIQUE KEY `tbl_booking_requestkey_unique` (`requestKey`),
  KEY `booking_user_coupon` (`userId`,`couponCode`),
  KEY `booking_tour_group_status` (`tourId`,`groupNumber`,`bookingStatus`),
  KEY `tbl_booking_transportoptionid_index` (`transportOptionId`),
  CONSTRAINT `fk_booking_tour` FOREIGN KEY (`tourId`) REFERENCES `tbl_tours` (`tourId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_booking_audit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bookingId` bigint(20) unsigned NOT NULL,
  `actor` varchar(255) NOT NULL,
  `action` varchar(255) NOT NULL,
  `changes` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tbl_booking_audit_bookingid_index` (`bookingId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_booking_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `userId` bigint(20) unsigned NOT NULL,
  `bookingId` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `readAt` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tbl_booking_notifications_userid_readat_index` (`userId`,`readAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_booking_passengers` (
  `passengerId` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bookingId` bigint(20) unsigned NOT NULL,
  `passengerNumber` int(10) unsigned NOT NULL,
  `passengerType` varchar(20) DEFAULT NULL,
  `fullName` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phoneNumber` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `nationality` varchar(100) DEFAULT NULL,
  `preferredLanguage` varchar(100) DEFAULT NULL,
  `documentType` varchar(20) DEFAULT NULL,
  `documentNumber` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`passengerId`),
  KEY `tbl_booking_passengers_bookingid_passengernumber_index` (`bookingId`,`passengerNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_booking_refunds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bookingId` bigint(20) unsigned NOT NULL,
  `requestToken` char(36) NOT NULL,
  `amount` decimal(15,0) NOT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `referenceKey` varchar(64) DEFAULT NULL,
  `refundedAt` date NOT NULL,
  `actor` varchar(255) NOT NULL,
  `note` text NOT NULL,
  `legacyBackfill` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_booking_refunds_bookingid_unique` (`bookingId`),
  UNIQUE KEY `tbl_booking_refunds_requesttoken_unique` (`requestToken`),
  UNIQUE KEY `tbl_booking_refunds_referencekey_unique` (`referenceKey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_chat` (
  `chatId` int(11) NOT NULL AUTO_INCREMENT,
  `userId` int(11) NOT NULL,
  `adminId` int(11) NOT NULL,
  `messages` varchar(255) NOT NULL,
  `readStatus` enum('y','n') DEFAULT 'n' COMMENT 'y: yes n:no',
  `createDate` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ipAdess` varchar(50) NOT NULL,
  PRIMARY KEY (`chatId`),
  KEY `fk_chat_user` (`userId`),
  KEY `fk_chat_admin` (`adminId`),
  CONSTRAINT `fk_chat_admin` FOREIGN KEY (`adminId`) REFERENCES `tbl_admin` (`adminid`),
  CONSTRAINT `fk_chat_user` FOREIGN KEY (`userId`) REFERENCES `tbl_tours` (`tourId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_checkout` (
  `checkoutId` int(11) NOT NULL AUTO_INCREMENT,
  `bookingId` int(11) NOT NULL,
  `paymentMethod` varchar(255) NOT NULL,
  `paymentDate` timestamp NULL DEFAULT NULL,
  `amount` double NOT NULL,
  `paymentStatus` varchar(255) NOT NULL,
  `transactionId` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`checkoutId`),
  KEY `fk_checkout_booking` (`bookingId`),
  CONSTRAINT `fk_checkout_booking` FOREIGN KEY (`bookingId`) REFERENCES `tbl_booking` (`bookingId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_contact` (
  `contactId` int(11) NOT NULL AUTO_INCREMENT,
  `fullName` varchar(255) NOT NULL,
  `phoneNumber` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `isReply` varchar(1) NOT NULL DEFAULT 'n',
  `created_at` timestamp NULL DEFAULT NULL,
  `repliedAt` timestamp NULL DEFAULT NULL,
  `replyMessage` text DEFAULT NULL,
  `repliedBy` varchar(255) DEFAULT NULL,
  `replyEmail` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`contactId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_coupons` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `type` varchar(10) NOT NULL,
  `value` bigint(20) unsigned NOT NULL,
  `minTotal` bigint(20) unsigned NOT NULL DEFAULT 0,
  `maxDiscount` bigint(20) unsigned DEFAULT NULL,
  `usageLimit` int(10) unsigned NOT NULL,
  `usedCount` int(10) unsigned NOT NULL DEFAULT 0,
  `expiresAt` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `createdBy` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `isPublic` tinyint(1) NOT NULL DEFAULT 1,
  `perUserLimit` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_coupons_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_guide_assignment_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tour_id` bigint(20) unsigned NOT NULL,
  `groupNumber` int(10) unsigned NOT NULL,
  `old_guide_id` bigint(20) unsigned DEFAULT NULL,
  `guide_id` bigint(20) unsigned NOT NULL,
  `tour_title` varchar(255) NOT NULL,
  `actor` varchar(255) NOT NULL,
  `reason` text DEFAULT NULL,
  `before_data` text NOT NULL,
  `after_data` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tbl_guide_assignment_events_old_guide_id_index` (`old_guide_id`),
  KEY `tbl_guide_assignment_events_guide_id_index` (`guide_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_guide_assignments` (
  `assignment_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `guide_id` bigint(20) unsigned NOT NULL,
  `tour_id` bigint(20) unsigned NOT NULL,
  `meeting_point` varchar(255) DEFAULT NULL,
  `departure_date` date DEFAULT NULL,
  `tour_status` varchar(255) NOT NULL DEFAULT 'assigned',
  `incident_note` text DEFAULT NULL,
  `summary_report` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `groupNumber` int(10) unsigned NOT NULL DEFAULT 1,
  `meeting_time` time DEFAULT NULL,
  `contact_phone` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`assignment_id`),
  UNIQUE KEY `guide_tour_group_unique` (`guide_id`,`tour_id`,`groupNumber`),
  UNIQUE KEY `one_assignment_per_tour_group` (`tour_id`,`groupNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_guide_booking_status` (
  `status_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `guide_id` bigint(20) unsigned NOT NULL,
  `tour_id` bigint(20) unsigned NOT NULL,
  `booking_id` bigint(20) unsigned NOT NULL,
  `guest_status` varchar(255) NOT NULL DEFAULT 'present',
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`status_id`),
  UNIQUE KEY `tbl_guide_booking_status_guide_id_tour_id_booking_id_unique` (`guide_id`,`tour_id`,`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_guide_incidents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tour_id` bigint(20) unsigned NOT NULL,
  `groupNumber` int(10) unsigned NOT NULL,
  `guide_id` bigint(20) unsigned NOT NULL,
  `guide_name` varchar(255) NOT NULL,
  `tour_title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `note` text DEFAULT NULL,
  `occurred_at` datetime NOT NULL,
  `submission_key` char(36) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `version` int(10) unsigned NOT NULL DEFAULT 0,
  `admin_response` text DEFAULT NULL,
  `handled_by` varchar(255) DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_guide_incidents_submission_key_unique` (`submission_key`),
  KEY `tbl_guide_incidents_tour_id_groupnumber_index` (`tour_id`,`groupNumber`),
  KEY `tbl_guide_incidents_guide_id_created_at_index` (`guide_id`,`created_at`),
  KEY `tbl_guide_incidents_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_guide_passenger_attendance` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `guide_id` bigint(20) unsigned NOT NULL,
  `bookingId` bigint(20) unsigned NOT NULL,
  `passengerNumber` int(10) unsigned NOT NULL,
  `status` varchar(20) NOT NULL,
  `note` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `attendance_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `guide_passenger_day_unique` (`guide_id`,`bookingId`,`passengerNumber`,`attendance_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_images` (
  `imageId` int(11) NOT NULL AUTO_INCREMENT,
  `tourId` int(11) NOT NULL,
  `imageURL` varchar(255) NOT NULL,
  `description` varchar(255) NOT NULL,
  `uploadDate` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`imageId`),
  KEY `fk_image_tour` (`tourId`),
  CONSTRAINT `fk_image_tour` FOREIGN KEY (`tourId`) REFERENCES `tbl_tours` (`tourId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_incident_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `incident_id` bigint(20) unsigned NOT NULL,
  `actor` varchar(255) NOT NULL,
  `from_status` varchar(20) NOT NULL,
  `to_status` varchar(20) NOT NULL,
  `response` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tbl_incident_history_incident_id_index` (`incident_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_invoice` (
  `invoiceId` int(11) NOT NULL AUTO_INCREMENT,
  `bookingId` int(11) NOT NULL,
  `amount` double NOT NULL,
  `datelssued` date NOT NULL,
  `details` varchar(255) NOT NULL,
  PRIMARY KEY (`invoiceId`),
  KEY `fk_invoice_booking` (`bookingId`),
  CONSTRAINT `fk_invoice_booking` FOREIGN KEY (`bookingId`) REFERENCES `tbl_booking` (`bookingId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_passenger_profile_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bookingId` bigint(20) unsigned NOT NULL,
  `passengerNumber` int(10) unsigned NOT NULL,
  `userId` bigint(20) unsigned NOT NULL,
  `before_data` text NOT NULL,
  `after_data` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `passenger_profile_history_lookup` (`bookingId`,`passengerNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_payment_receipts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bookingId` bigint(20) unsigned NOT NULL,
  `requestToken` char(36) NOT NULL,
  `amount` decimal(15,0) NOT NULL,
  `method` varchar(30) NOT NULL,
  `staff` varchar(255) NOT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `note` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `isDemo` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_payment_receipts_requesttoken_unique` (`requestToken`),
  KEY `tbl_payment_receipts_bookingid_index` (`bookingId`),
  KEY `tbl_payment_receipts_isdemo_index` (`isDemo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_private_pickups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bookingId` bigint(20) unsigned NOT NULL,
  `address` varchar(500) NOT NULL,
  `guests` int(10) unsigned NOT NULL,
  `note` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `fee` bigint(20) unsigned DEFAULT NULL,
  `pickupAt` datetime DEFAULT NULL,
  `adminNote` text DEFAULT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 0,
  `quotedBy` varchar(255) DEFAULT NULL,
  `acceptedAt` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `contactPhone` varchar(30) DEFAULT NULL,
  `requestedAt` datetime DEFAULT NULL,
  `freeLocal` tinyint(1) NOT NULL DEFAULT 0,
  `distanceKm` decimal(6,2) DEFAULT NULL,
  `radiusKm` decimal(6,2) NOT NULL DEFAULT 5.00,
  `originPoint` varchar(500) DEFAULT NULL,
  `mapUrl` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_private_pickups_bookingid_unique` (`bookingId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_private_tour_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `userId` int(10) unsigned NOT NULL,
  `tourId` int(10) unsigned NOT NULL,
  `requestKey` varchar(64) NOT NULL,
  `tourTitle` varchar(255) NOT NULL,
  `fullName` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phoneNumber` varchar(30) NOT NULL,
  `address` varchar(255) NOT NULL,
  `numAdults` int(10) unsigned NOT NULL,
  `numChildren` int(10) unsigned NOT NULL,
  `requestedDate` date NOT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `revision` int(10) unsigned NOT NULL DEFAULT 0,
  `quoteTotal` bigint(20) unsigned DEFAULT NULL,
  `startDate` datetime DEFAULT NULL,
  `endDate` datetime DEFAULT NULL,
  `expiresAt` datetime DEFAULT NULL,
  `quoteNotes` text DEFAULT NULL,
  `snapshot` longtext DEFAULT NULL,
  `bookingId` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_private_tour_requests_requestkey_unique` (`requestKey`),
  UNIQUE KEY `tbl_private_tour_requests_bookingid_unique` (`bookingId`),
  KEY `tbl_private_tour_requests_userid_index` (`userId`),
  KEY `tbl_private_tour_requests_tourid_index` (`tourId`),
  KEY `tbl_private_tour_requests_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_promotion` (
  `promotionId` int(11) NOT NULL AUTO_INCREMENT,
  `description` varchar(255) NOT NULL,
  `discount` double NOT NULL,
  `starDate` date NOT NULL,
  `endDate` date NOT NULL,
  `quantity` int(11) NOT NULL,
  PRIMARY KEY (`promotionId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_reviews` (
  `reviewsId` int(11) NOT NULL AUTO_INCREMENT,
  `tourId` int(11) NOT NULL,
  `userId` int(11) NOT NULL,
  `rating` float NOT NULL,
  `comment` varchar(255) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`reviewsId`),
  KEY `fk_reviews_user` (`userId`),
  KEY `fk_reviews_tour` (`tourId`),
  CONSTRAINT `fk_reviews_tour` FOREIGN KEY (`tourId`) REFERENCES `tbl_tours` (`tourId`),
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`userId`) REFERENCES `tbl_users` (`userId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_sepay_allocations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transactionId` char(36) NOT NULL,
  `bookingId` bigint(20) unsigned NOT NULL,
  `receiptId` bigint(20) unsigned DEFAULT NULL,
  `appliedAmount` decimal(15,0) NOT NULL,
  `excessAmount` decimal(15,0) NOT NULL,
  `actor` varchar(255) NOT NULL,
  `note` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `excessResolvedAt` timestamp NULL DEFAULT NULL,
  `excessResolvedBy` varchar(255) DEFAULT NULL,
  `excessResolutionNote` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_sepay_allocations_transactionid_unique` (`transactionId`),
  UNIQUE KEY `tbl_sepay_allocations_receiptid_unique` (`receiptId`),
  KEY `tbl_sepay_allocations_bookingid_index` (`bookingId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_sepay_sync` (
  `bankAccountId` char(36) NOT NULL,
  `syncedThrough` datetime DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`bankAccountId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_sepay_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transactionId` char(36) NOT NULL,
  `bankAccountId` char(36) NOT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `referenceKey` varchar(64) DEFAULT NULL,
  `accountNumber` varchar(50) NOT NULL,
  `bookingId` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(15,0) NOT NULL,
  `content` text NOT NULL,
  `transactionAt` datetime NOT NULL,
  `status` varchar(20) NOT NULL,
  `reason` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_sepay_transactions_transactionid_unique` (`transactionId`),
  UNIQUE KEY `tbl_sepay_transactions_referencekey_unique` (`referenceKey`),
  KEY `tbl_sepay_transactions_bookingid_index` (`bookingId`),
  KEY `tbl_sepay_transactions_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_temp_images` (
  `imageTempId` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tourId` bigint(20) unsigned NOT NULL,
  `imageTempURL` varchar(255) NOT NULL,
  PRIMARY KEY (`imageTempId`),
  UNIQUE KEY `tbl_temp_images_imagetempurl_unique` (`imageTempURL`),
  KEY `tbl_temp_images_tourid_index` (`tourId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_timeline` (
  `timelineId` int(11) NOT NULL AUTO_INCREMENT,
  `tourId` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  PRIMARY KEY (`timelineId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_tour_transport_options` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tourId` int(10) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `surcharge` bigint(20) unsigned NOT NULL DEFAULT 0,
  `chargeUnit` varchar(20) NOT NULL DEFAULT 'person',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `imagePath` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_tour_transport_options_tourid_index` (`tourId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_tours` (
  `tourId` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `images` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `priceAdult` double NOT NULL,
  `priceChild` double NOT NULL,
  `duration` varchar(255) NOT NULL,
  `time` varchar(255) DEFAULT NULL,
  `destination` varchar(255) NOT NULL,
  `domain` varchar(10) DEFAULT NULL,
  `availability` int(11) NOT NULL,
  `itinerary` varchar(255) NOT NULL,
  `reviews` varchar(255) DEFAULT NULL,
  `startDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `endDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `minGuests` int(10) unsigned NOT NULL DEFAULT 5,
  `maxGuests` int(10) unsigned NOT NULL DEFAULT 30,
  `limousineFee` int(10) unsigned DEFAULT NULL,
  `limousineCapacity` int(10) unsigned DEFAULT NULL,
  `privateRequestId` bigint(20) unsigned DEFAULT NULL,
  `pickupPoint` varchar(255) DEFAULT NULL,
  `coverImage` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`tourId`),
  UNIQUE KEY `tbl_tours_privaterequestid_unique` (`privateRequestId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tbl_transfer_ocr_reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `proofId` bigint(20) unsigned NOT NULL,
  `bookingId` bigint(20) unsigned NOT NULL,
  `status` varchar(255) NOT NULL,
  `reason` text NOT NULL,
  `transactionKey` varchar(64) DEFAULT NULL,
  `imageHash` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `details` text DEFAULT NULL,
  `reviewedBy` varchar(255) DEFAULT NULL,
  `reviewedAt` timestamp NULL DEFAULT NULL,
  `reviewNote` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_transfer_ocr_reviews_proofid_unique` (`proofId`),
  UNIQUE KEY `tbl_transfer_ocr_reviews_transactionkey_unique` (`transactionKey`),
  UNIQUE KEY `tbl_transfer_ocr_reviews_imagehash_unique` (`imageHash`),
  KEY `tbl_transfer_ocr_reviews_bookingid_index` (`bookingId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_transfer_proofs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bookingId` bigint(20) unsigned NOT NULL,
  `path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `isCorrection` tinyint(1) NOT NULL DEFAULT 0,
  `correctionStatus` varchar(255) DEFAULT NULL,
  `correctionNote` text DEFAULT NULL,
  `correctionReviewer` varchar(255) DEFAULT NULL,
  `correctionReviewedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_transfer_proofs_bookingid_index` (`bookingId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_users` (
  `userId` int(11) NOT NULL AUTO_INCREMENT,
  `userName` varchar(50) NOT NULL,
  `passWord` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phoneNumber` varchar(15) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `ipAdess` varchar(50) DEFAULT NULL,
  `isActive` enum('y','n') NOT NULL DEFAULT 'n' COMMENT 'y: yes \r\nn: no\r\n',
  `status` enum('d','b') DEFAULT NULL COMMENT 'd: deleted \r\nb: baned',
  `createdDate` date NOT NULL,
  `updatedDate` date NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `emailVerifiedAt` timestamp NULL DEFAULT NULL,
  `requiresEmailVerification` tinyint(1) NOT NULL DEFAULT 0,
  `fullName` varchar(100) DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`userId`),
  UNIQUE KEY `users_registration_email_unique` (`email`),
  UNIQUE KEY `tbl_users_google_id_unique` (`google_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tlb_history` (
  `historyId` int(10) NOT NULL AUTO_INCREMENT,
  `userId` int(11) NOT NULL,
  `tourId` int(11) NOT NULL,
  `actionType` varchar(255) NOT NULL,
  `timestamp` int(11) NOT NULL,
  PRIMARY KEY (`historyId`),
  KEY `fk_history_user` (`userId`),
  KEY `fk_history_tour` (`tourId`),
  CONSTRAINT `fk_history_tour` FOREIGN KEY (`tourId`) REFERENCES `tbl_tours` (`tourId`),
  CONSTRAINT `fk_history_user` FOREIGN KEY (`userId`) REFERENCES `tbl_users` (`userId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
