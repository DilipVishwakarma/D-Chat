-- Run once in phpMyAdmin against the existing D-Chat database.
-- Do not run this if the messages.image_path column already exists.

ALTER TABLE `messages`
  ADD COLUMN `image_path` varchar(255) NULL AFTER `body`;
