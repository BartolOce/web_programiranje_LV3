<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    die('Neispravan ID filma.');
}

$film = get_film($pdo, $id);
if (!$film) {
    http_response_code(404);
    $pageTitle = 'Film nije pronaden';
    include __DIR__ . '/includes/header.php';
    echo '<section class="hero-section"><h1>Film nije pronaden</h1><p><a href="films.php" class="action-btn">Natrag na popis</a></p></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $film['naslov'];
$activePage = 'films';

$prijavljen = is_logged_in();
$uVideoteci = $prijavljen && u_videoteci($pdo, (int)current_user()['id'], $id);

include __DIR__ . '/includes/header.php';
?>

<section class="film-detail">
  <p><a href="films.php" class="action-btn action-btn--muted">&larr; Natrag na popis</a></p>

  <h1><?= e($film['naslov']) ?> <small>(<?= (int)$film['godina'] ?>)</small></h1>

  <div class="film-meta">
    <span><strong>Zanr:</strong> <?= e($film['zanr']) ?></span>
    <span><strong>Trajanje:</strong> <?= (int)$film['trajanje_min'] ?> min</span>
    <span><strong>Reziser:</strong> <?= e($film['reziser']) ?></span>
    <span><strong>Zemlja:</strong> <?= e($film['zemlja']) ?></span>
    <span class="rating-badge">⭐ <?= number_format((float)$film['ocjena'], 1) ?> / 10</span>
  </div>

  <?php if ($film['ocjena'] < 5.0): ?>
    <div class="warning-box" role="alert">
      <strong>⚠️ Upozorenje:</strong> Ovaj film ima nisku prosjecnu ocjenu (<?= number_format((float)$film['ocjena'], 1) ?>) &mdash; jeste li sigurni da ga zelite gledati?
    </div>
  <?php endif; ?>

  <?php if (!empty($film['opis'])): ?>
    <p class="film-opis"><?= nl2br(e($film['opis'])) ?></p>
  <?php endif; ?>

  <?php if ($prijavljen): ?>
    <?php if ($uVideoteci): ?>
      <form method="post" action="moja_videoteka.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="remove">
        <input type="hidden" name="id_film" value="<?= $id ?>">
        <input type="hidden" name="back" value="film.php?id=<?= $id ?>">
        <button type="submit" class="action-btn action-btn--muted">U videoteci je &middot; ukloni</button>
      </form>
    <?php else: ?>
      <form method="post" action="moja_videoteka.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="id_film" value="<?= $id ?>">
        <input type="hidden" name="back" value="film.php?id=<?= $id ?>">
        <button type="submit" class="action-btn">+ Dodaj u moju videoteku</button>
      </form>
    <?php endif; ?>
  <?php else: ?>
    <p><a href="login.php" class="action-btn">Prijavite se za dodavanje u videoteku</a></p>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
