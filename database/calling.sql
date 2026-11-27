-- Import once into the existing D-Chat database to enable voice calls.
-- Do not run this file if the voice_calls tables already exist.

CREATE TABLE `voice_calls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned NOT NULL,
  `caller_id` bigint unsigned NOT NULL,
  `callee_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ringing',
  `offer_sdp` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `answer_sdp` longtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `caller_connection_state` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'connecting',
  `callee_connection_state` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'connecting',
  `caller_muted` tinyint(1) NOT NULL DEFAULT 0,
  `callee_muted` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `voice_calls_callee_id_status_expires_at_index` (`callee_id`,`status`,`expires_at`),
  KEY `voice_calls_caller_id_status_index` (`caller_id`,`status`),
  CONSTRAINT `voice_calls_conversation_id_foreign`
    FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `voice_calls_caller_id_foreign`
    FOREIGN KEY (`caller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `voice_calls_callee_id_foreign`
    FOREIGN KEY (`callee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `voice_call_ice_candidates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `voice_call_id` bigint unsigned NOT NULL,
  `sender_id` bigint unsigned NOT NULL,
  `candidate` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `voice_call_ice_candidates_voice_call_id_id_index` (`voice_call_id`,`id`),
  CONSTRAINT `voice_call_ice_candidates_voice_call_id_foreign`
    FOREIGN KEY (`voice_call_id`) REFERENCES `voice_calls` (`id`) ON DELETE CASCADE,
  CONSTRAINT `voice_call_ice_candidates_sender_id_foreign`
    FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
