<?php
// =====================================================
// includes/db.php - Konekcija na MySQL bazu (PDO)
// =====================================================
// Koristi PDO s prepared statements radi zastite od SQL injectiona.
// Postavke su prilagodene za XAMPP na localhostu.
// =====================================================

// Sprecava direktan poziv ove datoteke kroz browser
if (!defined('CINEBASE_APP')) {
    define('CINEBASE_APP', true);
}

// ----- POSTAVKE BAZE PODATAKA -----
// Promijeni ako koristis drugi MySQL setup (npr. Railway, vlastiti host).
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_name = getenv('DB_NAME') ?: 'cinebase';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_charset = 'utf8mb4';

$dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    // U produkciji se ne prikazuje detaljna greska korisniku
    http_response_code(500);
    die('Greska pri spajanju na bazu podataka. Provjeri postavke u includes/db.php te jesu li Apache i MySQL pokrenuti u XAMPP-u.');
}
