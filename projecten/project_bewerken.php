<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
// Databaseverbinding laden en de paginatitel instellen vóórdat de gedeelde header wordt ingeladen (header.php gebruikt $paginatitel voor de <title>-tag)
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
vereis_login();

$paginatitel = 'Project bewerken';

//!$id || !ctype_digit((string)$id): een dubbele controle. !$id vangt de situatie op dat er helemaal geen id is meegegeven. ctype_digit() checkt of een string uitsluitend uit cijfers bestaat dit voorkomt dat iemand met een aangepaste URL zoiets als ?id=abc of ?id=1; DROP TABLE zou kunnen proberen. (string)$id zet de waarde eerst om naar een string, omdat ctype_digit() dat als input verwacht.
$id = $_GET['id'] ?? $_POST['id'] ?? null;
if (!$id || !ctype_digit((string)$id)) {
    //als de Id ongeldig is wordt je teruggestuurd naar de projecten.php pagina.
    header('Location: projecten.php');
    exit;
}
$id = (int)$id;

//haalt van alle patronen van de ingelogde gebruiker de id en naam op, zodat deze in het select-element kan worden weergegeven. De resultaten worden gesorteerd op naam.
$stmt = $pdo->prepare("SELECT id, naam FROM patronen WHERE gebruiker_id = ? ORDER BY naam");
$stmt->execute([$_SESSION['gebruiker_id']]);
$patronen = $stmt->fetchAll();

//als eerste wordt er gekeken of het formulier is ingediend en of de actie "verwijderen" is. Als dat zo is, wordt het project verwijderd uit de database en wordt de gebruiker teruggestuurd naar de projecten.php pagina.
//AND gebruiker_id = ? voorkomt dat iemand het project van een andere gebruiker kan verwijderen door simpelweg een ander id in de URL te zetten — zonder deze check zou alleen de geldigheid van het id worden gecontroleerd, niet het eigendom ervan.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['actie'] ?? '') === 'verwijderen') {
    $stmt = $pdo->prepare("DELETE FROM projecten WHERE id = ? AND gebruiker_id = ?");
    $stmt->execute([$id, $_SESSION['gebruiker_id']]);
    zet_flash_bericht('Project verwijderd.');
    header('Location: projecten.php');
    exit;
}

$fouten = [];
$succes = false;
$invoer = [];

