<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$edit = $id && ($film = get_film($pdo, $id));
$values = $edit ? $film : [
    'naslov' => '', 'zanr' => '', 'godina' => date('Y'),
    'trajanje_min' => 90, 'ocjena' => 7.0,
    'reziser' => '', 'zemlja' => '', 'opis' => '',
];
$errors = [];

$pageTitle = $edit ? 'Uredi film' : 'Novi film';
$activePage = 'dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors['general'] = 'CSRF token nije ispravan.';
    } else {
        $validation = validate_film($_POST);
        $errors = $validation['errors'];
        $values = array_merge($values, $validation['clean']);

        if (!$errors) {
            if ($edit) {
                $sql = 'UPDATE filmovi SET naslov=:n, zanr=:z, godina=:g, trajanje_min=:t,
                        ocjena=:o, reziser=:r, zemlja=:zem, opis=:opis WHERE id=:id';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':n' => $values['naslov'], ':z' => $values['zanr'],
                    ':g' => $values['godina'], ':t' => $values['trajanje_min'],
                    ':o' => $values['ocjena'], ':r' => $values['reziser'],
                    ':zem' => $values['zemlja'], ':opis' => $values['opis'],
                    ':id' => $id,
                ]);
                flash_set('success', 'Film azuriran.');
            } else {
                $sql = 'INSERT INTO filmovi (naslov, zanr, godina, trajanje_min, ocjena, reziser, zemlja, opis)
                        VALUES (:n, :z, :g, :t, :o, :r, :zem, :opis)';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':n' => $values['naslov'], ':z' => $values['zanr'],
                    ':g' => $values['godina'], ':t' => $values['trajanje_min'],
                    ':o' => $values['ocjena'], ':r' => $values['reziser'],
                    ':zem' => $values['zemlja'], ':opis' => $values['opis'],
                ]);
                flash_set('success', 'Novi film dodan.');
            }
            redirect('films.php');
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
  <h1><?= $edit ? 'Uredi film' : 'Dodaj novi film' ?></h1>
  <p class="hero-subtitle">Server-side validacija (PHP) prije spremanja u bazu.</p>

  <?php if (!empty($errors['general'])): ?>
    <div class="flash flash--error"><?= e($errors['general']) ?></div>
  <?php endif; ?>

  <form method="post" class="auth-form" novalidate>
    <?= csrf_field() ?>

    <label for="naslov">Naslov *</label>
    <input id="naslov" name="naslov" type="text" required maxlength="250" value="<?= e($values['naslov']) ?>">
    <?php if (!empty($errors['naslov'])): ?><small class="form-error"><?= e($errors['naslov']) ?></small><?php endif; ?>

    <label for="zanr">Zanr * <small>(npr. "Drama, Crime")</small></label>
    <input id="zanr" name="zanr" type="text" required maxlength="150" value="<?= e($values['zanr']) ?>">
    <?php if (!empty($errors['zanr'])): ?><small class="form-error"><?= e($errors['zanr']) ?></small><?php endif; ?>

    <label for="godina">Godina * <small>(1888 - <?= date('Y') + 5 ?>)</small></label>
    <input id="godina" name="godina" type="number" required min="1888" max="<?= date('Y') + 5 ?>" value="<?= e($values['godina']) ?>">
    <?php if (!empty($errors['godina'])): ?><small class="form-error"><?= e($errors['godina']) ?></small><?php endif; ?>

    <label for="trajanje_min">Trajanje (min) * <small>(1 - 600)</small></label>
    <input id="trajanje_min" name="trajanje_min" type="number" required min="1" max="600" value="<?= e($values['trajanje_min']) ?>">
    <?php if (!empty($errors['trajanje_min'])): ?><small class="form-error"><?= e($errors['trajanje_min']) ?></small><?php endif; ?>

    <label for="ocjena">Ocjena * <small>(0.0 - 10.0)</small></label>
    <input id="ocjena" name="ocjena" type="number" required step="0.1" min="0" max="10" value="<?= e($values['ocjena']) ?>">
    <?php if (!empty($errors['ocjena'])): ?><small class="form-error"><?= e($errors['ocjena']) ?></small><?php endif; ?>

    <label for="reziser">Reziser *</label>
    <input id="reziser" name="reziser" type="text" required maxlength="200" value="<?= e($values['reziser']) ?>">
    <?php if (!empty($errors['reziser'])): ?><small class="form-error"><?= e($errors['reziser']) ?></small><?php endif; ?>

    <label for="zemlja">Zemlja *</label>
    <input id="zemlja" name="zemlja" type="text" required maxlength="150" value="<?= e($values['zemlja']) ?>">
    <?php if (!empty($errors['zemlja'])): ?><small class="form-error"><?= e($errors['zemlja']) ?></small><?php endif; ?>

    <label for="opis">Opis (opcionalno)</label>
    <textarea id="opis" name="opis" rows="4"><?= e($values['opis'] ?? '') ?></textarea>

    <button type="submit" class="action-btn"><?= $edit ? 'Spremi izmjene' : 'Dodaj film' ?></button>
    <a href="films.php" class="action-btn action-btn--muted">Odustani</a>
  </form>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
