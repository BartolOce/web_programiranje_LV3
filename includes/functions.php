<?php
// =====================================================
// includes/functions.php - Pomocne funkcije
// =====================================================
// - sigurnosni helperi (escape, redirect)
// - validacija filmova
// - dohvat filmova / slika / ocjena iz baze
// =====================================================

if (!defined('CINEBASE_APP')) {
    define('CINEBASE_APP', true);
}

require_once __DIR__ . '/db.php';

// ----- SIGURNOSNI HELPERI -----

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function flash_set(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_pop(): array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ----- CSRF ZASTITA -----

function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $token = $_POST['csrf'] ?? '';
    return is_string($token) && hash_equals($_SESSION['csrf'] ?? '', $token);
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// ----- VALIDACIJA FILMA -----

function validate_film(array $data): array {
    $errors = [];

    $naslov = trim((string)($data['naslov'] ?? ''));
    if ($naslov === '' || mb_strlen($naslov) > 250) {
        $errors['naslov'] = 'Naslov je obavezan (max 250 znakova).';
    }

    $zanr = trim((string)($data['zanr'] ?? ''));
    if ($zanr === '' || mb_strlen($zanr) > 150) {
        $errors['zanr'] = 'Zanr je obavezan (max 150 znakova).';
    }

    $godina = filter_var($data['godina'] ?? null, FILTER_VALIDATE_INT);
    $tekucaGodina = (int)date('Y');
    if ($godina === false || $godina < 1888 || $godina > $tekucaGodina + 5) {
        $errors['godina'] = 'Godina mora biti broj izmedu 1888 i ' . ($tekucaGodina + 5) . '.';
    }

    $trajanje = filter_var($data['trajanje_min'] ?? null, FILTER_VALIDATE_INT);
    if ($trajanje === false || $trajanje < 1 || $trajanje > 600) {
        $errors['trajanje_min'] = 'Trajanje mora biti broj izmedu 1 i 600 minuta.';
    }

    $ocjena = filter_var($data['ocjena'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($ocjena === false || $ocjena < 0 || $ocjena > 10) {
        $errors['ocjena'] = 'Ocjena mora biti broj izmedu 0.0 i 10.0.';
    }

    $reziser = trim((string)($data['reziser'] ?? ''));
    if ($reziser === '' || mb_strlen($reziser) > 200) {
        $errors['reziser'] = 'Reziser je obavezan (max 200 znakova).';
    }

    $zemlja = trim((string)($data['zemlja'] ?? ''));
    if ($zemlja === '' || mb_strlen($zemlja) > 150) {
        $errors['zemlja'] = 'Zemlja je obavezna (max 150 znakova).';
    }

    return [
        'errors' => $errors,
        'clean'  => [
            'naslov'       => $naslov,
            'zanr'         => $zanr,
            'godina'       => (int)$godina,
            'trajanje_min' => (int)$trajanje,
            'ocjena'       => (float)$ocjena,
            'reziser'      => $reziser,
            'zemlja'       => $zemlja,
            'opis'         => trim((string)($data['opis'] ?? '')) ?: null,
        ],
    ];
}

// ----- DOHVAT FILMOVA -----

function get_filmovi(PDO $pdo, array $filters = []): array {
    $sql = 'SELECT * FROM filmovi WHERE 1=1';
    $params = [];

    if (!empty($filters['search'])) {
        $sql .= ' AND (naslov LIKE :s OR reziser LIKE :s)';
        $params[':s'] = '%' . $filters['search'] . '%';
    }
    if (!empty($filters['zanr'])) {
        $sql .= ' AND zanr LIKE :zanr';
        $params[':zanr'] = '%' . $filters['zanr'] . '%';
    }
    if (!empty($filters['godina_od'])) {
        $sql .= ' AND godina >= :god_od';
        $params[':god_od'] = (int)$filters['godina_od'];
    }
    if (!empty($filters['godina_do'])) {
        $sql .= ' AND godina <= :god_do';
        $params[':god_do'] = (int)$filters['godina_do'];
    }
    if (!empty($filters['zemlja'])) {
        $sql .= ' AND zemlja LIKE :zemlja';
        $params[':zemlja'] = '%' . $filters['zemlja'] . '%';
    }
    if (!empty($filters['min_ocjena'])) {
        $sql .= ' AND ocjena >= :min_ocj';
        $params[':min_ocj'] = (float)$filters['min_ocjena'];
    }

    $sortable = ['id','naslov','godina','trajanje_min','ocjena'];
    $sortBy = in_array($filters['sort_by'] ?? '', $sortable, true) ? $filters['sort_by'] : 'id';
    $sortDir = (($filters['sort_dir'] ?? '') === 'desc') ? 'DESC' : 'ASC';
    $sql .= " ORDER BY {$sortBy} {$sortDir}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_film(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM filmovi WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $film = $stmt->fetch();
    return $film ?: null;
}

function get_zanrovi(PDO $pdo): array {
    $stmt = $pdo->query('SELECT DISTINCT zanr FROM filmovi ORDER BY zanr');
    $sve = [];
    foreach ($stmt->fetchAll() as $row) {
        foreach (explode(',', $row['zanr']) as $z) {
            $z = trim($z);
            if ($z !== '' && !in_array($z, $sve, true)) {
                $sve[] = $z;
            }
        }
    }
    sort($sve);
    return $sve;
}

function get_zemlje(PDO $pdo): array {
    $stmt = $pdo->query('SELECT DISTINCT zemlja FROM filmovi ORDER BY zemlja');
    return array_column($stmt->fetchAll(), 'zemlja');
}

// ----- VIDEOTEKA (zeljeni_filmovi) -----

function videoteka_korisnika(PDO $pdo, int $idKorisnik): array {
    $sql = 'SELECT f.*, zf.dodano
            FROM zeljeni_filmovi zf
            JOIN filmovi f ON f.id = zf.id_film
            WHERE zf.id_korisnik = :uid
            ORDER BY zf.dodano DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':uid' => $idKorisnik]);
    return $stmt->fetchAll();
}

function dodaj_u_videoteku(PDO $pdo, int $idKorisnik, int $idFilm): string {
    // provjera postoji li vec
    $stmt = $pdo->prepare('SELECT 1 FROM zeljeni_filmovi WHERE id_korisnik = :u AND id_film = :f');
    $stmt->execute([':u' => $idKorisnik, ':f' => $idFilm]);
    if ($stmt->fetch()) {
        return 'duplikat';
    }

    $stmt = $pdo->prepare('INSERT INTO zeljeni_filmovi (id_korisnik, id_film) VALUES (:u, :f)');
    $stmt->execute([':u' => $idKorisnik, ':f' => $idFilm]);
    return 'ok';
}

function ukloni_iz_videoteke(PDO $pdo, int $idKorisnik, int $idFilm): void {
    $stmt = $pdo->prepare('DELETE FROM zeljeni_filmovi WHERE id_korisnik = :u AND id_film = :f');
    $stmt->execute([':u' => $idKorisnik, ':f' => $idFilm]);
}

function u_videoteci(PDO $pdo, int $idKorisnik, int $idFilm): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM zeljeni_filmovi WHERE id_korisnik = :u AND id_film = :f');
    $stmt->execute([':u' => $idKorisnik, ':f' => $idFilm]);
    return (bool)$stmt->fetch();
}

