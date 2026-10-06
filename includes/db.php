<?php
// Databaseverbinding via PDO (voorkomt SQL-injectie samen met prepared statements)
// PDO staat voor PHP Data Objects.
// geeft PDO je één consistente set aan methodes (->prepare(), ->execute(), ->fetch(), etc.) die voor meerdere databasesystemen werkt

// De inloggegevens staan niet meer in dit bestand, maar in db_config.php. Dat
// bestand staat in .gitignore, zodat de gegevens niet op GitHub terechtkomen.
// Bestaat het bestand niet (bijvoorbeeld na een verse clone van GitHub), dan
// krijg je een duidelijke melding in plaats van een onbegrijpelijke fout.
if (!file_exists(__DIR__ . '/db_config.php')) {
    die('db_config.php ontbreekt. Kopieer includes/db_config.example.php naar includes/db_config.php en vul je databasegegevens in.');
}
// require geeft de array terug die db_config.php met "return" teruggeeft
$config = require __DIR__ . '/db_config.php';

$db_host = $config['host'];
$db_naam = $config['naam'];
$db_user = $config['gebruiker'];
$db_wachtwoord = $config['wachtwoord'];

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
