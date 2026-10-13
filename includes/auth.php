<?php
// Start de PHP-sessie (of hervat een al bestaande). Dit moet gebeuren vóórdat
// er ook maar iets van HTML is verstuurd, dus dit bestand wordt altijd als
// eerste (vlak na db.php) ingeladen, bovenaan elke pagina.
session_start();

// Is er momenteel iemand ingelogd in deze sessie? We zetten bij het inloggen
// $_SESSION['gebruiker_id'] — zolang die bestaat, beschouwen we de bezoeker
// als ingelogd.
function ingelogd(): bool
{
    return isset($_SESSION['gebruiker_id']);
}

// Stuurt niet-ingelogde bezoekers direct door naar de inlogpagina. Roep deze
// functie aan bovenaan elke pagina die alleen voor ingelogde gebruikers
// toegankelijk mag zijn (dus alle pagina's behalve inloggen.php en
// registreren.php zelf).
function vereis_login(): void
{
    if (!ingelogd()) {
        header('Location: ' . ($GLOBALS['basis'] ?? '') . 'auth/inloggen.php');
        exit;
    }
}

// Slaat een korte succesmelding op die pas op de VOLGENDE pagina wordt
// getoond. Dit heet een "flash message" en is nodig bij acties die eindigen
// met een header('Location: ...')-redirect (zoals verwijderen): je kunt op
// dat moment zelf geen HTML meer tonen, dus bewaar je de tekst in de sessie
// en laat je 'm op de pagina waar je naartoe stuurt weer zien.
function zet_flash_bericht(string $bericht): void
{
    $_SESSION['flash_bericht'] = $bericht;
}

// Haalt de eventueel opgeslagen flash-melding op, en wist 'm meteen weer uit
// de sessie. Dat "meteen wissen" is essentieel: zo verschijnt de melding
// precies één keer (op de eerstvolgende pagina), en niet ook nog een keer
// als je daarna de pagina ververst of ergens anders naartoe navigeert.
function haal_flash_bericht(): ?string
{
    if (!isset($_SESSION['flash_bericht'])) {
        return null;
    }
    $bericht = $_SESSION['flash_bericht'];
    unset($_SESSION['flash_bericht']);
    return $bericht;
}
