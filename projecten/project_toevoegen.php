<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
vereis_login();

$paginatitel = 'Project toevoegen';

$fouten = [];
$succes = false;

// Waarden onthouden bij een foutieve invoer, zodat het formulier niet leeg wordt
$invoer = [
    'naam' => '', 'status' => 'todo', 'garen' => '', 'garenkleur' => '#A63D40',
    'haaknaaldmaat' => '', 'patroon_id' => '', 'startdatum' => '', 'einddatum' => '', 'notities' => ''
];

// Alleen de patronen van de ingelogde gebruiker in de dropdown tonen
$stmt = $pdo->prepare("SELECT id, naam FROM patronen WHERE gebruiker_id = ? ORDER BY naam");
$stmt->execute([$_SESSION['gebruiker_id']]);
$patronen = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($invoer as $veld => $default) {
        $invoer[$veld] = trim($_POST[$veld] ?? '');
    }

    // Gegevens validatie
    if ($invoer['naam'] === '' || mb_strlen($invoer['naam']) > 100) {
        $fouten['naam'] = 'Vul een projectnaam in (max. 100 tekens).';
    }
    if (!in_array($invoer['status'], ['todo', 'wip', 'voltooid'], true)) {
        $fouten['status'] = 'Kies een geldige status.';
    }
    if ($invoer['garen'] === '') {
        $fouten['garen'] = 'Vul in welk garen je gebruikt.';
    }
    //Controleert of de kleurcode een geldig hexadecimaal formaat heeft (bijvoorbeeld #A63D40). Als dit niet het geval is, wordt er een foutmelding toegevoegd aan de $fouten array.
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $invoer['garenkleur'])) {
        $fouten['garenkleur'] = 'Kies een geldige kleur.';
    }
    if (!is_numeric($invoer['haaknaaldmaat']) || $invoer['haaknaaldmaat'] <= 0 || $invoer['haaknaaldmaat'] > 25) {
        $fouten['haaknaaldmaat'] = 'Vul een geldige haaknaaldmaat in (bv. 4.0).';
    }
    if ($invoer['startdatum'] === '' || !strtotime($invoer['startdatum'])) {
        $fouten['startdatum'] = 'Vul een geldige startdatum in.';
    }
    if ($invoer['einddatum'] !== '' && !strtotime($invoer['einddatum'])) {
        $fouten['einddatum'] = 'De einddatum is ongeldig.';
    }
    if ($invoer['einddatum'] !== '' && $invoer['startdatum'] !== '' && strtotime($invoer['einddatum']) < strtotime($invoer['startdatum'])) {
        $fouten['einddatum'] = 'De einddatum kan niet vóór de startdatum liggen.';
    }
    if ($invoer['patroon_id'] !== '' && !ctype_digit($invoer['patroon_id'])) {
        $fouten['patroon_id'] = 'Ongeldig patroon geselecteerd.';
    }

    //als er geen fouten zijn wordt de statement voorbereid en uitgevoerd
    if (empty($fouten)) {
        $stmt = $pdo->prepare(
            "INSERT INTO projecten (gebruiker_id, naam, status, garen, garenkleur, haaknaaldmaat, patroon_id, startdatum, einddatum, notities)
             VALUES (:gebruiker_id, :naam, :status, :garen, :garenkleur, :haaknaaldmaat, :patroon_id, :startdatum, :einddatum, :notities)"
        );
        $stmt->execute([
            ':gebruiker_id' => $_SESSION['gebruiker_id'],
            ':naam' => $invoer['naam'],
            ':status' => $invoer['status'],
            ':garen' => $invoer['garen'],
            ':garenkleur' => $invoer['garenkleur'],
            ':haaknaaldmaat' => $invoer['haaknaaldmaat'],
            ':patroon_id' => $invoer['patroon_id'] === '' ? null : (int)$invoer['patroon_id'],
            ':startdatum' => $invoer['startdatum'],
            ':einddatum' => $invoer['einddatum'] === '' ? null : $invoer['einddatum'],
            ':notities' => $invoer['notities'] === '' ? null : $invoer['notities'],
        ]);

        $succes = true;
        $invoer = ['naam' => '', 'status' => 'todo', 'garen' => '', 'garenkleur' => '#A63D40', 'haaknaaldmaat' => '', 'patroon_id' => '', 'startdatum' => '', 'einddatum' => '', 'notities' => ''];
    }
}

