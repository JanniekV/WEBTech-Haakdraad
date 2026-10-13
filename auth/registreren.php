<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';

// Al ingelogd? Dan hoeft niemand een nieuw account aan te maken.
if (ingelogd()) {
    header('Location: ../index.php');
    exit;
}

$paginatitel = 'Account aanmaken';
$fouten = [];
$invoer = ['gebruikersnaam' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoer['gebruikersnaam'] = trim($_POST['gebruikersnaam'] ?? '');
    $invoer['email'] = trim($_POST['email'] ?? '');
    $wachtwoord = $_POST['wachtwoord'] ?? '';
    $wachtwoord_herhaald = $_POST['wachtwoord_herhaald'] ?? '';

    // Gegevens validatie
    if ($invoer['gebruikersnaam'] === '' || mb_strlen($invoer['gebruikersnaam']) > 50) {
        $fouten['gebruikersnaam'] = 'Vul een gebruikersnaam in (max. 50 tekens).';
    }
    if (!filter_var($invoer['email'], FILTER_VALIDATE_EMAIL)) {
        $fouten['email'] = 'Vul een geldig e-mailadres in.';
    }
    if (mb_strlen($wachtwoord) < 8) {
        $fouten['wachtwoord'] = 'Het wachtwoord moet minstens 8 tekens lang zijn.';
    }
    if ($wachtwoord !== $wachtwoord_herhaald) {
        $fouten['wachtwoord_herhaald'] = 'De wachtwoorden komen niet overeen.';
    }

    // Alleen de database bevragen als de rest van de invoer al geldig is
    if (empty($fouten)) {
        $stmt = $pdo->prepare('SELECT id FROM gebruikers WHERE gebruikersnaam = ? OR email = ?');
        $stmt->execute([$invoer['gebruikersnaam'], $invoer['email']]);
        if ($stmt->fetch()) {
            $fouten['gebruikersnaam'] = 'Deze gebruikersnaam of dit e-mailadres is al in gebruik.';
        }
    }

    // als er geen foutmeldingen zijn wordt het account aangemaakt
    if (empty($fouten)) {
        // password_hash versleutelt het wachtwoord onomkeerbaar (met een
        // automatisch gegenereerd "salt"). We slaan dus nooit het wachtwoord
        // zelf op, alleen deze hash.
        $hash = password_hash($wachtwoord, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare('INSERT INTO gebruikers (gebruikersnaam, email, wachtwoord_hash) VALUES (?, ?, ?)');
        $stmt->execute([$invoer['gebruikersnaam'], $invoer['email'], $hash]);

        // Meteen inloggen na een succesvolle registratie, zodat de gebruiker
        // niet ook nog handmatig moet inloggen.
        $_SESSION['gebruiker_id'] = $pdo->lastInsertId();
        $_SESSION['gebruikersnaam'] = $invoer['gebruikersnaam'];
        header('Location: ../index.php');
        exit;
    }
}

require __DIR__ . '/../includes/header.php';
?>

<section class="sectie">
    <h1>Account aanmaken</h1>

    <?php if (!empty($fouten)): ?>
        <div class="melding fout">Controleer de gemarkeerde velden hieronder.</div>
    <?php endif; ?>

    <form class="formulier" method="post" action="registreren.php" novalidate>
        <div class="form-veld">
            <label for="gebruikersnaam">Gebruikersnaam *</label>
            <input type="text" id="gebruikersnaam" name="gebruikersnaam" maxlength="50" required value="<?= htmlspecialchars($invoer['gebruikersnaam']) ?>">
            <?php if (isset($fouten['gebruikersnaam'])): ?><p class="form-fout"><?= $fouten['gebruikersnaam'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="email">E-mailadres *</label>
            <input type="email" id="email" name="email" required value="<?= htmlspecialchars($invoer['email']) ?>">
            <?php if (isset($fouten['email'])): ?><p class="form-fout"><?= $fouten['email'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="wachtwoord">Wachtwoord *</label>
            <input type="password" id="wachtwoord" name="wachtwoord" required minlength="8">
            <?php if (isset($fouten['wachtwoord'])): ?><p class="form-fout"><?= $fouten['wachtwoord'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="wachtwoord_herhaald">Wachtwoord herhalen *</label>
            <input type="password" id="wachtwoord_herhaald" name="wachtwoord_herhaald" required minlength="8">
            <?php if (isset($fouten['wachtwoord_herhaald'])): ?><p class="form-fout"><?= $fouten['wachtwoord_herhaald'] ?></p><?php endif; ?>
        </div>

        <button type="submit" class="knop">Account aanmaken</button>
    </form>

    <p style="margin-top: 16px;">Heb je al een account? <a href="inloggen.php">Log hier in</a>.</p>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
