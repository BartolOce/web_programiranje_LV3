<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Pocetna';
$activePage = 'home';

// Dohvaca cetiri najnovije dodana filma
$stmt = $pdo->query('SELECT * FROM filmovi ORDER BY id DESC LIMIT 4');
$noviFilmovi = $stmt->fetchAll();

// Najbolje ocijenjeni filmovi
$top = $pdo->query('SELECT * FROM filmovi ORDER BY ocjena DESC, id ASC LIMIT 5')->fetchAll();

// Statistike za hero
$brojFilmova = (int)$pdo->query('SELECT COUNT(*) FROM filmovi')->fetchColumn();
$brojSlika   = (int)$pdo->query('SELECT COUNT(*) FROM slike')->fetchColumn();
$brojOcjena  = (int)$pdo->query('SELECT COUNT(*) FROM ocjene')->fetchColumn();
$brojKorisnika = (int)$pdo->query('SELECT COUNT(*) FROM korisnici')->fetchColumn();

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
  <h1>CineBase &mdash; LV4</h1>
  <p class="hero-subtitle">
    Filmska baza, osobna videoteka i galerija s ocjenjivanjem slika &mdash; sve uz PHP, MySQL i sigurnu autentifikaciju.
  </p>
  <?php if (!is_logged_in()): ?>
    <p>
      <a class="action-btn" href="register.php">Registracija</a>
      <a class="action-btn action-btn--muted" href="login.php">Prijava</a>
    </p>
  <?php endif; ?>
</section>

<section class="stats-strip" aria-label="Brza statistika">
  <div class="stat-item"><span class="stat-number"><?= $brojFilmova ?></span><span class="stat-label">Filmova</span></div>
  <div class="stat-item"><span class="stat-number"><?= $brojSlika ?></span><span class="stat-label">Slika</span></div>
  <div class="stat-item"><span class="stat-number"><?= $brojOcjena ?></span><span class="stat-label">Ocjena slika</span></div>
  <div class="stat-item"><span class="stat-number"><?= $brojKorisnika ?></span><span class="stat-label">Korisnika</span></div>
</section>

<section class="home-grid">
  <article class="home-card">
    <h2>Najnovije dodani filmovi</h2>
    <?php if (!$noviFilmovi): ?>
      <p>Jos nema filmova u bazi.</p>
    <?php else: ?>
      <ul class="film-list">
        <?php foreach ($noviFilmovi as $f): ?>
          <li>
            <a href="film.php?id=<?= (int)$f['id'] ?>"><strong><?= e($f['naslov']) ?></strong></a>
            <small>(<?= (int)$f['godina'] ?>) &middot; <?= e($f['zanr']) ?> &middot; ⭐ <?= e($f['ocjena']) ?></small>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <p><a class="action-btn action-btn--muted" href="films.php">Svi filmovi &rarr;</a></p>
  </article>

  <article class="home-card">
    <h2>Top 5 po ocjeni</h2>
    <ol class="film-list">
      <?php foreach ($top as $f): ?>
        <li>
          <a href="film.php?id=<?= (int)$f['id'] ?>"><?= e($f['naslov']) ?></a>
          <span class="badge">⭐ <?= e($f['ocjena']) ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </article>

  <article class="home-card">
    <h2>Galerija slika</h2>
    <p>Pregledajte i ocijenite slike. Svaka ocjena (1-5 zvjezdica) trajno se sprema u bazu.</p>
    <p><a class="action-btn" href="gallery.php">Otvori galeriju &rarr;</a></p>
  </article>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
