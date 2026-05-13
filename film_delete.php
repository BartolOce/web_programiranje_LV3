<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    http_response_code(400);
    die('Neispravan zahtjev.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    flash_set('error', 'Neispravan ID filma.');
    redirect('films.php');
}

$stmt = $pdo->prepare('DELETE FROM filmovi WHERE id = :id');
$stmt->execute([':id' => $id]);

flash_set('success', 'Film obrisan.');
redirect('films.php');
