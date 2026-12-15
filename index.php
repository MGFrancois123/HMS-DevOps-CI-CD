<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
hms_require_login();
$db = hms_db();
$today = date('Y-m-d');
$expiryLimit = date('Y-m-d', strtotime('+90 days'));
$statement = $db->prepare('SELECT COUNT(*) FROM medicines WHERE active = 1 AND expiry_date IS NOT NULL AND expiry_date BETWEEN ? AND ?');
$statement->execute([$today, $expiryLimit]);
$expiringCount = (int) $statement->fetchColumn();
$statement = $db->prepare('SELECT COUNT(*) FROM sales WHERE DATE(sold_at) = ?');
$statement->execute([$today]);
$salesToday = (int) $statement->fetchColumn();

$stats = [
    'medicines' => (int) $db->query('SELECT COUNT(*) FROM medicines WHERE active = 1')->fetchColumn(),
    'low_stock' => (int) $db->query('SELECT COUNT(*) FROM medicines WHERE active = 1 AND stock_quantity <= reorder_level')->fetchColumn(),
    'expiring' => $expiringCount,
    'sales_today' => $salesToday,
];
$recent = $db->query(
    'SELECT s.sale_id, s.patient_name, s.total_amount, s.sold_at, COUNT(si.sale_item_id) AS item_count
     FROM sales s LEFT JOIN sale_items si ON si.sale_id = s.sale_id
     GROUP BY s.sale_id ORDER BY s.sold_at DESC LIMIT 8'
)->fetchAll();

$pageTitle = 'Overview';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div><div class="eyebrow">PHARMACY WORKSPACE</div><h1>Good day, <?= hms_escape((string) ($_SESSION['hms_admin_name'] ?? 'Staff')) ?></h1><p class="muted">Inventory, dispensing, and expiry activity at a glance.</p></div>
    <a class="button button-primary" href="dispense.php">New dispense</a>
</div>
<section class="stat-grid">
    <article class="stat-card"><span>Active medicines</span><strong><?= $stats['medicines'] ?></strong><a href="medicines.php">View inventory →</a></article>
    <article class="stat-card stat-warn"><span>Low stock</span><strong><?= $stats['low_stock'] ?></strong><a href="stock.php">Review stock →</a></article>
    <article class="stat-card stat-warn"><span>Expiring within 90 days</span><strong><?= $stats['expiring'] ?></strong><a href="reports.php#expiry">Expiry report →</a></article>
    <article class="stat-card"><span>Dispenses today</span><strong><?= $stats['sales_today'] ?></strong><a href="reports.php">View reports →</a></article>
</section>
<section class="panel">
    <div class="section-heading"><div><h2>Recent dispensing</h2><p class="muted">Latest recorded pharmacy transactions</p></div><a href="reports.php">All reports →</a></div>
    <?php if (!$recent): ?><p class="empty-state">No dispensing activity yet. Record your first dispense to see it here.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Patient / recipient</th><th>Items</th><th>Total (RWF)</th><th>Date</th></tr></thead><tbody>
    <?php foreach ($recent as $sale): ?><tr><td>#<?= (int) $sale['sale_id'] ?></td><td><?= hms_escape($sale['patient_name'] ?: 'Walk-in') ?></td><td><?= (int) $sale['item_count'] ?></td><td><?= number_format((float) $sale['total_amount'], 2) ?></td><td><?= hms_escape($sale['sold_at']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>

</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
