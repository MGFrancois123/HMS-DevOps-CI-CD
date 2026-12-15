<?php
declare(strict_types=1);

function hms_save_admin_password(PDO|HmsTursoDatabase $db, string $username, string $password): void
{
    $statement = $db->prepare(
        "INSERT INTO admin_users (username, password_hash, full_name, role, status)
         VALUES (?, ?, ?, 'admin', 'active')
         ON CONFLICT(username) DO UPDATE SET password_hash = excluded.password_hash, status = 'active'
         RETURNING admin_id"
    );
    $statement->execute([$username, password_hash($password, PASSWORD_DEFAULT), $username]);
    $adminId = $statement->fetchColumn();
    $statement->closeCursor();

    if ($adminId === false) {
        throw new PDOException('The administrator account could not be created or updated.');
    }
}
