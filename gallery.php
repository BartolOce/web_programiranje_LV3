<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Galerija slika';
$activePage = 'gallery';

// Auto-sync: dodaj nove slike iz /public/images/ u bazu (idempotentno)
sinkroniziraj_slike($pdo, __DIR__ . '/public/images', '/images/');

$slike = get_slike($pdo);
$prijavljen = is_logged_in();
$user = current_user();

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
  <h1>Galerija slika</h1>
  <p class="hero-subtitle">
    Pregledajte i <strong>ocijenite</strong> slike. Ocjene (1-5 zvjezdica) trajno se cuvaju u MySQL bazi.
    <?php if (!$prijavljen): ?>
      <br><small><a href="login.php">Prijavite se</a> za ocjenjivanje.</small>
    <?php endif; ?>
  </p>
</section>

<?php if ($prijavljen): ?>
  <p class="gallery-actions">
    <a href="myratings.php" class="action-btn action-btn--muted">Moje ocjene</a>
    <a href="izvoz_ocjena.php" class="action-btn action-btn--muted">⬇ Izvoz mojih ocjena (CSV)</a>
    <?php if (is_admin()): ?>
      <a href="dashboard.php#upload" class="action-btn">+ Upload slike (admin)</a>
    <?php endif; ?>
  </p>
<?php endif; ?>

<section class="galerija" id="galerija">

  <?php foreach ($slike as $s): ?>
    <?php
      $prosjek = $s['prosjek'] !== null ? number_format((float)$s['prosjek'], 2) : null;
      $brojOc  = (int)$s['broj_ocjena'];
      $mojaOc  = $prijavljen ? moja_ocjena($pdo, (int)$user['id'], (int)$s['id']) : null;
      $mojaVrijednost = $mojaOc ? (int)$mojaOc['ocjena'] : 0;
      $idSlike = (int)$s['id'];
    ?>
    <figure class="galerija_slika gallery-card">
      <a class="image-popup-vertical-fit" href="#lightbox-<?= $idSlike ?>" title="<?= e($s['opis'] ?? $s['naziv_datoteke']) ?>">
        <img src="<?= e($s['putanja']) ?>" alt="<?= e($s['opis'] ?? $s['naziv_datoteke']) ?>" loading="lazy">
      </a>
      <figcaption><?= e($s['opis'] ?? $s['naziv_datoteke']) ?></figcaption>

      <div class="rating-block">
        <?php if ($prosjek !== null): ?>
          <div class="prosjek-ocjena" title="<?= $brojOc ?> korisnika">
            ⭐ <strong><?= $prosjek ?></strong> / 5
            <small>(<?= $brojOc ?>)</small>
          </div>
        <?php else: ?>
          <div class="prosjek-ocjena prosjek-ocjena--empty">Jos nema ocjena</div>
        <?php endif; ?>

        <?php if ($prijavljen): ?>
          <form method="post" action="ocjeni.php" class="zvjezdice-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id_slika" value="<?= $idSlike ?>">

            <div class="zvjezdice" role="radiogroup" aria-label="Ocjena slike">
              <?php for ($i = 5; $i >= 1; $i--): ?>
                <input type="radio" id="oc-<?= $idSlike ?>-<?= $i ?>" name="ocjena" value="<?= $i ?>"
                       <?= $mojaVrijednost === $i ? 'checked' : '' ?>>
                <label for="oc-<?= $idSlike ?>-<?= $i ?>" title="<?= $i ?> zvjezdica">★</label>
              <?php endfor; ?>
            </div>

            <input type="text" name="komentar" placeholder="Komentar (neobavezno)" maxlength="500"
                   value="<?= e($mojaOc['komentar'] ?? '') ?>" class="komentar-input">

            <button type="submit" class="row-btn row-btn--add">
              <?= $mojaOc ? 'Azuriraj ocjenu' : 'Ocijeni' ?>
            </button>
          </form>
        <?php endif; ?>
      </div>
    </figure>
  <?php endforeach; ?>

</section>

<!-- Lightbox -->
<?php foreach ($slike as $s): ?>
  <div id="lightbox-<?= (int)$s['id'] ?>" class="lightbox">
    <a href="#galerija" class="lightbox-backdrop"></a>
    <div class="lightbox-content">
      <a href="#galerija" class="lightbox-close" aria-label="Zatvori">&times;</a>
      <img src="<?= e($s['putanja']) ?>" alt="<?= e($s['opis'] ?? '') ?>" class="lightbox-img" loading="lazy">
    </div>
  </div>
<?php endforeach; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
