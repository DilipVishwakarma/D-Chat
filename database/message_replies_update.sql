-- Run once on existing D-Chat databases before deploying reply support.
-- Do not run this if the reply_to_message_id column already exists.

ALTER TABLE `messages`
  ADD COLUMN `reply_to_message_id` bigint unsigned DEFAULT NULL,
  ADD KEY `messages_reply_to_message_id_foreign` (`reply_to_message_id`),
  ADD CONSTRAINT `messages_reply_to_message_id_foreign`
    FOREIGN KEY (`reply_to_message_id`) REFERENCES `messages` (`id`) ON DELETE SET NULL;
