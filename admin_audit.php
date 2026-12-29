<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/administrator.php';
require_admin();
try {
    $events = rows(sql('SELECT TOP (100) actor_id,event_name,target_id,occurred_at
                       FROM dbo.admin_audit ORDER BY id DESC'));
} catch (Throwable $error) {
    unavailable($error);
}
page_header('Administrator activity');
?>
<p><a href="admin.php">Book inventory</a> · Latest 100 events. Times in UTC.</p>
<div class="table-wrap"><table>
<thead><tr><th>Time</th><th>Account ID</th><th>Action</th><th>Target ID</th></tr></thead>
<tbody>
<?php foreach ($events as $event): ?>
<tr><td><?= h($event['occurred_at']->format('Y-m-d H:i:s')) ?></td>
<td><?= (int)$event['actor_id'] ?></td><td><?= h($event['event_name']) ?></td>
<td><?= h($event['target_id'] ?? '—') ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php page_footer(); ?>
