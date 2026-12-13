<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
hms_require_login();
$db = hms_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hms_verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 100) {
        hms_flash('error', 'Category name must contain 1 to 100 characters.');
    } else {
        try {
            $statement = $db->prepare('INSERT INTO categories (name) VALUES (?)');
            $statement->execute([$name]);
            hms_flash('success', 'Category added.');
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000' || str_contains($exception->getMessage(), 'UNIQUE constraint failed')) {
                hms_flash('error', 'A category with that name already exists.');
            } else {
                throw $exception;
            }
        }
    }
}
$categories = $db->query('SELECT c.category_id, c.name, c.active, COUNT(m.medicine_id) AS medicine_count FROM categories c LEFT JOIN medicines m ON m.category_id = c.category_id GROUP BY c.category_id ORDER BY c.name')->fetchAll();
$pageTitle = 'Categories';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">MEDICINE CATALOG</div><h1>Categories</h1><p class="muted">Organize medicines into categories used in the inventory.</p></div></div>
<section class="panel narrow-panel">
    <h2>Add category</h2>
    <form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= hms_escape(hms_csrf_token()) ?>"><input name="name" required maxlength="100" placeholder="e.g. Antibiotics"><button class="button button-primary">Add category</button></form>
    <div class="table-wrap"><table><thead><tr><th>Category</th><th>Medicines</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($categories as $category): ?><tr><td><?= hms_escape($category['name']) ?></td><td><?= (int) $category['medicine_count'] ?></td><td><?= $category['active'] ? 'Active' : 'Inactive' ?></td></tr><?php endforeach; ?>
    <?php if (!$categories): ?><tr><td colspan="3" class="empty-state">No categories yet.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
