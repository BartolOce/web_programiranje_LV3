<?php
// =====================================================
// includes/auth.php - Autentifikacija i kontrola pristupa
// =====================================================
// - sesijska identifikacija korisnika
// - helperi: is_logged_in(), current_user(), require_login(), require_admin()
// =====================================================

if (!defined('CINEBASE_APP')) {
    define('CINEBASE_APP', true);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

function is_logged_in(): bool {
    return !empty($_SESSION['user']['id']);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool {
    return is_logged_in() && (($_SESSION['user']['uloga'] ?? '') === 'admin');
}

function require_login(): void {
    if (!is_logged_in()) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'][] = ['type' => 'info', 'message' => 'Prijavite se za pristup ovoj stranici.'];
        header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? 'index.php'));
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die('Pristup odbijen - potrebne su administratorske ovlasti.');
    }
}

function login_user(PDO $pdo, string $identifikator, string $lozinka): ?array {
    $stmt = $pdo->prepare(
        'SELECT id, korisnicko_ime, email, lozinka_hash, uloga
         FROM korisnici
         WHERE korisnicko_ime = :ident OR email = :ident
         LIMIT 1'
    );
    $stmt->execute([':ident' => $identifikator]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($lozinka, $user['lozinka_hash'])) {
        return null;
    }

    // Regeneracija session ID-a sprjecava session fixation
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id'             => (int)$user['id'],
        'korisnicko_ime' => $user['korisnicko_ime'],
        'email'          => $user['email'],
        'uloga'          => $user['uloga'],
    ];

    return $_SESSION['user'];
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function register_user(PDO $pdo, string $korisnicko_ime, string $email, string $lozinka, string $uloga = 'korisnik'): array {
    $errors = [];

    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $korisnicko_ime)) {
        $errors['korisnicko_ime'] = 'Korisnicko ime mora imati 3-50 znakova (slova, brojevi, _ . -).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Neispravan format emaila.';
    }
    if (mb_strlen($lozinka) < 6) {
        $errors['lozinka'] = 'Lozinka mora imati barem 6 znakova.';
    }
    if (!in_array($uloga, ['korisnik', 'admin'], true)) {
        $uloga = 'korisnik';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM korisnici WHERE korisnicko_ime = :k OR email = :e LIMIT 1');
        $stmt->execute([':k' => $korisnicko_ime, ':e' => $email]);
        if ($stmt->fetch()) {
            $errors['general'] = 'Korisnicko ime ili email su vec u upotrebi.';
        }
    }

    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $hash = password_hash($lozinka, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO korisnici (korisnicko_ime, email, lozinka_hash, uloga) VALUES (:k, :e, :h, :u)'
    );
    $stmt->execute([':k' => $korisnicko_ime, ':e' => $email, ':h' => $hash, ':u' => $uloga]);

    return ['ok' => true, 'id' => (int)$pdo->lastInsertId()];
}
