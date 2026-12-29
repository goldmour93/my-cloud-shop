# Individual administrator rollout

## Before merge

1. Confirm the intended reader can sign in with password or Google plus their **Starbound Books** authenticator. Do not submit credentials through a flagged site. Preserve MFA_ENCRYPTION_KEY. Check Azure SQL backup availability.
2. In the callumitaly Query editor run [05_admin_security.sql](../db/05_admin_security.sql) after migration 03. Rerunning it preserves grants and data. Inspect the returned customer_accounts ID and email privately. Do not use legacy shopusers. Do not grant by email alone, because the demo allows unverified local email registration. Verify the actual account with the owner.
3. As database operator, replace both placeholders locally and run this separate query. The default values deliberately fail. Do not commit the filled query. The app requires SELECT on shop_administrators, read/write recovery records and INSERT/SELECT on admin_audit. Reserve role changes for the operator and use a least-privilege application database user.

```sql
SET XACT_ABORT ON;
DECLARE @id int = 0, @email nvarchar(254) = N'';
BEGIN TRANSACTION;
IF @id <= 0 OR @email = N'' OR NOT EXISTS (
    SELECT 1 FROM dbo.customer_accounts WITH (UPDLOCK,HOLDLOCK)
    WHERE id=@id AND email=@email AND mfa_enabled=1 AND mfa_secret IS NOT NULL
      AND (locked_until IS NULL OR locked_until<=SYSUTCDATETIME()))
    THROW 50001, 'Check the account ID, email and MFA enrolment.', 1;
IF NOT EXISTS (SELECT 1 FROM dbo.shop_administrators WHERE customer_id=@id)
BEGIN
    INSERT INTO dbo.shop_administrators(customer_id) VALUES(@id);
    INSERT INTO dbo.admin_audit(actor_id,event_name,target_id) VALUES(0,'operator_grant',@id);
END;
COMMIT;
SELECT customer_id,granted_at FROM dbo.shop_administrators WHERE customer_id=@id;
```

4. Confirm a row was returned before merging. The old application continues using its existing configuration until deployment. Do not remove the old setting until cutover succeeds. The new code ignores it.

## After deployment

- Sign out and back in with the chosen identity and authenticator. Open Book admin → Recovery codes. Use a fresh code and store the eight codes privately offline. Rotation invalidates the old list.
- Test inventory changes on a fictional product and order transitions on a demo order. Check Activity log for the matching actor, target and UTC time. Operator actions use actor 0.
- Check a guest is redirected and an ordinary reader receives 403 on admin.php, admin_orders.php, admin_audit.php and admin_recovery.php. Verify an admin cannot disable MFA. After 15 minutes without admin requests the next request signs the administrator out. Background order polling does not extend access.
- Lost phone: after primary sign-in, choose the recovery link at the authenticator prompt. Use one unused code plus the new device's TOTP. Sign back in with the replacement device, then rotate your codes. Test replay rejection using a disposable admin account. If locked out without codes, a database operator must verify identity and grant a separately enrolled replacement account. Never disable MFA to bypass the check.
- To revoke access, use the following as database operator after replacing 0. This deletes only the grant and its recovery codes. Existing admin proof fails at the next protected request. A new grant requires a fresh sign-in.

```sql
SET XACT_ABORT ON;
DECLARE @id int = 0;
BEGIN TRANSACTION;
DELETE FROM dbo.shop_administrators WHERE customer_id=@id AND @id>0;
IF @@ROWCOUNT=1 INSERT INTO dbo.admin_audit(actor_id,event_name,target_id) VALUES(0,'operator_revoke',@id);
COMMIT;
```

After verification remove ADMIN_PASSWORD_HASH from App Service. For rollback keep the additive tables, restrict public access to the admin endpoints and revert the deployment through GitHub. The previous version uses a shared password, so review the setting and invalidate old sessions before any rollback.
