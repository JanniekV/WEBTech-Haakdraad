<?php
// Laadt het .env-bestand uit de hoofdmap van de website.
// .env bevat geheime gegevens (wachtwoorden) en staat daarom in .gitignore.
// De library vlucas/phpdotenv (via Composer geïnstalleerd) leest dat bestand
// en zet elke regel "SLEUTEL=waarde" klaar in $_ENV.

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    die('De map vendor ontbreekt. Voer "composer install" uit in de hoofdmap van de website.');
}
require_once $autoload;

// safeLoad() geeft geen foutmelding als .env niet bestaat; env() hieronder
// geeft dan gewoon de standaardwaarde terug.
Dotenv\Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();

// Handige hulpfunctie: env('DB_HOST', 'localhost') geeft de waarde uit .env,
// of de standaardwaarde (tweede argument, standaard null) als die ontbreekt.
function env(string $sleutel, $standaard = null)
{
    return $_ENV[$sleutel] ?? $standaard;
}
