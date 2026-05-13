<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Prijava';
$activePage = 'login';

$error = '';
$ident = '';
$redirect = $_GET['redirect'] ?? 'index.php';

if (is_logged_in()) {
    redirect($redirect);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'CSRF token nije ispravan. Pokusajte ponovno.';
    } else {
        $ident = trim($_POST['identifikator'] ?? '');
        $loz   = (string)($_POST['lozinka'] ?? '');

        $user = login_user($pdo, $ident, $loz);
        if ($user) {
            flash_set('success', 'Dobrodosli, ' . $user['korisnicko_ime'] . '!');
            redirect($_POST['redirect'] ?? 'index.php');
        }
        $error = 'Neispravno korisnicko ime/email ili lozinka.';
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
  <h1>Prijava</h1>
  <p class="hero-subtitle">Prijavite se kako biste pristupili svojoj videoteci i ocjenjivanju slika.</p>

  <?php if ($error !== ''): ?>
    <div class="flash flash--error"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="login.php" class="auth-form" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

    <label for="identifikator">Korisnicko ime ili email</label>
    <input id="identifikator" name="identifikator" type="text" required value="<?= e($ident) ?>">

    <label for="lozinka">Lozinka</label>
    <input id="lozinka" name="lozinka" type="password" required>

    <button type="submit" class="action-btn">Prijavi se</button>
  </form>

  <p class="auth-alt">Nemate racun? <a href="register.php">Registrirajte se</a>.</p>

  <details class="demo-creds">
    <summary>Demo racuni (za testiranje)</summary>
    <ul>
      <li><strong>admin</strong> / <code>admin123</code> (administrator)</li>
      <li><strong>demo</strong> / <code>demo123</code> (obican korisnik)</li>
    </ul>
  </details>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
