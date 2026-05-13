<?php
define('CINEBASE_APP', true);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

logout_user();
flash_set('info', 'Odjavljeni ste.');
redirect('index.php');
