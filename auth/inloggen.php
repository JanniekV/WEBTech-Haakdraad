<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';

if (ingelogd()) {
    header('Location: ../index.php');
    exit;
}

$paginatitel = 'Inloggen';
$fout = '';
$ingevoerde_naam = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ingevoerde_naam = trim($_POST['gebruikersnaam'] ?? '');
    $wachtwoord = $_POST['wachtwoord'] ?? '';

    // Toestaan dat er zowel met gebruikersnaam als met e-mailadres kan worden
    // ingelogd, vandaar de OR in de WHERE-clausule.
    $stmt = $pdo->prepare('SELECT id, gebruikersnaam, wachtwoord_hash FROM gebruikers WHERE gebruikersnaam = ? OR email = ?');
    $stmt->execute([$ingevoerde_naam, $ingevoerde_naam]);
    $gebruiker = $stmt->fetch();

    // password_verify vergelijkt het ingevoerde wachtwoord met de opgeslagen
    // hash. We controleren dit pas nadat we zeker weten dat $gebruiker bestaat
    // (anders zou password_verify met een ontbrekende hash een foutmelding
    // geven in plaats van gewoon 'false' terug te geven).
    if ($gebruiker && password_verify($wachtwoord, $gebruiker['wachtwoord_hash'])) {
        $_SESSION['gebruiker_id'] = $gebruiker['id'];
        $_SESSION['gebruikersnaam'] = $gebruiker['gebruikersnaam'];
        header('Location: ../index.php');
        exit;
    }

    // Bewust een vage, algemene foutmelding: we verklappen niet of het nu de
    // gebruikersnaam óf het wachtwoord was dat fout was.
    $fout = 'Gebruikersnaam/e-mailadres of wachtwoord is onjuist.';
}

require __DIR__ . '/../includes/header.php';
?>

<section class="sectie">
    <h1>Inloggen</h1>

    <?php if ($fout): ?>
        <div class="melding fout"><?= htmlspecialchars($fout) ?></div>
    <?php endif; ?>

    <form class="formulier" method="post" action="inloggen.php" novalidate>
        <div class="form-veld">
            <label for="gebruikersnaam">Gebruikersnaam of e-mailadres</label>
            <input type="text" id="gebruikersnaam" name="gebruikersnaam" required value="<?= htmlspecialchars($ingevoerde_naam) ?>">
        </div>

        <div class="form-veld">
            <label for="wachtwoord">Wachtwoord</label>
            <input type="password" id="wachtwoord" name="wachtwoord" required>
        </div>

        <button type="submit" class="knop">Inloggen</button>
    </form>

    <p style="margin-top: 16px;">Nog geen account? <a href="registreren.php">Maak er een aan</a>.</p>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
