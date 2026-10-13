<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
vereis_login();

require __DIR__ . '/../includes/mailer.php';
require __DIR__ . '/../includes/logger.php';

$paginatitel = 'Feedback';

// Het e-mailadres van de ingelogde gebruiker staat niet in de sessie (daar
// staan alleen het id en de gebruikersnaam), dus halen we dat uit de database.
$stmt = $pdo->prepare("SELECT email FROM gebruikers WHERE id = ?");
$stmt->execute([$_SESSION['gebruiker_id']]);
$gebruiker_email = $stmt->fetchColumn();

$fouten = [];
$succes = false;
$mail_gelukt = true;
$invoer = ['type' => 'feedback', 'bericht' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoer['type'] = trim($_POST['type'] ?? '');
    $invoer['bericht'] = trim($_POST['bericht'] ?? '');

    // --- Validatie ---
    if (!in_array($invoer['type'], ['feedback', 'suggestie'], true)) {
        $fouten['type'] = 'Kies een geldig type.';
    }
    if (mb_strlen($invoer['bericht']) < 10) {
        $fouten['bericht'] = 'Schrijf minstens 10 tekens, zodat we er iets mee kunnen.';
    } elseif (mb_strlen($invoer['bericht']) > 2000) {
        $fouten['bericht'] = 'Je bericht mag maximaal 2000 tekens bevatten.';
    }

    if (empty($fouten)) {
        // 1. Bevestigingsmail versturen
        $mail = stuur_feedback_bevestiging(
            $gebruiker_email,
            $_SESSION['gebruikersnaam'],
            $invoer['type'],
            $invoer['bericht']
        );
        $mail_gelukt = $mail['ok'];

        // 2. Loggen. Dit gebeurt ná het mailen, zodat we in het log ook
        // kunnen zien of de mail is gelukt (en zo niet, waarom). Omdat
        // stuur_feedback_bevestiging() fouten opvangt, komen we hier altijd.
        schrijf_feedback_log([
            'gebruiker_id'   => (int)$_SESSION['gebruiker_id'],
            'gebruikersnaam' => $_SESSION['gebruikersnaam'],
            'email'          => $gebruiker_email,
            'type'           => $invoer['type'],
            'bericht'        => $invoer['bericht'],
            'mail_verstuurd' => $mail['ok'],
            'mail_fout'      => $mail['fout'],
        ]);

        $succes = true;
        $invoer = ['type' => 'feedback', 'bericht' => ''];
    }
}

require __DIR__ . '/../includes/header.php';
?>

<section class="sectie">
    <h1>Feedback &amp; suggesties</h1>
    <p>Iets opgevallen aan de website, of een idee voor een nieuwe functie? Laat het hier weten. Je krijgt een bevestiging per e-mail.</p>

    <?php if ($succes): ?>
        <div class="melding succes">
            Bedankt! Je bericht is ontvangen.
            <?php if ($mail_gelukt): ?>
                Een bevestiging is gemaild naar <?= htmlspecialchars($gebruiker_email) ?>.
            <?php endif; ?>
            <span class="spat" style="--hoek:0deg; --dot-kleur:#A63D40;"></span>
            <span class="spat" style="--hoek:45deg; --dot-kleur:#C98A3B;"></span>
            <span class="spat" style="--hoek:90deg; --dot-kleur:#4C6444;"></span>
            <span class="spat" style="--hoek:135deg; --dot-kleur:#4A6FA5;"></span>
            <span class="spat" style="--hoek:225deg; --dot-kleur:#C98A3B;"></span>
            <span class="spat" style="--hoek:270deg; --dot-kleur:#A63D40;"></span>
        </div>
        <?php if (!$mail_gelukt): ?>
            <div class="melding fout">Je bericht is wel opgeslagen, maar de bevestigingsmail kon niet worden verstuurd.</div>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (!empty($fouten)): ?>
        <div class="melding fout">Controleer de gemarkeerde velden hieronder.</div>
    <?php endif; ?>

    <form class="formulier" method="post" action="feedback.php" novalidate>
        <div class="form-veld">
            <label for="type">Soort bericht *</label>
            <select id="type" name="type">
                <option value="feedback" <?= $invoer['type'] === 'feedback' ? 'selected' : '' ?>>Feedback</option>
                <option value="suggestie" <?= $invoer['type'] === 'suggestie' ? 'selected' : '' ?>>Suggestie</option>
            </select>
            <?php if (isset($fouten['type'])): ?><p class="form-fout"><?= $fouten['type'] ?></p><?php endif; ?>
        </div>

        <div class="form-veld">
            <label for="bericht">Je bericht *</label>
            <textarea id="bericht" name="bericht" rows="6" maxlength="2000" required><?= htmlspecialchars($invoer['bericht']) ?></textarea>
            <?php if (isset($fouten['bericht'])): ?><p class="form-fout"><?= $fouten['bericht'] ?></p><?php endif; ?>
        </div>

        <button type="submit" class="knop">Versturen</button>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
