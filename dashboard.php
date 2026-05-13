<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_admin();

$pageTitle = 'Admin dashboard';
$activePage = 'dashboard';

$uploadErrors = [];

// ----- UPLOAD SLIKE -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_slika') {
    if (!csrf_check()) {
        $uploadErrors[] = 'CSRF token nije ispravan.';
    } elseif (empty($_FILES['slika']['name'])) {
        $uploadErrors[] = 'Niste odabrali datoteku.';
    } else {
        $file = $_FILES['slika'];
        $maxBytes = 5 * 1024 * 1024;

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $uploadErrors[] = 'Greska pri uploadu (kod ' . $file['error'] . ').';
        } elseif ($file['size'] > $maxBytes) {
            $uploadErrors[] = 'Datoteka prelazi 5 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($file['tmp_name']);
            $dozvoljeni = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
            if (!isset($dozvoljeni[$mime])) {
                $uploadErrors[] = 'Dozvoljeni su samo JPEG i PNG formati.';
            } else {
                $ext = $dozvoljeni[$mime];
                $baseName = pathinfo($file['name'], PATHINFO_FILENAME);
                $safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', $baseName);
                $finalName = $safeName . '_' . time() . '.' . $ext;
                $targetDir = __DIR__ . '/public/images';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                $targetPath = $targetDir . DIRECTORY_SEPARATOR . $finalName;

                if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                    $uploadErrors[] = 'Greska pri spremanju datoteke.';
                } else {
                    $opis = trim((string)($_POST['opis'] ?? '')) ?: $baseName;
                    $stmt = $pdo->prepare(
                        'INSERT INTO slike (naziv_datoteke, opis, putanja, izvor) VALUES (:n, :o, :p, "lokalno")'
                    );
                    $stmt->execute([
                        ':n' => $finalName,
                        ':o' => $opis,
                        ':p' => '/images/' . $finalName,
                    ]);
                    flash_set('success', 'Slika "' . $finalName . '" uspjesno dodana u galeriju.');
                    redirect('dashboard.php');
                }
            }
        }
    }
}

// ----- BRISANJE SLIKE -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_slika') {
    if (csrf_check()) {
        $idSlika = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($idSlika) {
            $slika = get_slika($pdo, $idSlika);
            if ($slika) {
                $stmt = $pdo->prepare('DELETE FROM slike WHERE id = :id');
                $stmt->execute([':id' => $idSlika]);

                $filePath = __DIR__ . '/public' . $slika['putanja'];
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
                flash_set('success', 'Slika obrisana.');
            }
        }
    }
    redirect('dashboard.php');
}

// ----- CSV UVOZ FILMOVA -----
$csvPoruka = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'csv_import') {
    if (!csrf_check()) {
        $csvPoruka = 'CSV uvoz: CSRF token nije ispravan.';
    } elseif (empty($_FILES['csv']['tmp_name'])) {
        $csvPoruka = 'CSV uvoz: niste odabrali datoteku.';
    } else {
        $handle = fopen($_FILES['csv']['tmp_name'], 'r');
        if ($handle) {
            $broj = 0;
            $preskoceno = 0;
            $header = fgetcsv($handle);
            $stmt = $pdo->prepare(
                'INSERT INTO filmovi (naslov, zanr, godina, trajanje_min, ocjena, reziser, zemlja)
                 VALUES (:n, :z, :g, :t, :o, :r, :zem)'
            );
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 7) { $preskoceno++; continue; }
                [$n, $z, $g, $t, $o, $r, $zem] = array_pad($row, 7, '');
                $validacija = validate_film([
                    'naslov' => $n, 'zanr' => $z, 'godina' => $g,
                    'trajanje_min' => $t, 'ocjena' => $o,
                    'reziser' => $r, 'zemlja' => $zem,
                ]);
                if (!$validacija['errors']) {
                    $c = $validacija['clean'];
                    $stmt->execute([
                        ':n' => $c['naslov'], ':z' => $c['zanr'],
                        ':g' => $c['godina'], ':t' => $c['trajanje_min'],
                        ':o' => $c['ocjena'], ':r' => $c['reziser'],
                        ':zem' => $c['zemlja'],
                    ]);
                    $broj++;
                } else {
                    $preskoceno++;
                }
            }
            fclose($handle);
            $csvPoruka = "CSV uvoz: dodano $broj filmova, preskoceno $preskoceno redova.";
        }
    }
}

