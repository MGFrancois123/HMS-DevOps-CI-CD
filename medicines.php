<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
hms_require_login();
$db = hms_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hms_verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save') {
        $id = filter_var($_POST['medicine_id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim((string) ($_POST['name'] ?? ''));
        $categoryId = hms_positive_int($_POST['category_id'] ?? null);
        $batch = trim((string) ($_POST['batch_number'] ?? ''));
        $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $quantity = filter_var($_POST['stock_quantity'] ?? null, FILTER_VALIDATE_INT);
        $reorder = filter_var($_POST['reorder_level'] ?? null, FILTER_VALIDATE_INT);
        $expiry = trim((string) ($_POST['expiry_date'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($name === '' || !$categoryId || $price === false || $price < 0 || $quantity === false || $quantity < 0 || $reorder === false || $reorder < 0 || ($expiry !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry))) {
            hms_flash('error', 'Enter a medicine name, valid category, price, stock, reorder level, and expiry date.');
        } elseif ($id !== false && $id !== null && $id > 0) {
            $statement = $db->prepare('UPDATE medicines SET category_id = ?, name = ?, description = ?, price = ?, stock_quantity = ?, reorder_level = ?, batch_number = ?, expiry_date = ? WHERE medicine_id = ?');
            $statement->execute([$categoryId, $name, $description, $price, $quantity, $reorder, $batch ?: null, $expiry ?: null, $id]);
            hms_flash('success', 'Medicine details updated.');
        } else {
            $statement = $db->prepare('INSERT INTO medicines (category_id, name, description, price, stock_quantity, reorder_level, batch_number, expiry_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([$categoryId, $name, $description, $price, $quantity, $reorder, $batch ?: null, $expiry ?: null]);
            hms_flash('success', 'Medicine added to the inventory.');
        }
    } elseif ($action === 'toggle') {
        $id = hms_positive_int($_POST['medicine_id'] ?? null);
        if ($id) {
            $statement = $db->prepare('UPDATE medicines SET active = 1 - active WHERE medicine_id = ?');
            $statement->execute([$id]);
            hms_flash('success', 'Medicine availability updated.');
        }
    }
    header('Location: medicines.php');
    exit;
}

$editId = hms_positive_int($_GET['edit'] ?? null);
$editing = null;
if ($editId) {
    $statement = $db->prepare('SELECT * FROM medicines WHERE medicine_id = ?');
    $statement->execute([$editId]);
    $editing = $statement->fetch() ?: null;
}
$categories = $db->query('SELECT category_id, name FROM categories WHERE active = 1 ORDER BY name')->fetchAll();
$search = trim((string) ($_GET['q'] ?? ''));
$statement = $db->prepare(
    'SELECT m.*, c.name AS category_name FROM medicines m JOIN categories c ON c.category_id = m.category_id
     WHERE (:search = "" OR m.name LIKE :name_like OR m.batch_number LIKE :batch_like OR c.name LIKE :category_like)
     ORDER BY m.active DESC, m.name LIMIT 250'
);
$like = '%' . $search . '%';
$statement->execute(['search' => $search, 'name_like' => $like, 'batch_like' => $like, 'category_like' => $like]);
$medicines = $statement->fetchAll();

$pageTitle = 'Medicines';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">CATALOG & STOCK</div><h1>Medicines</h1><p class="muted">Manage medicine details, batches, pricing, and expiry dates.</p></div></div>
<div class="content-grid">
<section class="panel">
    <h2><?= $editing ? 'Edit medicine' : 'Add medicine' ?></h2>
    <?php if (!$categories): ?><div class="notice notice-error">Create a medicine category before adding inventory.</div><?php endif; ?>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= hms_escape(hms_csrf_token()) ?>"><input type="hidden" name="action" value="save">
        <input type="hidden" name="medicine_id" value="<?= (int) ($editing['medicine_id'] ?? 0) ?>">
        <label>Medicine name<input name="name" required maxlength="150" value="<?= hms_escape($editing['name'] ?? '') ?>"></label>
        <label>Category<select name="category_id" required><option value="">Select category</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['category_id'] ?>" <?= (int) ($editing['category_id'] ?? 0) === (int) $category['category_id'] ? 'selected' : '' ?>><?= hms_escape($category['name']) ?></option><?php endforeach; ?></select></label>
        <div class="form-row"><label>Unit price (RWF)<input type="number" name="price" min="0" step="0.01" required value="<?= hms_escape((string) ($editing['price'] ?? '')) ?>"></label><label>Stock quantity<input type="number" name="stock_quantity" min="0" required value="<?= hms_escape((string) ($editing['stock_quantity'] ?? '0')) ?>"></label></div>
        <div class="form-row"><label>Reorder level<input type="number" name="reorder_level" min="0" required value="<?= hms_escape((string) ($editing['reorder_level'] ?? '10')) ?>"></label><label>Expiry date<input type="date" name="expiry_date" value="<?= hms_escape($editing['expiry_date'] ?? '') ?>"></label></div>
        <label>Batch number<input name="batch_number" maxlength="100" value="<?= hms_escape($editing['batch_number'] ?? '') ?>"></label>
        <label>Description<textarea name="description" rows="3"><?= hms_escape($editing['description'] ?? '') ?></textarea></label>
        <button class="button button-primary" type="submit" <?= !$categories ? 'disabled' : '' ?>><?= $editing ? 'Save changes' : 'Add medicine' ?></button>
        <?php if ($editing): ?><a href="medicines.php">Cancel edit</a><?php endif; ?>
    </form>
    <hr>
    <h3>Categories</h3>
    <form method="post" action="categories.php" class="inline-form"><input type="hidden" name="csrf_token" value="<?= hms_escape(hms_csrf_token()) ?>"><input name="name" placeholder="New category name" required maxlength="100"><button class="button button-secondary" type="submit">Add</button></form>
</section>
<section class="panel">
    <div class="section-heading"><div><h2>Inventory list</h2><p class="muted"><?= count($medicines) ?> results · up to 250 shown</p></div></div>
    <form method="get" class="search-form"><input name="q" value="<?= hms_escape($search) ?>" placeholder="Search medicine, batch, or category"><button class="button button-secondary">Search</button></form>
    <div class="table-wrap"><table><thead><tr><th>Medicine</th><th>Category / batch</th><th>Stock</th><th>Price</th><th>Expiry</th><th>Availability</th><th></th></tr></thead><tbody>
    <?php foreach ($medicines as $medicine): ?><tr>
        <td><strong><?= hms_escape($medicine['name']) ?></strong><small><?= hms_escape($medicine['description'] ?? '') ?></small></td>
        <td><?= hms_escape($medicine['category_name']) ?><small><?= hms_escape($medicine['batch_number'] ?? 'No batch') ?></small></td>
        <td><span class="<?= (int) $medicine['stock_quantity'] <= (int) $medicine['reorder_level'] ? 'badge badge-warn' : 'badge' ?>"><?= (int) $medicine['stock_quantity'] ?></span></td>
        <td><?= number_format((float) $medicine['price'], 2) ?></td>
        <td><?= hms_escape($medicine['expiry_date'] ?? '—') ?><?= hms_is_expired($medicine['expiry_date']) ? ' · Expired' : '' ?></td>
        <td><?= $medicine['active'] ? 'Active' : 'Inactive' ?></td>
        <td class="actions"><a href="?edit=<?= (int) $medicine['medicine_id'] ?>">Edit</a><form method="post"><input type="hidden" name="csrf_token" value="<?= hms_escape(hms_csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="medicine_id" value="<?= (int) $medicine['medicine_id'] ?>"><button class="link-button" type="submit"><?= $medicine['active'] ? 'Disable' : 'Enable' ?></button></form></td>
    </tr><?php endforeach; ?>
    <?php if (!$medicines): ?><tr><td colspan="7" class="empty-state">No medicines found.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>


