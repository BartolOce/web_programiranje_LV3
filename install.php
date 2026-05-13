<?php
// =====================================================
// install.php - Inicijalna postava demo korisnika
// =====================================================
// Pokreni jednom nakon importa SQL-a (sql/cinebase.sql):
//   http://localhost/cinebase/install.php
// Skripta ce:
//   - kreirati 'admin' (admin123) i 'demo' (demo123) ako jos ne postoje
//   - prikazati statistiku baze
// Lozinke se hashiraju s password_hash() (bcrypt).
// =====================================================

define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/db.php';

$created = [];
$skipped = [];

$demo = [
    ['admin', 'admin@cinebase.local', 'admin123', 'admin'],
    ['demo',  'demo@cinebase.local',  'demo123',  'korisnik'],
];

foreach ($demo as [$kor_ime, $mail, $loz, $uloga]) {
    $stmt = $pdo->prepare('SELECT id FROM korisnici WHERE korisnicko_ime = :k OR email = :e');
    $stmt->execute([':k' => $kor_ime, ':e' => $mail]);
    if ($stmt->fetch()) {
        $skipped[] = $kor_ime;
        continue;
    }
    $hash = password_hash($loz, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO korisnici (korisnicko_ime, email, lozinka_hash, uloga) VALUES (:k, :e, :h, :u)'
    );
    $stmt->execute([':k' => $kor_ime, ':e' => $mail, ':h' => $hash, ':u' => $uloga]);
    $created[] = $kor_ime;
}

// Statistika
$brFilmova   = (int)$pdo->query('SELECT COUNT(*) FROM filmovi')->fetchColumn();
$brSlika     = (int)$pdo->query('SELECT COUNT(*) FROM slike')->fetchColumn();
$brKorisnika = (int)$pdo->query('SELECT COUNT(*) FROM korisnici')->fetchColumn();
?><!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <title>Install &mdash; CineBase</title>
  <link rel="stylesheet" href="public/style/style.css">
  <link rel="stylesheet" href="public/style/style_lv4.css">
</head>
<body>
  <main class="site-main">
    <section class="auth-section">
      <h1>Installer pokrenut</h1>
      <p class="hero-subtitle">Demo korisnici postavljeni.</p>

      <h2>Kreirano</h2>
      <ul>
        <?php foreach ($created as $k): ?><li>✅ <?= htmlspecialchars($k) ?></li><?php endforeach; ?>
        <?php if (!$created): ?><li><em>Nista novo &mdash; svi vec postoje.</em></li><?php endif; ?>
      </ul>

      <?php if ($skipped): ?>
        <h2>Preskoceno (vec postoji)</h2>
        <ul>
          <?php foreach ($skipped as $k): ?><li>⚠️ <?= htmlspecialchars($k) ?></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <h2>Statistika baze</h2>
      <ul>
        <li>Filmova: <strong><?= $brFilmova ?></strong></li>
        <li>Slika: <strong><?= $brSlika ?></strong></li>
        <li>Korisnika: <strong><?= $brKorisnika ?></strong></li>
      </ul>

      <h2>Demo lozinke</h2>
      <ul>
        <li><code>admin</code> / <code>admin123</code> (admin)</li>
        <li><code>demo</code> / <code>demo123</code> (korisnik)</li>
      </ul>

      <p>
        <a class="action-btn" href="index.php">Otvori pocetnu &rarr;</a>
        <a class="action-btn action-btn--muted" href="login.php">Prijava</a>
      </p>

      <p style="margin-top:2rem;color:#aaa;">
        <strong>Savjet:</strong> Nakon prve uspjesne prijave obrisi <code>install.php</code> ili premjesti izvan web-roota.
      </p>
    </section>
  </main>
</body>
</html>