// ----- SLIKE -----

function get_slike(PDO $pdo): array {
    $sql = 'SELECT s.*,
            (SELECT ROUND(AVG(o.ocjena), 2) FROM ocjene o WHERE o.id_slika = s.id) AS prosjek,
            (SELECT COUNT(*) FROM ocjene o WHERE o.id_slika = s.id) AS broj_ocjena
            FROM slike s
            ORDER BY s.kreirano DESC, s.id DESC';
    return $pdo->query($sql)->fetchAll();
}

function get_slika(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare(
        'SELECT s.*,
         (SELECT ROUND(AVG(o.ocjena), 2) FROM ocjene o WHERE o.id_slika = s.id) AS prosjek,
         (SELECT COUNT(*) FROM ocjene o WHERE o.id_slika = s.id) AS broj_ocjena
         FROM slike s WHERE s.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function moja_ocjena(PDO $pdo, int $idKorisnik, int $idSlika): ?array {
    $stmt = $pdo->prepare('SELECT ocjena, komentar, vrijeme_ocjene FROM ocjene WHERE id_korisnik = :u AND id_slika = :s');
    $stmt->execute([':u' => $idKorisnik, ':s' => $idSlika]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function spremi_ocjenu(PDO $pdo, int $idKorisnik, int $idSlika, int $ocjena, ?string $komentar): void {
    // UPSERT: ako vec postoji ocjena, azurira se (zahtjev iz PDF-a)
    $sql = 'INSERT INTO ocjene (id_korisnik, id_slika, ocjena, komentar)
            VALUES (:u, :s, :o, :k)
            ON DUPLICATE KEY UPDATE ocjena = VALUES(ocjena),
                                    komentar = VALUES(komentar),
                                    vrijeme_ocjene = CURRENT_TIMESTAMP';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':u' => $idKorisnik,
        ':s' => $idSlika,
        ':o' => $ocjena,
        ':k' => $komentar,
    ]);
}

function moje_ocjene(PDO $pdo, int $idKorisnik): array {
    $sql = 'SELECT o.*, s.naziv_datoteke, s.putanja, s.opis
            FROM ocjene o
            JOIN slike s ON s.id = o.id_slika
            WHERE o.id_korisnik = :u
            ORDER BY o.vrijeme_ocjene DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':u' => $idKorisnik]);
    return $stmt->fetchAll();
}

// ----- SYNC SLIKA IZ FOLDERA -----
// Cita /public/images/ i unosi nove zapise u tablicu slike
// (idempotentno - postojeci se preskace)
function sinkroniziraj_slike(PDO $pdo, string $folder, string $webPrefix = '/images/'): int {
    if (!is_dir($folder)) {
        return 0;
    }
    $allowed = ['jpg','jpeg','png','webp','svg'];
    $brojNovih = 0;

    $stmt = $pdo->prepare('INSERT IGNORE INTO slike (naziv_datoteke, opis, putanja, izvor) VALUES (:n, :o, :p, "lokalno")');

    foreach (scandir($folder) as $file) {
        if ($file === '.' || $file === '..') continue;
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) continue;

        $stmt->execute([
            ':n' => $file,
            ':o' => 'Slika ' . pathinfo($file, PATHINFO_FILENAME),
            ':p' => $webPrefix . $file,
        ]);
        if ($stmt->rowCount() > 0) {
            $brojNovih++;
        }
    }
    return $brojNovih;
}
