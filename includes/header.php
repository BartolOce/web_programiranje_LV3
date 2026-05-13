<?php
if (!defined('CINEBASE_APP')) {
    define('CINEBASE_APP', true);
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$activePage = $activePage ?? '';
$pageTitle = $pageTitle ?? 'CineBase';
$user = current_user();
$flash = flash_pop();
?>
<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="CineBase - filmska baza i galerija slika s PHP/MySQL backendom (LV4).">
  <title><?= e($pageTitle) ?> &middot; CineBase</title>
  <link rel="stylesheet" href="public/style/style.css">
  <link rel="stylesheet" href="public/style/style_slike.css">
  <link rel="stylesheet" href="public/style/style_lv4.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
</head>
<body>

  <header class="site-header">
    <div class="header-inner">
      <div class="logo">
        <span class="logo-icon">🎬</span>
        <span class="logo-text">Cine<strong>Base</strong></span>
      </div>
      <div class="nav-toggle-wrapper">
        <label for="nav-toggle" class="nav-toggle-btn" aria-label="Otvori navigaciju">&#9776; Menu</label>
      </div>
    </div>

    <input type="checkbox" id="nav-toggle" class="nav-checkbox" aria-hidden="true">

    <nav class="primary-nav" aria-label="Primarna navigacija">
      <ul>
        <li><a href="index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">Početna</a></li>
        <li><a href="films.php" class="<?= $activePage === 'films' ? 'active' : '' ?>">Filmovi</a></li>
        <li><a href="public/grafikon.html">Grafikoni</a></li>
        <li><a href="gallery.php" class="<?= $activePage === 'gallery' ? 'active' : '' ?>">Galerija</a></li>
        <?php if (is_logged_in()): ?>
          <li><a href="moja_videoteka.php" class="<?= $activePage === 'videoteka' ? 'active' : '' ?>">Moja videoteka</a></li>
          <li><a href="myratings.php" class="<?= $activePage === 'myratings' ? 'active' : '' ?>">Moje ocjene</a></li>
          <?php if (is_admin()): ?>
            <li><a href="dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">Admin</a></li>
          <?php endif; ?>
          <li class="nav-user">👤 <?= e($user['korisnicko_ime']) ?> &middot; <a href="logout.php">Odjava</a></li>
        <?php else: ?>
          <li><a href="login.php" class="<?= $activePage === 'login' ? 'active' : '' ?>">Prijava</a></li>
          <li><a href="register.php" class="<?= $activePage === 'register' ? 'active' : '' ?>">Registracija</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main class="site-main">

    <?php if (!empty($flash)): ?>
      <div class="flash-stack">
        <?php foreach ($flash as $f): ?>
          <div class="flash flash--<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
