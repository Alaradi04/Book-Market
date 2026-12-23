<?php

declare(strict_types=1);

use BookLoop\Core\Database;
use BookLoop\Models\User;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/vendor/autoload.php';

$db = Database::connect();
$id = trim(readline('Verified account ID: '));
$email = strtolower(trim(readline('Verified account email: ')));
if (!ctype_digit($id) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Invalid account details.\n");
}

$db->beginTransaction();
// Serialize first-admin provisioning even if two operators run this together.
$existing = $db->query("SELECT id FROM users WHERE role = 'admin' FOR UPDATE");
if ($existing->fetch()) {
    $db->rollBack();
    exit("An administrator already exists.\n");
}
$query = $db->prepare("UPDATE users SET role = 'admin' WHERE id = ? AND email = ? AND is_active = 1 AND NOT "
    . User::NEEDS_VERIFICATION);
$query->execute([$id, $email]);
if ($query->rowCount() !== 1) {
    $db->rollBack();
    exit("No matching active account eligible for sign-in. Complete any pending verification first.\n");
}
$db->commit();
echo "Administrator created.\n";
