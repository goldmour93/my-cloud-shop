<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/shop.php';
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
  <p>Signing out does not delete database records. The demo has no automatic deletion schedule. To ask about access, correction or removal, contact the student who shared this project via the course channel. Never send passwords or verification codes.</p>
</article>
<?php page_footer(); ?>
