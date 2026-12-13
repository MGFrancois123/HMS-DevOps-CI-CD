<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This command can only be run from the command line.\n");
    exit(1);
}

require_once __DIR__ . '/../config/database.php';

$db = hms_db();
$db->beginTransaction();

try {
    $passwordHash = password_hash('DemoPassword123!', PASSWORD_DEFAULT);
    $statement = $db->prepare(
        "INSERT INTO admin_users (username, password_hash, status)
         SELECT ?, ?, 'active'
         WHERE NOT EXISTS (SELECT 1 FROM admin_users WHERE username = ?)"
    );
    $statement->execute(['demo', $passwordHash, 'demo']);

    $statement = $db->prepare('SELECT admin_id FROM admin_users WHERE username = ?');
    $statement->execute(['demo']);
    $adminId = (int) $statement->fetchColumn();

    $categories = ['Analgesics', 'Antibiotics', 'Antimalarials', 'Vitamins', 'Antiseptics'];
    $categoryStatement = $db->prepare('INSERT OR IGNORE INTO categories (name, active) VALUES (?, 1)');
    foreach ($categories as $category) {
        $categoryStatement->execute([$category]);
    }

    $medicines = [
        ['Paracetamol 500mg', 'Analgesics', 'Fast acting pain and fever relief', '1200.00', 95, 20, 'PARA-2026-001', '+240 days'],
        ['Amoxicillin 250mg', 'Antibiotics', 'Broad-spectrum antibiotic capsules', '2500.00', 42, 15, 'AMOX-2026-014', '+150 days'],
        ['Artemether Lumefantrine', 'Antimalarials', 'Antimalarial tablets', '4200.00', 28, 10, 'AL-2026-022', '+75 days'],
        ['Vitamin C 1000mg', 'Vitamins', 'Vitamin supplement tablets', '1800.00', 120, 25, 'VITC-2026-008', '+320 days'],
        ['Povidone Iodine 10%', 'Antiseptics', 'Topical antiseptic solution', '3500.00', 8, 12, 'IOD-2026-031', '+45 days'],
        ['Ibuprofen 400mg', 'Analgesics', 'Anti-inflammatory tablets', '1600.00', 35, 15, 'IBU-2026-019', '+200 days'],
        ['ORS Sachets', 'Vitamins', 'Oral rehydration salts', '900.00', 6, 20, 'ORS-2026-043', '+28 days'],
        ['Ciprofloxacin 500mg', 'Antibiotics', 'Antibiotic tablets', '3000.00', 18, 8, 'CIPRO-2026-011', '+60 days'],
    ];

    foreach ($medicines as $medicine) {
        [$name, $categoryName, $description, $price, $stock, $reorder, $batch, $expiryOffset] = $medicine;

        $categoryLookup = $db->prepare('SELECT category_id FROM categories WHERE name = ?');
        $categoryLookup->execute([$categoryName]);
        $categoryId = (int) $categoryLookup->fetchColumn();

        $existingLookup = $db->prepare('SELECT medicine_id FROM medicines WHERE name = ?');
        $existingLookup->execute([$name]);
        $medicineId = (int) $existingLookup->fetchColumn();

        if (!$medicineId) {
            $insert = $db->prepare(
                'INSERT INTO medicines
                 (category_id, name, description, price, stock_quantity, reorder_level, batch_number, expiry_date, active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1) RETURNING medicine_id'
            );
            $insert->execute([
                $categoryId,
                $name,
                $description,
                $price,
                $stock,
                $reorder,
                $batch,
                date('Y-m-d', strtotime($expiryOffset)),
            ]);
            $medicineId = (int) $insert->fetchColumn();
            $insert->closeCursor();

            $movement = $db->prepare(
                'INSERT INTO stock_movements
                 (medicine_id, movement_type, quantity, previous_stock, new_stock, notes, admin_id)
                 VALUES (?, "IN", ?, 0, ?, "Opening stock sample data", ?)'
            );
            $movement->execute([$medicineId, $stock, $stock, $adminId]);
        }
    }

    $sales = [
        ['Jean Uwimana', [['Paracetamol 500mg', 2], ['Vitamin C 1000mg', 1]], '-2 days', '09:15:00'],
        ['Walk-in', [['Artemether Lumefantrine', 1]], '-2 days', '11:40:00'],
        ['Alice Mukamana', [['Amoxicillin 250mg', 2], ['Povidone Iodine 10%', 1]], '-1 day', '08:50:00'],
        ['Eric Niyonzima', [['Ibuprofen 400mg', 3]], '-1 day', '15:20:00'],
        ['Marie Kamanzi', [['ORS Sachets', 4], ['Ciprofloxacin 500mg', 1]], 'today', '16:05:00'],
    ];

    foreach ($sales as $sale) {
        [$patient, $items, $dateOffset, $time] = $sale;

        $saleDate = $dateOffset === 'today'
            ? date('Y-m-d')
            : date('Y-m-d', strtotime($dateOffset));

        $existingSale = $db->prepare(
            'SELECT COUNT(*) FROM sales
             WHERE patient_name = ? AND DATE(sold_at) = ?'
        );
        $existingSale->execute([$patient, $saleDate]);
        if ((int) $existingSale->fetchColumn() > 0) {
            continue;
        }

        $total = 0.0;
        $lineItems = [];

        foreach ($items as $item) {
            [$medicineName, $quantity] = $item;
            $lookup = $db->prepare(
                'SELECT medicine_id, name, price, stock_quantity
                 FROM medicines
                 WHERE name = ? AND active = 1'
            );
            $lookup->execute([$medicineName]);
            $medicine = $lookup->fetch();

            if ($medicine && (int) $medicine['stock_quantity'] >= $quantity) {
                $lineTotal = (float) $medicine['price'] * $quantity;
                $total += $lineTotal;
                $lineItems[] = [$medicine, $quantity, $lineTotal];
            }
        }

        if (!$lineItems) {
            continue;
        }

        $saleInsert = $db->prepare(
            'INSERT INTO sales (patient_name, total_amount, admin_id, sold_at)
             VALUES (?, ?, ?, ?) RETURNING sale_id'
        );
        $saleInsert->execute([$patient, $total, $adminId, $saleDate . ' ' . $time]);
        $saleId = (int) $saleInsert->fetchColumn();
        $saleInsert->closeCursor();

        foreach ($lineItems as $lineItem) {
            [$medicine, $quantity, $lineTotal] = $lineItem;
            $medicineId = (int) $medicine['medicine_id'];
            $previousStock = (int) $medicine['stock_quantity'];
            $newStock = $previousStock - $quantity;

            $itemInsert = $db->prepare(
                'INSERT INTO sale_items
                 (sale_id, medicine_id, medicine_name, quantity, unit_price, total_price)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $itemInsert->execute([
                $saleId,
                $medicineId,
                $medicine['name'],
                $quantity,
                $medicine['price'],
                $lineTotal,
            ]);

            $stockUpdate = $db->prepare(
                'UPDATE medicines SET stock_quantity = ? WHERE medicine_id = ?'
            );
            $stockUpdate->execute([$newStock, $medicineId]);

            $movement = $db->prepare(
                "INSERT INTO stock_movements
                 (medicine_id, movement_type, quantity, previous_stock, new_stock, notes, admin_id, movement_date)
                 VALUES (?, 'OUT', ?, ?, ?, ?, ?, ?)"
            );
            $movement->execute([
                $medicineId,
                $quantity,
                $previousStock,
                $newStock,
                'Dispense receipt #' . $saleId,
                $adminId,
                $saleDate . ' ' . $time,
            ]);
        }
    }

    $db->commit();
    fwrite(STDOUT, "Sample data seeded.\n");
    fwrite(STDOUT, "Demo login: demo / DemoPassword123!\n");
} catch (Throwable $exception) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, 'Sample data seeding failed: ' . $exception->getMessage() . "\n");
    exit(1);
}
