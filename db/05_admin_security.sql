-- Azure SQL: run after 03_customer_features.sql. Grants no roles by default.
SET XACT_ABORT ON;
BEGIN TRANSACTION;
IF OBJECT_ID(N'dbo.shop_administrators', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.shop_administrators (
        customer_id INT PRIMARY KEY REFERENCES dbo.customer_accounts(id),
        grant_id UNIQUEIDENTIFIER NOT NULL UNIQUE DEFAULT NEWID(),
        granted_at DATETIME2 NOT NULL DEFAULT SYSUTCDATETIME()
    );
END;
IF OBJECT_ID(N'dbo.admin_recovery', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.admin_recovery (
        customer_id INT NOT NULL REFERENCES dbo.shop_administrators(customer_id) ON DELETE CASCADE,
        code_digest CHAR(64) NOT NULL,
        PRIMARY KEY (customer_id, code_digest)
    );
END;
IF OBJECT_ID(N'dbo.admin_audit', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.admin_audit (
        id BIGINT IDENTITY PRIMARY KEY,
        actor_id INT NOT NULL,
        event_name VARCHAR(48) NOT NULL,
        target_id INT NULL,
        occurred_at DATETIME2 NOT NULL DEFAULT SYSUTCDATETIME()
    );
END;
COMMIT;
SELECT id, name, email, mfa_enabled FROM dbo.customer_accounts ORDER BY id;
