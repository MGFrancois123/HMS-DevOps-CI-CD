<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
hms_require_login();
$db = hms_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hms_verify_csrf();
    $medicineId = hms_positive_int($_POST['medicine_id'] ?? null);
    $quantity = hms_positive_int($_POST['quantity'] ?? null);
    $patient = trim((string) ($_POST['patient_name'] ?? ''));
    if (!$medicineId || !$quantity || mb_strlen($patient) > 150) {
        hms_flash('error', 'Choose a medicine and enter a valid quantity and recipient name.');
        header('Location: dispense.php');
        exit;
    }

    try {
        $db->beginTransaction();
        $statement = $db->prepare('SELECT name, price, stock_quantity, expiry_date FROM medicines WHERE medicine_id = ? AND active = 1');
        $statement->execute([$medicineId]);
        $medicine = $statement->fetch();
        if (!$medicine || hms_is_expired($medicine['expiry_date']) || (int) $medicine['stock_quantity'] < $quantity) {
            throw new DomainException('Dispensing failed: medicine is unavailable, expired, or has insufficient stock.');
        }
        $total = (float) $medicine['price'] * $quantity;
        $statement = $db->prepare('INSERT INTO sales (patient_name, total_amount, admin_id) VALUES (?, ?, ?) RETURNING sale_id');
        $statement->execute([$patient ?: null, $total, (int) $_SESSION['hms_admin_id']]);
        $saleId = (int) $statement->fetchColumn();
        $statement->closeCursor();
        $db->prepare('INSERT INTO sale_items (sale_id, medicine_id, medicine_name, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$saleId, $medicineId, $medicine['name'], $quantity, $medicine['price'], $total]);
        $previous = (int) $medicine['stock_quantity'];
        $next = $previous - $quantity;
        $db->prepare('UPDATE medicines SET stock_quantity = ? WHERE medicine_id = ?')->execute([$next, $medicineId]);
        $db->prepare("INSERT INTO stock_movements (medicine_id, movement_type, quantity, previous_stock, new_stock, notes, admin_id) VALUES (?, 'OUT', ?, ?, ?, ?, ?)")
            ->execute([$medicineId, $quantity, $previous, $next, 'Dispense receipt #' . $saleId, (int) $_SESSION['hms_admin_id']]);
        $db->commit();
        hms_flash('success', 'Dispense completed. Receipt #' . $saleId . ' · RWF ' . number_format($total, 2));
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
    header('Location: dispense.php');
    exit;
}
$medicines = $db->query('SELECT medicine_id, name, price, stock_quantity, expiry_date FROM medicines WHERE active = 1 AND stock_quantity > 0 ORDER BY name')->fetchAll();
$pageTitle = 'Dispensing';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">PHARMACY COUNTER</div><h1>Dispense medicine</h1><p class="muted">Completed dispensing automatically reduces stock and records a receipt.</p></div></div>
<section class="panel narrow-panel">
    <h2>New dispense</h2>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= hms_escape(hms_csrf_token()) ?>">
        <label>Medicine<select name="medicine_id" required><option value="">Select medicine</option><?php foreach ($medicines as $medicine): ?><option value="<?= (int) $medicine['medicine_id'] ?>" <?= hms_is_expired($medicine['expiry_date']) ? 'disabled' : '' ?>><?= hms_escape($medicine['name']) ?> · <?= (int) $medicine['stock_quantity'] ?> available · RWF <?= number_format((float) $medicine['price'], 2) ?><?= hms_is_expired($medicine['expiry_date']) ? ' · EXPIRED' : '' ?></option><?php endforeach; ?></select></label>
        <label>Quantity<input type="number" name="quantity" min="1" required></label>
        <label>Patient / recipient (optional)<input name="patient_name" maxlength="150"></label>
        <button class="button button-primary">Complete dispense</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
