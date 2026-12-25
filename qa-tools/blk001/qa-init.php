<?php
declare(strict_types=1);
/* QA harness (isolated sqlite DB): apply translated schema+seeds, create admin, seed categories. */
require '/app/bootstrap_cli.php';

use App\Core\Database;

$pdo = Database::instance()->pdo();
$sql = file_get_contents('/app/storage/schema.sqlite.sql');
if ($sql === false) { fwrite(STDERR, "schema missing\n"); exit(1); }
$pdo->exec($sql);

$roleId = (int)$pdo->query("SELECT id FROM roles WHERE slug='SUPER_ADMIN'")->fetchColumn();
$hash = password_hash('QaPass2026!', PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO users (first_name,last_name,mobile,email,password_hash,status) VALUES ('QA','Admin','09000000001','qa-admin@example.test',:h,'ACTIVE')")
    ->execute(['h' => $hash]);
$uid = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO user_roles (user_id,role_id) VALUES (?,?)")->execute([$uid, $roleId]);

$lines = file('/app/storage/import/categories.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
$st = $pdo->prepare("INSERT INTO service_categories (name,slug,sort_order,status) VALUES (?,?,?,'ACTIVE')");
$i = 0;
foreach ($lines as $ln) { $i++; $st->execute([trim($ln), 'matrix-' . $i, $i]); }

file_put_contents('/app/storage/installed.lock', "installed\n");
echo json_encode([
    'admin_id' => $uid,
    'role_id' => $roleId,
    'categories_inserted' => $i,
    'roles' => (int)$pdo->query("SELECT COUNT(*) FROM roles")->fetchColumn(),
    'branches' => (int)$pdo->query("SELECT COUNT(*) FROM branches")->fetchColumn(),
    'permissions' => (int)$pdo->query("SELECT COUNT(*) FROM permissions")->fetchColumn(),
]);