//als het formulier is ingediend en de actie "bijwerken" is, worden de ingevoerde waarden gevalideerd. Als er geen fouten zijn, wordt het patroon bijgewerkt in de database en wordt $succes op true gezet.
//diverse gegevens validaties
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['actie'] ?? '') === 'bijwerken') {
    $invoer = [
        'naam' => trim($_POST['naam'] ?? ''),
        'status' => trim($_POST['status'] ?? 'wip'),
        'garen' => trim($_POST['garen'] ?? ''),
        'garenkleur' => trim($_POST['garenkleur'] ?? '#A63D40'),
        'haaknaaldmaat' => trim($_POST['haaknaaldmaat'] ?? ''),
        'patroon_id' => trim($_POST['patroon_id'] ?? ''),
        'startdatum' => trim($_POST['startdatum'] ?? ''),
        'einddatum' => trim($_POST['einddatum'] ?? ''),
        'notities' => trim($_POST['notities'] ?? ''),
    ];

    if ($invoer['naam'] === '' || mb_strlen($invoer['naam']) > 100) {
        $fouten['naam'] = 'Vul een projectnaam in (max. 100 tekens).';
    }
    if ($invoer['garen'] === '') {
        $fouten['garen'] = 'Vul in welk garen je gebruikt.';
    }
    if (!is_numeric($invoer['haaknaaldmaat']) || $invoer['haaknaaldmaat'] <= 0 || $invoer['haaknaaldmaat'] > 25) {
        $fouten['haaknaaldmaat'] = 'Vul een geldige haaknaaldmaat in.';
    }
    if ($invoer['startdatum'] === '' || !strtotime($invoer['startdatum'])) {
        $fouten['startdatum'] = 'Vul een geldige startdatum in.';
    }

    //als er geen fouten zijn, wordt het project bijgewerkt in de database met behulp van een prepared statement. De waarden worden gebonden aan de parameters in de SQL-query en uitgevoerd. Als de update succesvol is, wordt $succes op true gezet.
    //AND gebruiker_id=:gebruiker_id zorgt er ook hier voor dat je nooit het project van iemand anders kunt bijwerken.
    if (empty($fouten)) {
        $stmt = $pdo->prepare(
            "UPDATE projecten SET naam=:naam, status=:status, garen=:garen, garenkleur=:garenkleur,
             haaknaaldmaat=:haaknaaldmaat, patroon_id=:patroon_id, startdatum=:startdatum,
             einddatum=:einddatum, notities=:notities WHERE id=:id AND gebruiker_id=:gebruiker_id"
        );
        $stmt->execute([
            ':naam' => $invoer['naam'], ':status' => $invoer['status'], ':garen' => $invoer['garen'],
            ':garenkleur' => $invoer['garenkleur'], ':haaknaaldmaat' => $invoer['haaknaaldmaat'],
            ':patroon_id' => $invoer['patroon_id'] === '' ? null : (int)$invoer['patroon_id'],
            ':startdatum' => $invoer['startdatum'],
            ':einddatum' => $invoer['einddatum'] === '' ? null : $invoer['einddatum'],
            ':notities' => $invoer['notities'] === '' ? null : $invoer['notities'],
            ':id' => $id,
            ':gebruiker_id' => $_SESSION['gebruiker_id'],
        ]);
        $succes = true;
    }
}

// Huidige gegevens ophalen (na eventuele update opnieuw, zodat de weergave klopt)
// Ook hier weer AND gebruiker_id = ?, zodat je nooit het project van iemand anders te zien krijgt, zelfs niet als je het id in de URL raadt.
$stmt = $pdo->prepare("SELECT * FROM projecten WHERE id = ? AND gebruiker_id = ?");
$stmt->execute([$id, $_SESSION['gebruiker_id']]);
$project = $stmt->fetch();

if (!$project) {
    header('Location: projecten.php');
    exit;
}
if (!empty($fouten)) {
    $project = array_merge($project, $invoer);
}

require __DIR__ . '/../includes/header.php';
?>

