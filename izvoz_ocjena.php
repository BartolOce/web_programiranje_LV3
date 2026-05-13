<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$user = current_user();

$ocjene = moje_ocjene($pdo, (int)$user['id']);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="moje_ocjene.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
// BOM za pravilno otvaranje u Excelu
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, ['id_slika', 'naziv_datoteke', 'ocjena', 'komentar', 'vrijeme_ocjene']);
foreach ($ocjene as $o) {
    fputcsv($out, [
        $o['id_slika'],
        $o['naziv_datoteke'],
        $o['ocjena'],
        $o['komentar'] ?? '',
        $o['vrijeme_ocjene'],
    ]);
}
fclose($out);
exit;
