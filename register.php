<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Registracija';
$activePage = 'register';

$errors = [];
$values = ['korisnicko_ime' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors['general'] = 'CSRF token nije ispravan. Pokusajte ponovno.';
    } else {
        $values['korisnicko_ime'] = trim($_POST['korisnicko_ime'] ?? '');
        $values['email']          = trim($_POST['email'] ?? '');
        $lozinka                  = (string)($_POST['lozinka'] ?? '');
        $lozinka2                 = (string)($_POST['lozinka2'] ?? '');

        if ($lozinka !== $lozinka2) {
            $errors['lozinka2'] = 'Lozinke se ne podudaraju.';
        } else {
            $result = register_user($pdo, $values['korisnicko_ime'], $values['email'], $lozinka);
            if ($result['ok']) {
                flash_set('success', 'Registracija uspjesna. Sada se mozete prijaviti.');
                redirect('login.php');
            } else {
                $errors = $result['errors'];
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
  <h1>Registracija</h1>
  <p class="hero-subtitle">Kreirajte korisnicki racun da biste mogli koristiti videoteku i ocjenjivati slike.</p>

  <?php if (!empty($errors['general'])): ?>
    <div class="flash flash--error"><?= e($errors['general']) ?></div>
  <?php endif; ?>

  <form method="post" action="register.php" class="auth-form" novalidate>
    <?= csrf_field() ?>

    <label for="korisnicko_ime">Korisnicko ime</label>
    <input id="korisnicko_ime" name="korisnicko_ime" type="text" required minlength="3" maxlength="50"
           value="<?= e($values['korisnicko_ime']) ?>">
    <?php if (!empty($errors['korisnicko_ime'])): ?>
      <small class="form-error"><?= e($errors['korisnicko_ime']) ?></small>
    <?php endif; ?>

    <label for="email">Email</label>
    <input id="email" name="email" type="email" required maxlength="150"
           value="<?= e($values['email']) ?>">
    <?php if (!empty($errors['email'])): ?>
      <small class="form-error"><?= e($errors['email']) ?></small>
    <?php endif; ?>

    <label for="lozinka">Lozinka (min 6 znakova)</label>
    <input id="lozinka" name="lozinka" type="password" required minlength="6">
    <?php if (!empty($errors['lozinka'])): ?>
      <small class="form-error"><?= e($errors['lozinka']) ?></small>
    <?php endif; ?>

    <label for="lozinka2">Ponovite lozinku</label>
    <input id="lozinka2" name="lozinka2" type="password" required minlength="6">
    <?php if (!empty($errors['lozinka2'])): ?>
      <small class="form-error"><?= e($errors['lozinka2']) ?></small>
    <?php endif; ?>

    <button type="submit" class="action-btn">Registriraj me</button>
  </form>

  <p class="auth-alt">Vec imate racun? <a href="login.php">Prijavite se</a>.</p>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
