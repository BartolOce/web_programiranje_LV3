<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$user = current_user();

$pageTitle = 'Moje ocjene';
$activePage = 'myratings';

$ocjene = moje_ocjene($pdo, (int)$user['id']);

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
  <h1>Moje ocjene</h1>
  <p class="hero-subtitle">Sve slike koje ste ocijenili. Mozete ih izvesti u CSV.</p>
  <p>
    <a class="action-btn" href="izvoz_ocjena.php">⬇ Izvezi u CSV (moje_ocjene.csv)</a>
    <a class="action-btn action-btn--muted" href="gallery.php">Natrag u galeriju</a>
  </p>
</section>

<section class="table-article">
  <?php if (!$ocjene): ?>
    <p>Jos niste ocijenili niti jednu sliku. Otvorite <a href="gallery.php">galeriju</a> i kliknite zvjezdicu.</p>
  <?php else: ?>
    <div class="table-wrapper">
      <table class="movies-table">
        <caption>Ukupno ocjena: <?= count($ocjene) ?></caption>
        <thead>
          <tr><th>Slika</th><th>Datoteka</th><th>Moja ocjena</th><th>Komentar</th><th>Vrijeme</th></tr>
        </thead>
        <tbody>
          <?php foreach ($ocjene as $o): ?>
            <tr>
              <td><img src="<?= e($o['putanja']) ?>" alt="thumb" class="rating-thumb"></td>
              <td><?= e($o['naziv_datoteke']) ?></td>
              <td class="rating top"><?= (int)$o['ocjena'] ?> / 5</td>
              <td><?= $o['komentar'] !== null ? e($o['komentar']) : '<em>&mdash;</em>' ?></td>
              <td><?= e($o['vrijeme_ocjene']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
