<?php
require 'includes/auth.php';

// Alle sessiegegevens wissen en de sessie zelf vernietigen, zodat de
// gebruiker echt is uitgelogd en niet zomaar terug kan via bijvoorbeeld de
// terugknop van de browser.
$_SESSION = [];
session_destroy();

header('Location: inloggen.php');
exit;
