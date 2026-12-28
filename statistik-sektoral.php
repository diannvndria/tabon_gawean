<?php
require_once __DIR__ . '/auth.php';
wajib_login();
header('Location: divisi.php?slug=statistik-sektoral');
exit;
