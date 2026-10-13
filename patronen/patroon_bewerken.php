<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
// Databaseverbinding laden en de paginatitel instellen vóórdat de gedeelde header wordt ingeladen (header.php gebruikt $paginatitel voor de <title>-tag)
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
vereis_login();

$paginatitel = 'Patroon bewerken';

//!$id || !ctype_digit((string)$id): een dubbele controle. !$id vangt de situatie op dat er helemaal geen id is meegegeven. ctype_digit() checkt of een string uitsluitend uit cijfers bestaat dit voorkomt dat iemand met een aangepaste URL zoiets als ?id=abc of ?id=1; DROP TABLE zou kunnen proberen. (string)$id zet de waarde eerst om naar een string, omdat ctype_digit() dat als input verwacht.
$id = $_GET['id'] ?? $_POST['id'] ?? null;
if (!$id || !ctype_digit((string)$id)) {
    //als de Id ongeldig is wordt je teruggestuurd naar de patronen.php pagina.
    header('Location: patronen.php');
    exit;
}
$id = (int)$id;

//als eerste wordt er gekeken of het formulier is ingediend en of de actie "verwijderen" is. Als dat zo is, wordt het patroon verwijderd uit de database en wordt de gebruiker teruggestuurd naar de patronen.php pagina.
//AND gebruiker_id = ? voorkomt dat iemand het patroon van een andere gebruiker kan verwijderen door simpelweg een ander id in de URL te zetten.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['actie'] ?? '') === 'verwijderen') {
    $stmt = $pdo->prepare("DELETE FROM patronen WHERE id = ? AND gebruiker_id = ?");
    $stmt->execute([$id, $_SESSION['gebruiker_id']]);
    zet_flash_bericht('Patroon verwijderd.');
    header('Location: patronen.php');
    exit;
}

$fouten = [];
$succes = false;
$invoer = [];

//als het formulier is ingediend en de actie "bijwerken" is, worden de ingevoerde waarden gevalideerd. Als er geen fouten zijn, wordt het patroon bijgewerkt in de database en wordt $succes op true gezet.
//er worden diverse controles uitgevoerd op de ingevoerde waarden, zoals het controleren of de patroonnaam niet leeg is en niet langer dan 100 tekens, en of de bron-URL geldig is als deze is opgegeven. Als er fouten zijn, worden deze opgeslagen in de $fouten array.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['actie'] ?? '') === 'bijwerken') {
    $invoer = [
        'naam' => trim($_POST['naam'] ?? ''),
        'ontwerper' => trim($_POST['ontwerper'] ?? ''),
        'bron_url' => trim($_POST['bron_url'] ?? ''),
        'moeilijkheidsgraad' => trim($_POST['moeilijkheidsgraad'] ?? 'beginner'),
        'categorie' => trim($_POST['categorie'] ?? ''),
        'notities' => trim($_POST['notities'] ?? ''),
    ];

    if ($invoer['naam'] === '' || mb_strlen($invoer['naam']) > 100) {
        $fouten['naam'] = 'Vul een patroonnaam in (max. 100 tekens).';
    }
    if ($invoer['bron_url'] !== '' && !filter_var($invoer['bron_url'], FILTER_VALIDATE_URL)) {
        $fouten['bron_url'] = 'Dit is geen geldige URL.';
    }
    
    //als er geen fouten zijn, wordt het patroon bijgewerkt in de database met behulp van een prepared statement. De waarden worden gebonden aan de parameters in de SQL-query en uitgevoerd. Als de update succesvol is, wordt $succes op true gezet.
    //AND gebruiker_id=:gebruiker_id zorgt er ook hier voor dat je nooit het patroon van iemand anders kunt bijwerken.
    if (empty($fouten)) {
        $stmt = $pdo->prepare(
            "UPDATE patronen SET naam=:naam, ontwerper=:ontwerper, bron_url=:bron_url,
             moeilijkheidsgraad=:moeilijkheidsgraad, categorie=:categorie, notities=:notities
             WHERE id=:id AND gebruiker_id=:gebruiker_id"
        );
        $stmt->execute([
            ':naam' => $invoer['naam'],
            ':ontwerper' => $invoer['ontwerper'] === '' ? null : $invoer['ontwerper'],
            ':bron_url' => $invoer['bron_url'] === '' ? null : $invoer['bron_url'],
            ':moeilijkheidsgraad' => $invoer['moeilijkheidsgraad'],
            ':categorie' => $invoer['categorie'] === '' ? null : $invoer['categorie'],
            ':notities' => $invoer['notities'] === '' ? null : $invoer['notities'],
            ':id' => $id,
            ':gebruiker_id' => $_SESSION['gebruiker_id'],
        ]);
        $succes = true;
    }
}

