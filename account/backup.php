<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
vereis_login();

$paginatitel = 'Back-up maken';

// Genereert een .sql-bestand met alleen de gegevens van deze ene gebruiker
// (dus geen andere accounts, en ook geen wachtwoorden), en stuurt dat direct
// als download naar de browser. Deze functie stopt het script zelf (via
// exit), dus alles hierna wordt alleen uitgevoerd als er NIET wordt gedownload.
function stuur_backup_als_download(PDO $pdo, int $gebruiker_id, string $gebruikersnaam): void
{
    // Deze headers vertellen de browser: behandel dit niet als een webpagina,
    // maar bied het aan als bestand om op te slaan (Content-Disposition:
    // attachment), met de meegegeven bestandsnaam.
    $bestandsnaam = 'haakdraad-backup-' . date('Y-m-d') . '.sql';
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $bestandsnaam . '"');

    echo "-- Back-up van Haakdraad-account \"{$gebruikersnaam}\"\n";
    echo "-- Aangemaakt op: " . date('Y-m-d H:i:s') . "\n";
    echo "-- Bevat alleen jouw eigen patronen, projecten en prioriteitenlijst.\n";
    echo "-- Importeren kan via phpMyAdmin (tabblad 'Importeren') in een database\n";
    echo "-- met hetzelfde tabelschema (zie database.sql).\n\n";

    // Patronen vóór projecten exporteren, want projecten verwijzen naar patronen
    // (patroon_id) — bij het importeren moeten de patronen dus al bestaan.
    schrijf_tabel_als_sql($pdo, 'patronen', $gebruiker_id);
    schrijf_tabel_als_sql($pdo, 'projecten', $gebruiker_id);
    schrijf_tabel_als_sql($pdo, 'prioriteiten', $gebruiker_id);

    exit;
}

// Haalt alle rijen van één tabel op die bij deze gebruiker horen, en schrijft
// ze weg als kant-en-klare INSERT-statements.
function schrijf_tabel_als_sql(PDO $pdo, string $tabel, int $gebruiker_id): void
{
    $stmt = $pdo->prepare("SELECT * FROM {$tabel} WHERE gebruiker_id = ?");
    $stmt->execute([$gebruiker_id]);
    $rijen = $stmt->fetchAll();

    if (empty($rijen)) {
        return; // niets te exporteren voor deze tabel
    }

    echo "-- Tabel: {$tabel}\n";
    foreach ($rijen as $rij) {
        $kolommen = array_keys($rij);

        // PDO::quote() plaatst hier veilige aanhalingstekens om elke waarde
        // heen (en escaped speciale tekens erin), zodat de waarde letterlijk
        // in een SQL-bestand geplakt kan worden. Dit is iets anders dan de
        // prepared statements die je elders in de site ziet: dáár voorkomt
        // een placeholder (:naam) dat gebruikersinvoer met de query vermengt
        // tijdens het UITVOEREN ervan; hier bouwen we alleen platte TEKST
        // voor een exportbestand, dus quote() is hiervoor de juiste tool.
        $waarden = array_map(function ($waarde) use ($pdo) {
            return $waarde === null ? 'NULL' : $pdo->quote($waarde);
        }, array_values($rij));

        echo "INSERT INTO {$tabel} (" . implode(', ', $kolommen) . ") VALUES (" . implode(', ', $waarden) . ");\n";
    }
    echo "\n";
}

// --- Terugzetten (import) ---