// Stats
$brojFilmova = (int)$pdo->query('SELECT COUNT(*) FROM filmovi')->fetchColumn();
$brojSlika   = (int)$pdo->query('SELECT COUNT(*) FROM slike')->fetchColumn();
$brojOcjena  = (int)$pdo->query('SELECT COUNT(*) FROM ocjene')->fetchColumn();
$brojKorisnika = (int)$pdo->query('SELECT COUNT(*) FROM korisnici')->fetchColumn();

$slike = get_slike($pdo);
$user = current_user();

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
  <h1>Admin dashboard</h1>
  <p class="hero-subtitle">Administracijsko sucelje &middot; korisnik: <strong><?= e($user['korisnicko_ime']) ?></strong> (admin)</p>
</section>

<section class="stats-strip">
  <div class="stat-item"><span class="stat-number"><?= $brojFilmova ?></span><span class="stat-label">Filmova</span></div>
  <div class="stat-item"><span class="stat-number"><?= $brojSlika ?></span><span class="stat-label">Slika</span></div>
  <div class="stat-item"><span class="stat-number"><?= $brojOcjena ?></span><span class="stat-label">Ocjena</span></div>
  <div class="stat-item"><span class="stat-number"><?= $brojKorisnika ?></span><span class="stat-label">Korisnika</span></div>
</section>

<section class="home-grid">

  <!-- Filmovi -->
  <article class="home-card">
    <h2>🎬 Filmovi</h2>
    <p>Dodaj, uredi ili obrisi filmove iz baze. Server-side validacija (raspon godine i trajanja).</p>
    <p>
      <a href="film_form.php" class="action-btn">+ Novi film</a>
      <a href="films.php" class="action-btn action-btn--muted">Popis filmova</a>
    </p>

    <h3>Uvoz iz CSV-a</h3>
    <?php if ($csvPoruka): ?><p class="flash flash--info"><?= e($csvPoruka) ?></p><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="auth-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="csv_import">
      <label for="csv">CSV datoteka <small>(naslov, zanr, godina, trajanje, ocjena, reziser, zemlja)</small></label>
      <input id="csv" name="csv" type="file" accept=".csv" required>
      <button class="action-btn" type="submit">Uvezi filmove</button>
    </form>
  </article>

  <!-- Upload slike -->
  <article class="home-card" id="upload">
    <h2>📷 Upload slike</h2>
    <p>JPEG ili PNG &middot; max 5 MB &middot; provjera MIME-tipa i velicine.</p>

    <?php foreach ($uploadErrors as $err): ?>
      <div class="flash flash--error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data" class="auth-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="upload_slika">

      <label for="slika">Datoteka</label>
      <input id="slika" name="slika" type="file" accept="image/jpeg,image/png" required>

      <label for="opis">Opis (neobavezno)</label>
      <input id="opis" name="opis" type="text" maxlength="255">

      <button type="submit" class="action-btn">Upload</button>
    </form>
  </article>

  <!-- Lista slika -->
  <article class="home-card">
    <h2>🖼 Slike u galeriji</h2>
    <?php if (!$slike): ?>
      <p>Jos nema slika.</p>
    <?php else: ?>
      <ul class="film-list">
        <?php foreach ($slike as $s): ?>
          <li class="dashboard-slika-row">
            <img src="<?= e($s['putanja']) ?>" alt="" class="rating-thumb">
            <span><?= e($s['naziv_datoteke']) ?></span>
            <small>⭐ <?= $s['prosjek'] !== null ? number_format((float)$s['prosjek'], 2) : '-' ?> (<?= (int)$s['broj_ocjena'] ?>)</small>
            <form method="post" onsubmit="return confirm('Obrisati sliku?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_slika">
              <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="row-btn row-btn--danger">×</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </article>

</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