require __DIR__ . '/../includes/header.php';
?>

<section class="sectie">
    <h1>Nieuw project toevoegen</h1>

    <?php if ($succes): ?>
        <div class="melding succes">
            Project opgeslagen! <a href="projecten.php">Bekijk alle projecten</a>.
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

    <!-- form voor het toevoegen van een nieuw project, met velden voor de naam, status, garen, garenkleur, haaknaaldmaat, patroon (optioneel), startdatum, einddatum (optioneel) en notities. De waarden van deze velden worden vooraf ingevuld met de huidige gegevens van het project uit de database. Als er fouten zijn bij het valideren van de invoer, worden deze weergegeven onder de betreffende velden. -->
    <form class="formulier" method="post" action="project_toevoegen.php" novalidate>
        <div class="form-veld">
            <label for="naam">Projectnaam *</label>
            <input type="text" id="naam" name="naam" maxlength="100" required value="<?= htmlspecialchars($invoer['naam']) ?>">
            <?php if (isset($fouten['naam'])): ?><p class="form-fout"><?= $fouten['naam'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="status">Status *</label>
            <select id="status" name="status">
                <option value="todo" <?= $invoer['status'] === 'todo' ? 'selected' : '' ?>>To-Do (nog niet begonnen)</option>
                <option value="wip" <?= $invoer['status'] === 'wip' ? 'selected' : '' ?>>Onderhanden (work in progress)</option>
                <option value="voltooid" <?= $invoer['status'] === 'voltooid' ? 'selected' : '' ?>>Voltooid</option>
            </select>
        </div>

        <div class="form-veld">
            <label for="garen">Garen *</label>
            <input type="text" id="garen" name="garen" placeholder="bv. Scheepjes Stone Washed" required value="<?= htmlspecialchars($invoer['garen']) ?>">
            <?php if (isset($fouten['garen'])): ?><p class="form-fout"><?= $fouten['garen'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="garenkleur">Garenkleur</label>
            <input type="color" id="garenkleur" name="garenkleur" value="<?= htmlspecialchars($invoer['garenkleur']) ?>">
        </div>

        <div class="form-veld">
            <label for="haaknaaldmaat">Haaknaaldmaat (mm) *</label>
            <input type="number" step="0.1" min="0.1" max="25" id="haaknaaldmaat" name="haaknaaldmaat" required value="<?= htmlspecialchars($invoer['haaknaaldmaat']) ?>">
            <?php if (isset($fouten['haaknaaldmaat'])): ?><p class="form-fout"><?= $fouten['haaknaaldmaat'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="patroon_id">Patroon (optioneel)</label>
            <select id="patroon_id" name="patroon_id">
                <option value="">— Geen patroon gekoppeld —</option>
                <?php foreach ($patronen as $patroon): ?>
                    <option value="<?= $patroon['id'] ?>" <?= $invoer['patroon_id'] == $patroon['id'] ? 'selected' : '' ?>><?= htmlspecialchars($patroon['naam']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-veld">
            <label for="startdatum">Startdatum *</label>
            <input type="date" id="startdatum" name="startdatum" required value="<?= htmlspecialchars($invoer['startdatum']) ?>">
            <?php if (isset($fouten['startdatum'])): ?><p class="form-fout"><?= $fouten['startdatum'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="einddatum">Einddatum (indien voltooid)</label>
            <input type="date" id="einddatum" name="einddatum" value="<?= htmlspecialchars($invoer['einddatum']) ?>">
            <?php if (isset($fouten['einddatum'])): ?><p class="form-fout"><?= $fouten['einddatum'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="notities">Notities</label>
            <textarea id="notities" name="notities" rows="3"><?= htmlspecialchars($invoer['notities']) ?></textarea>
        </div>

        <button type="submit" class="knop">Project opslaan</button>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
