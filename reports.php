<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
hms_require_login();
$db = hms_db();
$salesStart = date('Y-m-d', strtotime('-30 days'));
$expiryLimit = date('Y-m-d', strtotime('+90 days'));
$statement = $db->prepare('SELECT DATE(sold_at) AS sale_day, COUNT(*) AS sale_count, SUM(total_amount) AS revenue FROM sales WHERE sold_at >= ? GROUP BY DATE(sold_at) ORDER BY sale_day DESC');
$statement->execute([$salesStart]);
$sales = $statement->fetchAll();
$statement = $db->prepare('SELECT m.name, m.batch_number, m.stock_quantity, m.expiry_date, c.name AS category_name FROM medicines m JOIN categories c ON c.category_id = m.category_id WHERE m.active = 1 AND m.expiry_date IS NOT NULL AND m.expiry_date <= ? ORDER BY m.expiry_date LIMIT 250');
$statement->execute([$expiryLimit]);
$expiring = $statement->fetchAll();
$lowStock = $db->query('SELECT m.name, m.stock_quantity, m.reorder_level, c.name AS category_name FROM medicines m JOIN categories c ON c.category_id = m.category_id WHERE m.active = 1 AND m.stock_quantity <= m.reorder_level ORDER BY m.stock_quantity, m.name LIMIT 250')->fetchAll();
$pageTitle = 'Reports';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">PHARMACY INSIGHTS</div><h1>Reports</h1><p class="muted">Daily dispensing totals, low stock, and expiry monitoring.</p></div></div>
<section class="panel"><div class="section-heading"><div><h2>Daily dispensing · last 30 days</h2><p class="muted">Completed receipts and gross total (RWF)</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Date</th><th>Dispenses</th><th>Gross total (RWF)</th></tr></thead><tbody><?php foreach ($sales as $row): ?><tr><td><?= hms_escape($row['sale_day']) ?></td><td><?= (int) $row['sale_count'] ?></td><td><?= number_format((float) $row['revenue'], 2) ?></td></tr><?php endforeach; ?><?php if (!$sales): ?><tr><td colspan="3" class="empty-state">No dispensing records in the last 30 days.</td></tr><?php endif; ?></tbody></table></div>
</section>
<div class="content-grid report-grid">
<section class="panel" id="low-stock"><h2>Low stock <span class="badge badge-warn"><?= count($lowStock) ?></span></h2><div class="table-wrap"><table><thead><tr><th>Medicine</th><th>Category</th><th>On hand / threshold</th></tr></thead><tbody><?php foreach ($lowStock as $row): ?><tr><td><?= hms_escape($row['name']) ?></td><td><?= hms_escape($row['category_name']) ?></td><td><?= (int) $row['stock_quantity'] ?> / <?= (int) $row['reorder_level'] ?></td></tr><?php endforeach; ?><?php if (!$lowStock): ?><tr><td colspan="3" class="empty-state">No low-stock medicines.</td></tr><?php endif; ?></tbody></table></div></section>
<section class="panel" id="expiry"><h2>Expiry tracking <span class="badge badge-warn"><?= count($expiring) ?></span></h2><div class="table-wrap"><table><thead><tr><th>Medicine / batch</th><th>Expiry</th><th>Stock</th></tr></thead><tbody><?php foreach ($expiring as $row): ?><tr><td><?= hms_escape($row['name']) ?><small><?= hms_escape($row['batch_number'] ?? 'No batch') ?></small></td><td><?= hms_escape($row['expiry_date']) ?><?= hms_is_expired($row['expiry_date']) ? ' · Expired' : '' ?></td><td><?= (int) $row['stock_quantity'] ?></td></tr><?php endforeach; ?><?php if (!$expiring): ?><tr><td colspan="3" class="empty-state">No medicines expiring within 90 days.</td></tr><?php endif; ?></tbody></table></div></section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