// Ontleedt de tekst tussen de haakjes van "VALUES (...)" in losse waarden.
// Dit is geen algemene SQL-parser, maar is specifiek geschreven voor het
// formaat dat schrijf_tabel_als_sql() hierboven zelf produceert: elke waarde
// is óf het woord NULL, óf een tekst tussen enkele aanhalingstekens. We lopen
// teken voor teken door de tekst heen, en houden bij of we ons wel of niet
// tussen aanhalingstekens bevinden — een komma binnen aanhalingstekens (bv.
// in een notitie) mag namelijk niet als scheidingsteken worden gezien.
function parse_sql_waarden(string $tekst): array
{
    $ruwe_waarden = [];
    $huidig = '';
    $in_string = false;
    $lengte = strlen($tekst);

    for ($i = 0; $i < $lengte; $i++) {
        $teken = $tekst[$i];

        if ($in_string) {
            // Een backslash betekent "het volgende teken is ge-escaped" (bv.
            // \' voor een aanhalingsteken dat bij de tekst zelf hoort) — dat
            // volgende teken nemen we dus altijd gewoon mee, ongeacht wat het is.
            if ($teken === '\\' && $i + 1 < $lengte) {
                $huidig .= $teken . $tekst[$i + 1];
                $i++;
                continue;
            }
            if ($teken === "'") {
                $in_string = false;
            }
            $huidig .= $teken;
            continue;
        }

        if ($teken === "'") {
            $in_string = true;
            $huidig .= $teken;
            continue;
        }

        if ($teken === ',') {
            $ruwe_waarden[] = trim($huidig);
            $huidig = '';
            continue;
        }

        $huidig .= $teken;
    }
    if (trim($huidig) !== '') {
        $ruwe_waarden[] = trim($huidig);
    }

    // Elke ruwe waarde omzetten naar een echte PHP-waarde: NULL wordt null,
    // en van een aanhalingsteken-string halen we de buitenste quotes af en
    // maken we de escaping (\', \\, \n, ...) weer ongedaan.
    return array_map(function (string $ruw) {
        if (strtoupper($ruw) === 'NULL') {
            return null;
        }
        $binnen = substr($ruw, 1, -1); // buitenste ' aan begin en eind weghalen
        return strtr($binnen, [
            "\\\\" => '\\', "\\'" => "'", '\\"' => '"',
            "\\n" => "\n", "\\r" => "\r", "\\0" => "\0", "\\Z" => "\x1a",
        ]);
    }, $ruwe_waarden);
}

// Zoekt in de inhoud van een geüpload back-upbestand naar herkenbare
// INSERT-statements en voert die veilig uit — nooit de ruwe tekst van het
// bestand zelf als SQL uitvoeren. Alles wat niet exact aan het verwachte
// patroon voldoet (dus ook opzettelijk schadelijke statements als DROP TABLE
// of UPDATE) wordt simpelweg genegeerd: het wordt nooit uitgevoerd.
function verwerk_backup_bestand(PDO $pdo, int $gebruiker_id, string $inhoud): array
{
    $toegestane_tabellen = ['patronen', 'projecten', 'prioriteiten'];
    $inhoud = str_replace("\r\n", "\n", $inhoud); // Windows-regeleinden gelijktrekken aan Unix-stijl

    $geimporteerd = 0;
    $overgeslagen = 0;

    $patroon = '/^INSERT INTO (' . implode('|', $toegestane_tabellen) . ')\s*\(([^)]+)\)\s*VALUES\s*\((.*)\);\s*$/mi';
    preg_match_all($patroon, $inhoud, $overeenkomsten, PREG_SET_ORDER);

    foreach ($overeenkomsten as $match) {
        $tabel = strtolower($match[1]);
        $kolommen = array_map('trim', explode(',', $match[2]));
        $waarden = parse_sql_waarden($match[3]);

        if (count($kolommen) !== count($waarden)) {
            $overgeslagen++;
            continue; // kolommen en waarden komen niet overeen, iets klopt niet aan dit statement
        }

        $rij = array_combine($kolommen, $waarden);

        // Cruciale beveiligingsstap: ongeacht welke gebruiker_id in het
        // bestand staat, wordt die altijd overschreven met de ID van de
        // gebruiker die nu is ingelogd. Zo kan niemand via een aangepast
        // back-upbestand data onder andermans account plaatsen.
        if (array_key_exists('gebruiker_id', $rij)) {
            $rij['gebruiker_id'] = $gebruiker_id;
        }

        $kolomnamen = array_keys($rij);
        $placeholders = array_map(fn($naam) => ':' . $naam, $kolomnamen);

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO {$tabel} (" . implode(', ', $kolomnamen) . ") VALUES (" . implode(', ', $placeholders) . ")"
            );
            $stmt->execute($rij);
            $geimporteerd++;
        } catch (PDOException $e) {
            // Meestal een dubbele primaire sleutel (dit item staat al in de
            // database) of een ontbrekende koppeling (bv. het patroon waar dit
            // project naar verwijst is net overgeslagen). We slaan dan alleen
            // deze ene rij over, in plaats van het hele bestand te laten mislukken.
            $overgeslagen++;
        }
    }

    return ['geimporteerd' => $geimporteerd, 'overgeslagen' => $overgeslagen];
}