<section class="sectie">
    <h1>Project bewerken</h1>

    <?php if ($succes): ?>
        <div class="melding succes">
            Wijzigingen opgeslagen. <a href="projecten.php">Terug naar overzicht</a>.
            <span class="spat" style="--hoek:0deg; --dot-kleur:#A63D40;"></span>
            <span class="spat" style="--hoek:45deg; --dot-kleur:#C98A3B;"></span>
            <span class="spat" style="--hoek:90deg; --dot-kleur:#4C6444;"></span>
            <span class="spat" style="--hoek:135deg; --dot-kleur:#4A6FA5;"></span>
            <span class="spat" style="--hoek:225deg; --dot-kleur:#C98A3B;"></span>
            <span class="spat" style="--hoek:270deg; --dot-kleur:#A63D40;"></span>
        </div>
    <?php endif; ?>
    <?php if (!empty($fouten)): ?>
        <div class="melding fout">Controleer de gemarkeerde velden hieronder.</div>
    <?php endif; ?>

    <!-- Beide formulieren sturen naar dezelfde pagina (patroon_bewerken.php?id=...), maar het verborgen veld <input type="hidden" name="actie" value="..."> vertelt de PHP-code bovenaan welke van de twee acties (bijwerken/verwijderen) er is ingestuurd. -->
    <form class="formulier" method="post" action="project_bewerken.php?id=<?= $id ?>">
        <input type="hidden" name="actie" value="bijwerken">
        <input type="hidden" name="id" value="<?= $id ?>">

        <!-- Diverse velden waar gegevens ingevoerd kunnen worden deze worden ook gecontroleerd op fouten en als er fouten zijn worden deze weergegeven onder het veld. De velden zijn ook voorzien van de huidige waarden van het project zodat de gebruiker kan zien wat er al is ingevuld. -->
        <div class="form-veld">
            <label for="naam">Projectnaam *</label>
            <input type="text" id="naam" name="naam" maxlength="100" required value="<?= htmlspecialchars($project['naam']) ?>">
            <?php if (isset($fouten['naam'])): ?><p class="form-fout"><?= $fouten['naam'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="status">Status *</label>
            <select id="status" name="status">
                <option value="todo" <?= $project['status'] === 'todo' ? 'selected' : '' ?>>To-Do (nog niet begonnen)</option>
                <option value="wip" <?= $project['status'] === 'wip' ? 'selected' : '' ?>>Onderhanden</option>
                <option value="voltooid" <?= $project['status'] === 'voltooid' ? 'selected' : '' ?>>Voltooid</option>
            </select>
        </div>

        <div class="form-veld">
            <label for="garen">Garen *</label>
            <input type="text" id="garen" name="garen" required value="<?= htmlspecialchars($project['garen']) ?>">
            <?php if (isset($fouten['garen'])): ?><p class="form-fout"><?= $fouten['garen'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="garenkleur">Garenkleur</label>
            <input type="color" id="garenkleur" name="garenkleur" value="<?= htmlspecialchars($project['garenkleur']) ?>">
        </div>

        <div class="form-veld">
            <label for="haaknaaldmaat">Haaknaaldmaat (mm) *</label>
            <input type="number" step="0.1" min="0.1" max="25" id="haaknaaldmaat" name="haaknaaldmaat" required value="<?= htmlspecialchars($project['haaknaaldmaat']) ?>">
            <?php if (isset($fouten['haaknaaldmaat'])): ?><p class="form-fout"><?= $fouten['haaknaaldmaat'] ?></p><?php endif; ?>
        </div>

        <!-- Patroon is optioneel, dus er is een select-element met een lege optie voor "Geen patroon gekoppeld". Als er een patroon is gekoppeld, wordt deze geselecteerd in de dropdown. De lijst met patronen wordt opgehaald uit de database en weergegeven in het select-element. -->
        <div class="form-veld">
            <label for="patroon_id">Patroon</label>
            <select id="patroon_id" name="patroon_id">
                <option value="">— Geen patroon gekoppeld —</option>
                <?php foreach ($patronen as $patroon): ?>
                    <option value="<?= $patroon['id'] ?>" <?= $project['patroon_id'] == $patroon['id'] ? 'selected' : '' ?>><?= htmlspecialchars($patroon['naam']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-veld">
            <label for="startdatum">Startdatum *</label>
            <input type="date" id="startdatum" name="startdatum" required value="<?= htmlspecialchars($project['startdatum']) ?>">
            <?php if (isset($fouten['startdatum'])): ?><p class="form-fout"><?= $fouten['startdatum'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="einddatum">Einddatum</label>
            <input type="date" id="einddatum" name="einddatum" value="<?= htmlspecialchars($project['einddatum'] ?? '') ?>">
        </div>

        <div class="form-veld">
            <label for="notities">Notities</label>
            <textarea id="notities" name="notities" rows="3"><?= htmlspecialchars($project['notities'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="knop">Wijzigingen opslaan</button>
    </form>

    <!-- dubbel check als je wilt verwijderen  -->
    <form method="post" action="project_bewerken.php?id=<?= $id ?>" style="margin-top: 16px;" onsubmit="return confirm('Weet je zeker dat je dit project wilt verwijderen?');">
        <input type="hidden" name="actie" value="verwijderen">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit" class="knop secundair">Project verwijderen</button>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
