# Reader privacy rollout

Apply db/06_customer_privacy.sql after 03 and 05 in callumitaly. Confirm a non-null table ID and rerun to check idempotence. The application needs SELECT, INSERT and DELETE on reader_activity and permission to update linked orders and tracking notes and delete its customer and payment records. Use a scoped database principal. Leaving out 06 makes the centre unavailable. Activity logging is best effort so a logging failure does not lock readers out.

Use a disposable test database and fictional readers for the tests below. Avoid credentials on a flagged deployment. Do not delete a real reader or an administrator to demonstrate this feature.

1. Run php tests/customer_features_test.php with pdo_sqlite enabled and sqlsrv disabled to include the two-reader SQLite fixture. Verify that the fixture reports a pass. It translates SQL Server syntax and cannot verify Azure locking or permissions. Check guests are sent to sign-in on privacy_center.php and bad POST tokens receive 403.
2. Give two disposable readers different wishlist items and orders. Include a declined attempt, a tracking note and a basket. In My account → Privacy centre, sign in again. Check both password and Google flows separately, including MFA for enrolled readers. Google uses its account chooser and can reuse an existing provider session. The app does not force Google password entry.
3. Download JSON. Confirm only the intended reader and current session basket appear. Check order lines and notes, and absence of public tokens, Google subject, hashes, seeds, session keys and recovery data. Refresh the centre to see the export event. Repeat sign-in/out until more than 20 events have occurred and check the cap.
4. Try a different reader, expired confirmation (five minutes), incorrect DELETE text and an administrator. Verify no account change. On an isolated copy, deny DELETE on customer_accounts to the test principal and confirm a failed deletion rolls back all prior changes. Restore the test permission.
5. With an ordinary disposable reader, sign in again and confirm DELETE. Verify sign-out, rejected old credentials, cascaded wishlist and activity removal, no payment attempts, empty current basket, detached orders with replacement tokens and cleared contact fields and notes. Verify the other reader, stock, order totals and status events are intact.
6. For presentation evidence use fictional records, a redacted activity view and aggregate before/after counts. Never show credentials or a real export.

## Scope and retention

Review remaining order items, dates, totals and status changes for indirect identification before sharing. Redaction alone does not guarantee anonymity. The shop does not match guest or legacy records by email. Review legacy shopusers separately and avoid rerunning the optional importer after deletions. Review historic baskets, operational logs, administrator audit records, backup expiry and outstanding requests at project closure. Keep deleted records out of use on restore and reapply erasures before reopening. Contact the project owner through the course channel for records outside self-service. This is a coursework workflow, not a certification of compliance.

To roll back the UI, revert the application release and leave the additive table in place. Reverting code does not reverse a completed account deletion.