//dit haalt het patroon op uit de database op basis van het opgegeven id. Als er geen patroon wordt gevonden (of het patroon hoort niet bij de ingelogde gebruiker), wordt de gebruiker teruggestuurd naar de patronen.php pagina.
//Ongeacht of je net een UPDATE hebt gedaan of niet, wordt het patroon altijd opnieuw uit de database opgehaald. Als de update is gelukt, zie je meteen de nieuwe waarden terug in het formulier. Als er fouten waren, zie je de ingevoerde waarden terug (omdat we die hebben samengevoegd met de opgehaalde waarden). Dit zorgt voor een consistente gebruikerservaring.
$stmt = $pdo->prepare("SELECT * FROM patronen WHERE id = ? AND gebruiker_id = ?");
$stmt->execute([$id, $_SESSION['gebruiker_id']]);
$patroon = $stmt->fetch();

if (!$patroon) {
    header('Location: patronen.php');
    exit;
}
if (!empty($fouten)) {
    $patroon = array_merge($patroon, $invoer);
}

//begint de output van de pagina
require __DIR__ . '/../includes/header.php';
?>

<section class="sectie">
    <h1>Patroon bewerken</h1>

    <?php if ($succes): ?>
        <div class="melding succes">
            Wijzigingen opgeslagen. <a href="patronen.php">Terug naar overzicht</a>.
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
    <form class="formulier" method="post" action="patroon_bewerken.php?id=<?= $id ?>">
        <input type="hidden" name="actie" value="bijwerken">
        <input type="hidden" name="id" value="<?= $id ?>">

        <!-- Vervolgens volgen er diverse velden waar je gegevens kun invoeren over het patroon, zoals de naam, ontwerper, bron-URL, moeilijkheidsgraad, categorie en notities. De waarden van deze velden worden vooraf ingevuld met de huidige gegevens van het patroon uit de database. Als er fouten zijn bij het valideren van de invoer, worden deze weergegeven onder de betreffende velden. -->
        <div class="form-veld">
            <label for="naam">Patroonnaam *</label>
            <input type="text" id="naam" name="naam" maxlength="100" required value="<?= htmlspecialchars($patroon['naam']) ?>">
            <?php if (isset($fouten['naam'])): ?><p class="form-fout"><?= $fouten['naam'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="ontwerper">Ontwerper</label>
            <input type="text" id="ontwerper" name="ontwerper" value="<?= htmlspecialchars($patroon['ontwerper'] ?? '') ?>">
        </div>

        <div class="form-veld">
            <label for="bron_url">Link naar patroon</label>
            <input type="url" id="bron_url" name="bron_url" value="<?= htmlspecialchars($patroon['bron_url'] ?? '') ?>">
            <?php if (isset($fouten['bron_url'])): ?><p class="form-fout"><?= $fouten['bron_url'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="moeilijkheidsgraad">Moeilijkheidsgraad *</label>
            <select id="moeilijkheidsgraad" name="moeilijkheidsgraad">
                <option value="beginner" <?= $patroon['moeilijkheidsgraad'] === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                <option value="gevorderd" <?= $patroon['moeilijkheidsgraad'] === 'gevorderd' ? 'selected' : '' ?>>Gevorderd</option>
                <option value="expert" <?= $patroon['moeilijkheidsgraad'] === 'expert' ? 'selected' : '' ?>>Expert</option>
            </select>
        </div>

        <div class="form-veld">
            <label for="categorie">Categorie</label>
            <input type="text" id="categorie" name="categorie" value="<?= htmlspecialchars($patroon['categorie'] ?? '') ?>">
        </div>

        <div class="form-veld">
            <label for="notities">Notities</label>
            <textarea id="notities" name="notities" rows="3"><?= htmlspecialchars($patroon['notities'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="knop">Wijzigingen opslaan</button>
    </form>

    <form method="post" action="patroon_bewerken.php?id=<?= $id ?>" style="margin-top: 16px;" onsubmit="return confirm('Weet je zeker dat je dit patroon wilt verwijderen?');">
        <input type="hidden" name="actie" value="verwijderen">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit" class="knop secundair">Patroon verwijderen</button>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
