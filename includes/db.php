<?php
// Databaseverbinding via PDO (voorkomt SQL-injectie samen met prepared statements)
// PDO staat voor PHP Data Objects.
// geeft PDO je één consistente set aan methodes (->prepare(), ->execute(), ->fetch(), etc.) die voor meerdere databasesystemen werkt

// De inloggegevens staan niet in dit bestand, maar in het .env-bestand in de
// hoofdmap. Dat bestand staat in .gitignore, zodat de gegevens niet op GitHub
// terechtkomen. env.php laadt het .env-bestand (via de Composer-library
// vlucas/phpdotenv) en geeft ons de functie env() om waarden op te halen.
require_once __DIR__ . '/env.php';

$db_host = env('DB_HOST', 'localhost');
$db_naam = env('DB_NAAM', 'haaktracker');
$db_user = env('DB_GEBRUIKER', 'root');
$db_wachtwoord = env('DB_WACHTWOORD', 'root');

// Maak een PDO-object aan voor de databaseverbinding
try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_naam;charset=utf8mb4",
        $db_user,
        $db_wachtwoord,
        [
            // Zorg ervoor dat fouten worden weergegeven als uitzonderingen. 
            // Dit bepaalt wat er gebeurt als er iets misgaat bij een database-actie. 
            // PDO zegt niets. Een foute query levert gewoon false op, en als jij daar niet expliciet op controleert, gaat je script stil door alsof er niets aan de hand is met verwarrende bugs tot gevolg.
            // Met ERRMODE_EXCEPTION gooit PDO een uitzondering (PDOException) als er iets misgaat.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Stel de standaard fetch-modus in op associatieve arrays
            // Dit is dus waarom je in de rest van de code overal htmlspecialchars($project['naam']) gebruikt, dat is leesbaarder en minder foutgevoelig.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // Als de verbinding mislukt, geef een foutmelding en stop het script
    die('Databaseverbinding mislukt. Controleer of MySQL draait en of de database bestaat. Foutmelding: ' . htmlspecialchars($e->getMessage()));
}
