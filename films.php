<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Filmovi';
$activePage = 'films';

$filters = [
    'search'     => trim($_GET['search'] ?? ''),
    'zanr'       => trim($_GET['zanr'] ?? ''),
    'godina_od'  => $_GET['godina_od'] ?? '',
    'godina_do'  => $_GET['godina_do'] ?? '',
    'zemlja'     => trim($_GET['zemlja'] ?? ''),
    'min_ocjena' => $_GET['min_ocjena'] ?? '',
    'sort_by'    => $_GET['sort_by'] ?? 'id',
    'sort_dir'   => $_GET['sort_dir'] ?? 'asc',
];

$filmovi = get_filmovi($pdo, $filters);
$zanrovi = get_zanrovi($pdo);
$zemlje  = get_zemlje($pdo);

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
  <h1>Popis Filmova</h1>
  <p class="hero-subtitle">Pretrazi i filtriraj filmove iz MySQL baze &middot; rezultate vraca SQL na serveru.</p>
</section>

<div class="content-grid">

  <article class="table-article">
    <h2>Baza filmova</h2>

    <section class="tools-panel">
      <form class="tools-card" method="get" action="films.php">
        <h3>Filter (server-side SQL)</h3>
        <div class="controls-grid">
          <label for="search">Pretrazi naslov/rezisera</label>
          <input id="search" name="search" type="text" value="<?= e($filters['search']) ?>" placeholder="npr. Nolan">

          <label for="zanr">Zanr</label>
          <select id="zanr" name="zanr">
            <option value="">Svi zanrovi</option>
            <?php foreach ($zanrovi as $z): ?>
              <option value="<?= e($z) ?>" <?= $filters['zanr'] === $z ? 'selected' : '' ?>><?= e($z) ?></option>
            <?php endforeach; ?>
          </select>

          <label for="zemlja">Zemlja</label>
          <select id="zemlja" name="zemlja">
            <option value="">Sve zemlje</option>
            <?php foreach ($zemlje as $zem): ?>
              <option value="<?= e($zem) ?>" <?= $filters['zemlja'] === $zem ? 'selected' : '' ?>><?= e($zem) ?></option>
            <?php endforeach; ?>
          </select>

          <label for="godina_od">Godina od</label>
          <input id="godina_od" name="godina_od" type="number" min="1888" max="2100" value="<?= e($filters['godina_od']) ?>">

          <label for="godina_do">Godina do</label>
          <input id="godina_do" name="godina_do" type="number" min="1888" max="2100" value="<?= e($filters['godina_do']) ?>">

          <label for="min_ocjena">Min. ocjena</label>
          <input id="min_ocjena" name="min_ocjena" type="number" min="0" max="10" step="0.1" value="<?= e($filters['min_ocjena']) ?>">
        </div>

        <div class="controls-actions">
          <label for="sort_by">Sortiraj po</label>
          <select id="sort_by" name="sort_by">
            <?php foreach (['id' => 'ID','naslov' => 'Naslov','godina' => 'Godina','trajanje_min' => 'Trajanje','ocjena' => 'Ocjena'] as $val => $lab): ?>
              <option value="<?= $val ?>" <?= $filters['sort_by'] === $val ? 'selected' : '' ?>><?= $lab ?></option>
            <?php endforeach; ?>
          </select>

          <select name="sort_dir">
            <option value="asc"  <?= $filters['sort_dir'] === 'asc' ? 'selected' : '' ?>>Uzlazno</option>
            <option value="desc" <?= $filters['sort_dir'] === 'desc' ? 'selected' : '' ?>>Silazno</option>
          </select>

          <button type="submit" class="action-btn">Primjeni filtar</button>
          <a class="action-btn action-btn--muted" href="films.php">Reset</a>
          <?php if (is_admin()): ?>
            <a class="action-btn" href="film_form.php">+ Dodaj film</a>
          <?php endif; ?>
        </div>
      </form>
    </section>

    <div class="table-wrapper">
      <table class="movies-table">
        <caption>Prikazano <?= count($filmovi) ?> filmova (SQL upit s prepared statements)</caption>
        <thead>
          <tr>
            <th>ID</th><th>Naslov</th><th>Godina</th><th>Zanr</th>
            <th>Trajanje</th><th>Zemlja</th><th>Ocjena</th><th>Akcije</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$filmovi): ?>
            <tr><td colspan="8">Nema rezultata za odabrane filtere.</td></tr>
          <?php else: foreach ($filmovi as $f): ?>
            <?php
              $oc = (float)$f['ocjena'];
              $cls = $oc >= 9 ? 'top' : ($oc >= 8.8 ? 'high' : ($oc >= 8.5 ? 'mid' : 'low'));
            ?>
            <tr>
              <td><?= (int)$f['id'] ?></td>
              <td><a href="film.php?id=<?= (int)$f['id'] ?>"><?= e($f['naslov']) ?></a></td>
              <td><?= (int)$f['godina'] ?></td>
              <td><?= e($f['zanr']) ?></td>
              <td><?= (int)$f['trajanje_min'] ?> min</td>
              <td><?= e($f['zemlja']) ?></td>
              <td class="rating <?= $cls ?>"><?= number_format($oc, 1) ?></td>
              <td class="actions-cell">
                <?php if (is_logged_in()): ?>
                  <form method="post" action="moja_videoteka.php" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="id_film" value="<?= (int)$f['id'] ?>">
                    <button type="submit" class="row-btn row-btn--add">+ Videoteka</button>
                  </form>
                <?php else: ?>
                  <a class="row-btn" href="login.php">Prijava</a>
                <?php endif; ?>
                <?php if (is_admin()): ?>
                  <a class="row-btn" href="film_form.php?id=<?= (int)$f['id'] ?>">Uredi</a>
                  <form method="post" action="film_delete.php" style="display:inline" onsubmit="return confirm('Obrisati film?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                    <button type="submit" class="row-btn row-btn--danger">Obrisi</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <div class="info-banner">
      <span>ℹ️</span>
      Ukupno: <strong><?= count($filmovi) ?></strong> filmova. Posjetite <a href="public/grafikon.html">Grafikone</a> za vizualni prikaz.
    </div>
  </article>

  <?php if (is_logged_in()): ?>
    <?php $videoteka = videoteka_korisnika($pdo, (int)current_user()['id']); ?>
    <aside class="movie-aside">
      <h3>Moja videoteka</h3>
      <p class="watchlist-note">Odabrani filmovi trajno se cuvaju u bazi (tablica <code>zeljeni_filmovi</code>).</p>
      <ul class="watchlist-items">
        <?php if (!$videoteka): ?>
          <li class="watchlist-empty">Videoteka je prazna.</li>
        <?php else: foreach (array_slice($videoteka, 0, 6) as $v): ?>
          <li class="watchlist-item">
            <div>
              <strong><?= e($v['naslov']) ?></strong>
              <small><?= (int)$v['godina'] ?> &middot; ⭐ <?= e($v['ocjena']) ?></small>
            </div>
            <form method="post" action="moja_videoteka.php">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="id_film" value="<?= (int)$v['id'] ?>">
              <button class="row-btn row-btn--danger">×</button>
            </form>
          </li>
        <?php endforeach; endif; ?>
      </ul>
      <div class="watchlist-footer">
        <span>Ukupno u videoteci: <strong><?= count($videoteka) ?></strong></span>
        <a href="moja_videoteka.php" class="action-btn">Otvori</a>
      </div>
    </aside>
  <?php else: ?>
    <aside class="movie-aside">
      <h3>Moja videoteka</h3>
      <p>Prijavite se da biste dodavali filmove u svoju osobnu videoteku.</p>
      <a class="action-btn" href="login.php">Prijava</a>
    </aside>
  <?php endif; ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
