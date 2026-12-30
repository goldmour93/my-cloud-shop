<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('Privacy notice');
?>
<article class="panel project-info">
  <p>This student-run <a href="about.php">CloudCart demonstration</a> stores test records even though orders are simulated. Browse without registering or use fictional details and a unique test password.</p>
  <h2>Accounts and sessions</h2>
  <p>A session cookie keeps your basket and sign-in state. Azure SQL stores account names, email addresses and password hashes for local accounts. If you enable two-step verification, the app stores an encrypted authenticator secret and tracks the last accepted time step to prevent reuse.</p>
  <p>Optional Google sign-in takes you to Google. It can share your real profile name, email and account identifier with this app. Use local registration with fictional details if you prefer. Never enter a Google password on this site.</p>
  <h2>Orders and activity</h2>
  <p>We store basket items, favourites, order history, delivery details, simulated payment attempts and tracking updates. The shop administrator can view order details. Never enter real addresses or financial information.</p>
  <h2>External services and logs</h2>
  <p>Your browser requests fonts from Google and covers from Open Library, which may redirect image requests to Internet Archive servers. These providers receive connection information such as your IP address. Azure hosts the application and may record request information. The app logs security events such as rejected sign-ins to help investigate misuse. The administrator audit log records account IDs, actions, target IDs and timestamps. Administrator recovery codes are stored as one-way digests.</p>
  <h2>Retention and requests</h2>
  <p>Open <a href="privacy_center.php">Privacy centre</a> to see your account activity, download your data or delete a reader account. Sign in again to confirm sensitive actions. An administrator must arrange a handover before account deletion.</p>
  <ul>
    <li>We keep your profile, wishlist, linked order details and simulated payment attempts while your account exists. Signing out does not delete them. There is no automatic account expiry.</li>
    <li>To help you spot unusual activity we keep up to 20 recent reader events per account, including sign-ins, sign-outs, MFA changes, Google linking and exports. Deleting the account removes this history.</li>
    <li>Deletion clears your current basket, removes account and payment records and strips names, email addresses, delivery addresses, access links and tracking notes from linked orders. We keep the remaining order items, dates, totals and status changes for demo reporting.</li>
    <li>Other session baskets, legacy records, redacted orders and administrator audit records have no automatic expiry. The project owner must review and clear them when the coursework ends. They are outside this account export.</li>
    <li>Azure logs and backups follow separate retention settings. Deleted data may remain in backups until expiry. Restoring a backup requires reapplying deletions before reopening the shop.</li>
  </ul>
  <p>For corrections, older records, a wider access request or help with deletion, contact the student who shared this project via the course channel. Never send passwords or verification codes.</p>
</article>
<?php page_footer(); ?>
