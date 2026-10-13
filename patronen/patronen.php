<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
// Databaseverbinding laden en de paginatitel instellen vóórdat de gedeelde header wordt ingeladen (header.php gebruikt $paginatitel voor de <title>-tag)
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
vereis_login();

$paginatitel = 'Patronen';

// Haal alleen de patronen van de ingelogde gebruiker op, geordend op naam
// WHERE gebruiker_id = ? zorgt dat gebruikers alleen hun eigen patronen zien — daarom nu een prepared statement in plaats van de simpele query() van hiervoor
$stmt = $pdo->prepare("SELECT * FROM patronen WHERE gebruiker_id = ? ORDER BY naam");
$stmt->execute([$_SESSION['gebruiker_id']]);
$patronen = $stmt->fetchAll();

$flash_bericht = haal_flash_bericht();

//start daadwerkelijk de pagina output
require __DIR__ . '/../includes/header.php';
?>

<section class="sectie">
    <div class="sectie-kop">
        <h1>Patronen</h1>
        <a href="patroon_toevoegen.php" class="knop">Nieuw patroon toevoegen</a>
    </div>

    <?php if ($flash_bericht): ?>
        <div class="melding succes">
            <?= htmlspecialchars($flash_bericht) ?>
            <span class="spat" style="--hoek:0deg; --dot-kleur:#A63D40;"></span>
            <span class="spat" style="--hoek:45deg; --dot-kleur:#C98A3B;"></span>
            <span class="spat" style="--hoek:90deg; --dot-kleur:#4C6444;"></span>
            <span class="spat" style="--hoek:135deg; --dot-kleur:#4A6FA5;"></span>
            <span class="spat" style="--hoek:225deg; --dot-kleur:#C98A3B;"></span>
            <span class="spat" style="--hoek:270deg; --dot-kleur:#A63D40;"></span>
        </div>
    <?php endif; ?>

    <div class="export-knoppen">
        <span>Exporteren:</span>
        <a href="../export/export_pdf.php?soort=patronen" class="knop secundair klein">PDF</a>
        <a href="../export/export_xls.php?soort=patronen" class="knop secundair klein">Excel</a>
    </div>

    <p>De haakpatronen die je gebruikt of wilt gebruiken voor je projecten.</p>

    <!-- als er nog geen patronen zijn toegevoegd, wordt er een bericht weergegeven dat er nog geen patronen zijn en een link om het eerste patroon toe te voegen. Als er wel patronen zijn, worden ze weergegeven in een grid van kaarten. -->
    <?php if (empty($patronen)): ?>
        <p>Nog geen patronen toegevoegd. <a href="patroon_toevoegen.php">Voeg er een toe</a>.</p>
    <?php else: ?>
        <!-- voor elke patroon in de database wordt een kaart weergegeven met de naam, moeilijkheidsgraad, ontwerper, categorie en bron van het patroon. De moeilijkheidsgraad wordt weergegeven als een badge met een kleur die overeenkomt met de moeilijkheidsgraad (beginner, gemiddeld of gevorderd). Als er een bron-URL is opgegeven, wordt er een link weergegeven om de bron te bekijken. Er is ook een link om het patroon te bewerken of te verwijderen. -->
        <div class="kaarten-grid">
            <?php foreach ($patronen as $patroon): ?>
                <div class="kaart fade-in">
                    <span class="status-badge <?= $patroon['moeilijkheidsgraad'] ?>"><?= ucfirst($patroon['moeilijkheidsgraad']) ?></span>
                    <h3><?= htmlspecialchars($patroon['naam']) ?></h3>
                    <?php if ($patroon['ontwerper']): ?>
                        <p>Ontwerper: <?= htmlspecialchars($patroon['ontwerper']) ?></p>
                    <?php endif; ?>
                    <?php if ($patroon['categorie']): ?>
                        <p>Categorie: <?= htmlspecialchars($patroon['categorie']) ?></p>
                    <?php endif; ?>
                    <?php if ($patroon['bron_url']): ?>
                        <p><a href="<?= htmlspecialchars($patroon['bron_url']) ?>" target="_blank" rel="noopener">Bekijk bron ↗</a></p>
                    <?php endif; ?>
                    <a href="patroon_bewerken.php?id=<?= (int)$patroon['id'] ?>">Bewerken / verwijderen</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
