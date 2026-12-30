-- Azure SQL, after migrations 03 and 05. No existing accounts or roles are changed.
SET XACT_ABORT ON;
BEGIN TRANSACTION;
IF OBJECT_ID(N'dbo.reader_activity', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.reader_activity (
        id BIGINT IDENTITY PRIMARY KEY,
        customer_id INT NOT NULL REFERENCES dbo.customer_accounts(id) ON DELETE CASCADE,
        event_name VARCHAR(32) NOT NULL CHECK (event_name IN
            ('signed_in','signed_out','mfa_enabled','mfa_disabled','google_linked','export_created')),
        occurred_at DATETIME2 NOT NULL DEFAULT SYSUTCDATETIME()
    );
    CREATE INDEX IX_reader_activity_recent ON dbo.reader_activity(customer_id, id DESC);
END;
COMMIT;
SELECT OBJECT_ID(N'dbo.reader_activity', N'U') AS reader_activity_table_id;
