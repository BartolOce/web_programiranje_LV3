<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    flash_set('error', 'Neispravan zahtjev.');
    redirect('gallery.php');
}

$user = current_user();
$idSlika = filter_input(INPUT_POST, 'id_slika', FILTER_VALIDATE_INT);
$ocjena  = filter_input(INPUT_POST, 'ocjena', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
$komentar = trim((string)($_POST['komentar'] ?? ''));
if ($komentar === '') {
    $komentar = null;
} elseif (mb_strlen($komentar) > 500) {
    flash_set('error', 'Komentar moze imati maksimalno 500 znakova.');
    redirect('gallery.php');
}

if (!$idSlika || !$ocjena) {
    flash_set('error', 'Ocjena mora biti broj izmedu 1 i 5.');
    redirect('gallery.php');
}

$slika = get_slika($pdo, $idSlika);
if (!$slika) {
    flash_set('error', 'Slika ne postoji.');
    redirect('gallery.php');
}

spremi_ocjenu($pdo, (int)$user['id'], $idSlika, $ocjena, $komentar);
flash_set('success', 'Vasa ocjena (' . $ocjena . '/5) je spremljena.');

redirect('gallery.php#lightbox-' . $idSlika);
