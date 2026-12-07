-- Apply once to existing databases created before the task board migration.
ALTER TABLE Tasks ADD COLUMN is_in_progress BOOLEAN NOT NULL DEFAULT FALSE;
