<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$user = current_user();

$pageTitle = 'Moja videoteka';
$activePage = 'videoteka';

// ----- Obrada POST akcija (add / remove) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        flash_set('error', 'CSRF token nije ispravan.');
        redirect('moja_videoteka.php');
    }

    $action  = $_POST['action'] ?? '';
    $idFilm  = filter_input(INPUT_POST, 'id_film', FILTER_VALIDATE_INT);
    $back    = $_POST['back'] ?? 'moja_videoteka.php';

    if ($idFilm) {
        if ($action === 'add') {
            $film = get_film($pdo, $idFilm);
            if (!$film) {
                flash_set('error', 'Film ne postoji.');
            } else {
                $rezultat = dodaj_u_videoteku($pdo, (int)$user['id'], $idFilm);
                if ($rezultat === 'duplikat') {
                    flash_set('info', 'Film "' . $film['naslov'] . '" je vec u tvojoj videoteci.');
                } else {
                    if ((float)$film['ocjena'] < 5.0) {
                        flash_set('warning', '⚠️ Ovaj film ("' . $film['naslov'] . '") ima nisku prosjecnu ocjenu (' . number_format((float)$film['ocjena'], 1) . ') &ndash; jeste li sigurni da ga zelite gledati?');
                    } else {
                        flash_set('success', 'Film "' . $film['naslov'] . '" dodan u videoteku.');
                    }
                }
            }
        } elseif ($action === 'remove') {
            ukloni_iz_videoteke($pdo, (int)$user['id'], $idFilm);
            flash_set('success', 'Film uklonjen iz videoteke.');
        }
    }

    redirect($back);
}

$videoteka = videoteka_korisnika($pdo, (int)$user['id']);
$niskeOcjene = array_filter($videoteka, fn($f) => (float)$f['ocjena'] < 5.0);

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
  <h1>Moja videoteka</h1>
  <p class="hero-subtitle">Trajno spremljen popis filmova (tablica <code>zeljeni_filmovi</code>) za korisnika <strong><?= e($user['korisnicko_ime']) ?></strong>.</p>
</section>

<?php if (!empty($niskeOcjene)): ?>
  <div class="warning-box">
    <strong>⚠️ Upozorenje:</strong> U vasoj videoteci nalaze se filmovi s niskom prosjecnom ocjenom (&lt; 5.0):
    <?= e(implode(', ', array_map(fn($f) => $f['naslov'], $niskeOcjene))) ?>
  </div>
<?php endif; ?>

<section class="table-article">
  <?php if (!$videoteka): ?>
    <p>Vasa videoteka je trenutno prazna. Otvorite <a href="films.php">popis filmova</a> i kliknite "+ Videoteka".</p>
  <?php else: ?>
    <div class="table-wrapper">
      <table class="movies-table">
        <caption>Ukupno: <?= count($videoteka) ?> filmova</caption>
        <thead>
          <tr>
            <th>Naslov</th><th>Godina</th><th>Zanr</th><th>Trajanje</th>
            <th>Ocjena</th><th>Dodano</th><th>Akcije</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($videoteka as $f): ?>
            <?php $oc = (float)$f['ocjena']; $cls = $oc >= 9 ? 'top' : ($oc >= 8.5 ? 'mid' : ($oc < 5 ? 'low' : '')); ?>
            <tr>
              <td><a href="film.php?id=<?= (int)$f['id'] ?>"><?= e($f['naslov']) ?></a></td>
              <td><?= (int)$f['godina'] ?></td>
              <td><?= e($f['zanr']) ?></td>
              <td><?= (int)$f['trajanje_min'] ?> min</td>
              <td class="rating <?= $cls ?>"><?= number_format($oc, 1) ?></td>
              <td><?= e($f['dodano']) ?></td>
              <td>
                <form method="post" action="moja_videoteka.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="id_film" value="<?= (int)$f['id'] ?>">
                  <button class="row-btn row-btn--danger">Ukloni</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
