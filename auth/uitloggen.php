<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
require __DIR__ . '/../includes/auth.php';

// Alle sessiegegevens wissen en de sessie zelf vernietigen, zodat de
// gebruiker echt is uitgelogd en niet zomaar terug kan via bijvoorbeeld de
// terugknop van de browser.
$_SESSION = [];
session_destroy();

header('Location: inloggen.php');
exit;
