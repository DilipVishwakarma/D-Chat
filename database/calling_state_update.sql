-- Run once on existing D-Chat databases before deploying the connection-state controller.
-- Do not run this if these columns already exist.

ALTER TABLE `voice_calls`
  ADD COLUMN `caller_connection_state` varchar(20) NOT NULL DEFAULT 'connecting',
  ADD COLUMN `callee_connection_state` varchar(20) NOT NULL DEFAULT 'connecting',
  ADD COLUMN `caller_muted` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN `callee_muted` tinyint(1) NOT NULL DEFAULT 0;
