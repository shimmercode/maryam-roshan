<?php
declare(strict_types=1);
/* QA harness: run the app's REAL ImportService (parse -> validateRows -> commit) on prepared files. */
require '/app/bootstrap_cli.php';

use App\Core\Database;
use App\Services\ImportService;

$out = [];
$run = function (string $entity, string $path, string $fname) use (&$out): void {
    $p = ImportService::parse($path);
    $rep = ImportService::validateRows($entity, $p['rows']);
    $res = ImportService::commit($entity, $rep['valid'], $fname, 1);
    $out[] = [
        'file' => $fname,
        'parsed_rows' => count($p['rows']),
        'summary' => $rep['summary'],
        'imported' => $res['imported'],
        'updated' => $res['updated'],
        'failed' => $res['failed'],
    ];
};
$run('customers', '/app/storage/import/customers-clean-part1.csv', 'customers-clean-part1.csv');
$run('customers', '/app/storage/import/customers-clean-part2.csv', 'customers-clean-part2.csv');
$run('services', '/app/storage/import/services-clean.csv', 'services-clean.csv');

$db = Database::instance();
$out[] = ['counts' => [
    'customers' => (int)$db->scalar("SELECT COUNT(*) FROM customers"),
    'distinct_mobiles' => (int)$db->scalar("SELECT COUNT(DISTINCT mobile) FROM customers"),
    'services' => (int)$db->scalar("SELECT COUNT(*) FROM services"),
    'loyalty_rows' => (int)$db->scalar("SELECT COUNT(*) FROM customer_loyalty"),
    'wallet_rows' => (int)$db->scalar("SELECT COUNT(*) FROM wallet_accounts"),
    'note_rows' => (int)$db->scalar("SELECT COUNT(*) FROM customer_notes"),
    'categories' => (int)$db->scalar("SELECT COUNT(*) FROM service_categories"),
]];
echo json_encode($out, JSON_UNESCAPED_UNICODE);
