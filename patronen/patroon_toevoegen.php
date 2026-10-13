<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
vereis_login();

$paginatitel = 'Patroon toevoegen';

//standaard waarde en voor de invoervelden
$fouten = [];
$succes = false;
$invoer = ['naam' => '', 'ontwerper' => '', 'bron_url' => '', 'moeilijkheidsgraad' => 'beginner', 'categorie' => '', 'notities' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //voor elk veld in $invoer, trim de waarde van $_POST en sla deze op in $invoer
    foreach ($invoer as $veld => $default) {
        $invoer[$veld] = trim($_POST[$veld] ?? '');
    }

    //gegevens validatie
    if ($invoer['naam'] === '' || mb_strlen($invoer['naam']) > 100) {
        $fouten['naam'] = 'Vul een patroonnaam in (max. 100 tekens).';
    }
    if (!in_array($invoer['moeilijkheidsgraad'], ['beginner', 'gevorderd', 'expert'], true)) {
        $fouten['moeilijkheidsgraad'] = 'Kies een geldige moeilijkheidsgraad.';
    }
    if ($invoer['bron_url'] !== '' && !filter_var($invoer['bron_url'], FILTER_VALIDATE_URL)) {
        $fouten['bron_url'] = 'Dit is geen geldige URL (bv. https://...).';
    }

    //als er geen fout meldingen zijn wordt de statement voorbereid en uitgevoerd
    if (empty($fouten)) {
        $stmt = $pdo->prepare(
            "INSERT INTO patronen (gebruiker_id, naam, ontwerper, bron_url, moeilijkheidsgraad, categorie, notities)
             VALUES (:gebruiker_id, :naam, :ontwerper, :bron_url, :moeilijkheidsgraad, :categorie, :notities)"
        );
        $stmt->execute([
            ':gebruiker_id' => $_SESSION['gebruiker_id'],
            ':naam' => $invoer['naam'],
            ':ontwerper' => $invoer['ontwerper'] === '' ? null : $invoer['ontwerper'],
            ':bron_url' => $invoer['bron_url'] === '' ? null : $invoer['bron_url'],
            ':moeilijkheidsgraad' => $invoer['moeilijkheidsgraad'],
            ':categorie' => $invoer['categorie'] === '' ? null : $invoer['categorie'],
            ':notities' => $invoer['notities'] === '' ? null : $invoer['notities'],
        ]);
        $succes = true;
        $invoer = ['naam' => '', 'ontwerper' => '', 'bron_url' => '', 'moeilijkheidsgraad' => 'beginner', 'categorie' => '', 'notities' => ''];
    }
}

//begint de output van de pagina
require __DIR__ . '/../includes/header.php';
?>

<section class="sectie">
    <h1>Nieuw patroon toevoegen</h1>

    <?php if ($succes): ?>
        <div class="melding succes">
            Patroon opgeslagen! <a href="patronen.php">Bekijk alle patronen</a>.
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

    <!-- verschillende velden waar je gegevens kun invoeren over het patroon, zoals de naam, ontwerper, bron-URL, moeilijkheidsgraad, categorie en notities. De waarden van deze velden worden vooraf ingevuld met de huidige gegevens van het patroon uit de database. Als er fouten zijn bij het valideren van de invoer, worden deze weergegeven onder de betreffende velden. -->
    <form class="formulier" method="post" action="patroon_toevoegen.php" novalidate>
        <div class="form-veld">
            <label for="naam">Patroonnaam *</label>
            <input type="text" id="naam" name="naam" maxlength="100" required value="<?= htmlspecialchars($invoer['naam']) ?>">
            <?php if (isset($fouten['naam'])): ?><p class="form-fout"><?= $fouten['naam'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="ontwerper">Ontwerper</label>
            <input type="text" id="ontwerper" name="ontwerper" value="<?= htmlspecialchars($invoer['ontwerper']) ?>">
        </div>

        <div class="form-veld">
            <label for="bron_url">Link naar patroon</label>
            <input type="url" id="bron_url" name="bron_url" placeholder="https://..." value="<?= htmlspecialchars($invoer['bron_url']) ?>">
            <?php if (isset($fouten['bron_url'])): ?><p class="form-fout"><?= $fouten['bron_url'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="moeilijkheidsgraad">Moeilijkheidsgraad *</label>
            <select id="moeilijkheidsgraad" name="moeilijkheidsgraad">
                <option value="beginner" <?= $invoer['moeilijkheidsgraad'] === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                <option value="gevorderd" <?= $invoer['moeilijkheidsgraad'] === 'gevorderd' ? 'selected' : '' ?>>Gevorderd</option>
                <option value="expert" <?= $invoer['moeilijkheidsgraad'] === 'expert' ? 'selected' : '' ?>>Expert</option>
            </select>
        </div>

        <div class="form-veld">
            <label for="categorie">Categorie</label>
            <input type="text" id="categorie" name="categorie" placeholder="bv. Deken, Amigurumi, Kleding" value="<?= htmlspecialchars($invoer['categorie']) ?>">
        </div>

        <div class="form-veld">
            <label for="notities">Notities</label>
            <textarea id="notities" name="notities" rows="3"><?= htmlspecialchars($invoer['notities']) ?></textarea>
        </div>

        <button type="submit" class="knop">Patroon opslaan</button>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