$import_resultaat = null;
$import_fout = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['backup_bestand'])) {
    $bestand = $_FILES['backup_bestand'];

    if ($bestand['error'] !== UPLOAD_ERR_OK) {
        $import_fout = 'Het bestand kon niet worden geüpload. Probeer het opnieuw.';
    } elseif (strtolower(pathinfo($bestand['name'], PATHINFO_EXTENSION)) !== 'sql') {
        $import_fout = 'Kies een .sql-bestand, zoals je eerder hebt gedownload.';
    } elseif ($bestand['size'] > 2 * 1024 * 1024) {
        $import_fout = 'Dit bestand is groter dan verwacht voor een back-up (max. 2 MB).';
    } else {
        $inhoud = file_get_contents($bestand['tmp_name']);
        $import_resultaat = verwerk_backup_bestand($pdo, $_SESSION['gebruiker_id'], $inhoud);
    }
}

// Als er om de daadwerkelijke download wordt gevraagd (via ?download=1 in de
// URL), genereren we het bestand en stopt het script. Zonder die parameter
// toont de pagina gewoon de uitleg + downloadknop hieronder.
if (isset($_GET['download'])) {
    stuur_backup_als_download($pdo, $_SESSION['gebruiker_id'], $_SESSION['gebruikersnaam']);
}

require __DIR__ . '/../includes/header.php';
?>

<section class="sectie">
    <h1>Back-up maken</h1>
    <p>
        Download een back-up van al je eigen patronen, projecten en je
        prioriteitenlijst als één <code>.sql</code>-bestand. Dit bestand
        bevat geen gegevens van andere gebruikers en ook geen wachtwoorden.
    </p>
    <a href="backup.php?download=1" class="knop" id="downloadKnop">Download back-up (.sql)</a>
    <!-- Lege container: hier zet script.js meteen na de klik de succesmelding
         in, want een download ververst de pagina niet (zie script.js). -->
    <div id="downloadMelding"></div>
</section>

<section class="sectie">
    <h2>Back-up terugzetten</h2>
    <p>
        Upload hier een eerder gedownload <code>.sql</code>-back-upbestand om
        de patronen, projecten en prioriteitenlijst die erin staan weer toe
        te voegen aan je huidige account. Bestaande items met hetzelfde id
        worden overgeslagen (niet overschreven), dus dit is vooral bedoeld om
        een back-up terug te zetten op een lege, nieuwe installatie.
    </p>

    <?php if ($import_fout): ?>
        <div class="melding fout"><?= htmlspecialchars($import_fout) ?></div>
    <?php elseif ($import_resultaat !== null): ?>
        <div class="melding succes">
            <?= $import_resultaat['geimporteerd'] ?> item(s) geïmporteerd.
            <?php if ($import_resultaat['overgeslagen'] > 0): ?>
                <?= $import_resultaat['overgeslagen'] ?> item(s) overgeslagen (stonden al in de database of konden niet worden gekoppeld).
            <?php endif; ?>
            <span class="spat" style="--hoek:0deg; --dot-kleur:#A63D40;"></span>
            <span class="spat" style="--hoek:45deg; --dot-kleur:#C98A3B;"></span>
            <span class="spat" style="--hoek:90deg; --dot-kleur:#4C6444;"></span>
            <span class="spat" style="--hoek:135deg; --dot-kleur:#4A6FA5;"></span>
            <span class="spat" style="--hoek:225deg; --dot-kleur:#C98A3B;"></span>
            <span class="spat" style="--hoek:270deg; --dot-kleur:#A63D40;"></span>
        </div>
    <?php endif; ?>

    <form class="formulier" method="post" action="backup.php" enctype="multipart/form-data">
        <div class="form-veld">
            <label for="backup_bestand">Back-upbestand (.sql)</label>
            <input type="file" id="backup_bestand" name="backup_bestand" accept=".sql" required>
        </div>
        <button type="submit" class="knop">Importeren</button>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
