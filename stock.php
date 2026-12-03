<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
hms_require_login();
$db = hms_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hms_verify_csrf();
    $medicineId = hms_positive_int($_POST['medicine_id'] ?? null);
    $quantity = hms_positive_int($_POST['quantity'] ?? null);
    $type = (string) ($_POST['movement_type'] ?? '');
    $notes = trim((string) ($_POST['notes'] ?? ''));
    if (!$medicineId || !$quantity || !in_array($type, ['IN', 'OUT'], true)) {
        hms_flash('error', 'Choose a medicine, a positive quantity, and a valid stock action.');
    } else {
        try {
            $db->beginTransaction();
            $statement = $db->prepare('SELECT stock_quantity, expiry_date FROM medicines WHERE medicine_id = ? AND active = 1 FOR UPDATE');
            $statement->execute([$medicineId]);
            $medicine = $statement->fetch();
            if (!$medicine) {
                throw new DomainException('The selected medicine is not active.');
            }
            if ($type === 'OUT' && ((int) $medicine['stock_quantity'] < $quantity || hms_is_expired($medicine['expiry_date']))) {
                throw new DomainException('Stock cannot be removed: quantity is insufficient or the batch is expired.');
            }
            $previous = (int) $medicine['stock_quantity'];
            $next = $type === 'IN' ? $previous + $quantity : $previous - $quantity;
            $db->prepare('UPDATE medicines SET stock_quantity = ? WHERE medicine_id = ?')->execute([$next, $medicineId]);
            $db->prepare('INSERT INTO stock_movements (medicine_id, movement_type, quantity, previous_stock, new_stock, notes, admin_id) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$medicineId, $type, $quantity, $previous, $next, $notes ?: null, (int) $_SESSION['hms_admin_id']]);
            $db->commit();
            hms_flash('success', 'Stock movement recorded.');
        } catch (DomainException $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            hms_flash('error', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }
    header('Location: stock.php');
    exit;
}
$medicines = $db->query('SELECT medicine_id, name, stock_quantity, expiry_date FROM medicines WHERE active = 1 ORDER BY name')->fetchAll();
$movements = $db->query('SELECT sm.*, m.name AS medicine_name, a.username FROM stock_movements sm JOIN medicines m ON m.medicine_id = sm.medicine_id LEFT JOIN admin_users a ON a.admin_id = sm.admin_id ORDER BY sm.movement_date DESC LIMIT 100')->fetchAll();
$pageTitle = 'Stock management';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">INVENTORY CONTROL</div><h1>Stock management</h1><p class="muted">Receive stock or record a supervised stock-out with an audit trail.</p></div></div>
<div class="content-grid">
<section class="panel">
    <h2>Record movement</h2>
    <form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= hms_escape(hms_csrf_token()) ?>">
        <label>Medicine<select name="medicine_id" required><option value="">Select medicine</option><?php foreach ($medicines as $medicine): ?><option value="<?= (int) $medicine['medicine_id'] ?>"><?= hms_escape($medicine['name']) ?> · <?= (int) $medicine['stock_quantity'] ?> in stock</option><?php endforeach; ?></select></label>
        <label>Movement<select name="movement_type" required><option value="IN">Receive stock</option><option value="OUT">Remove stock</option></select></label>
        <label>Quantity<input name="quantity" type="number" min="1" required></label>
        <label>Note / reference<input name="notes" maxlength="255" placeholder="Supplier delivery, count correction, etc."></label>
        <button class="button button-primary">Save movement</button>
    </form>
</section>
<section class="panel"><div class="section-heading"><div><h2>Movement history</h2><p class="muted">Last 100 inventory changes</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Date</th><th>Medicine</th><th>Action</th><th>Quantity</th><th>Balance</th><th>Staff / note</th></tr></thead><tbody>
<?php foreach ($movements as $movement): ?><tr><td><?= hms_escape($movement['movement_date']) ?></td><td><?= hms_escape($movement['medicine_name']) ?></td><td><?= hms_escape($movement['movement_type']) ?></td><td><?= (int) $movement['quantity'] ?></td><td><?= (int) $movement['new_stock'] ?></td><td><?= hms_escape($movement['username'] ?? '—') ?><small><?= hms_escape($movement['notes'] ?? '') ?></small></td></tr><?php endforeach; ?>
<?php if (!$movements): ?><tr><td colspan="6" class="empty-state">No stock movements recorded.</td></tr><?php endif; ?>
</tbody></table></div></section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
