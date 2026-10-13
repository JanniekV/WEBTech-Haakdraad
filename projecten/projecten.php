<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
// Databaseverbinding laden en de paginatitel instellen vóórdat de gedeelde header wordt ingeladen (header.php gebruikt $paginatitel voor de <title>-tag)
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
vereis_login();

$paginatitel = 'Projecten';

// Filter op status via querystring, bv. projecten.php?status=wip
//als er geen status is opgegeven, standaard 'alle' gebruiken
//dan controleren of de opgegeven status een van de toegestane filters is, zo niet, dan standaard 'alle' gebruiken
$filter = $_GET['status'] ?? 'alle';
$toegestane_filters = ['alle', 'todo', 'wip', 'voltooid'];
if (!in_array($filter, $toegestane_filters, true)) {
    $filter = 'alle';
}

// Beide varianten filteren nu ook altijd op gebruiker_id, zodat je nooit projecten van een andere gebruiker te zien krijgt.
//omdat hier gebruik wordt gemaakt van GET wordt de query wel voorbereid en uitgevoerd, ook al is $filter al gecontroleerd — het gebruiker_id-filter uit de sessie maakt dit sowieso nodig.
if ($filter === 'alle') {
    //LEFT JOIN, en niet een gewone (INNER) JOIN? Omdat patroon_id in projecten optioneel is (patroon_id INT NULL in je schema) — een project hoeft niet per se een patroon te hebben. Een gewone JOIN zou dan projecten zonder patroon helemaal uit de resultaten laten vallen (want er is dan niks om mee te matchen). Een LEFT JOIN daarentegen zegt: "neem sowieso elke rij uit projecten mee, en als er een bijpassend patroon is, plak die info erbij; is die er niet, vul dan de patroon-kolommen met NULL aan". Zo blijven ook projecten zonder gekoppeld patroon gewoon zichtbaar.
    $stmt = $pdo->prepare("SELECT p.*, pa.naam AS patroonnaam FROM projecten p LEFT JOIN patronen pa ON p.patroon_id = pa.id WHERE p.gebruiker_id = ? ORDER BY p.startdatum DESC");
    $stmt->execute([$_SESSION['gebruiker_id']]);
} else {
    $stmt = $pdo->prepare("SELECT p.*, pa.naam AS patroonnaam FROM projecten p LEFT JOIN patronen pa ON p.patroon_id = pa.id WHERE p.gebruiker_id = ? AND p.status = ? ORDER BY p.startdatum DESC");
    $stmt->execute([$_SESSION['gebruiker_id'], $filter]);
}
$projecten = $stmt->fetchAll();

// haal_flash_bericht() geeft null terug als er niets is opgeslagen (bv. je
// kwam hier gewoon via de navbar), of anders de melding van een actie op een
// vorige pagina (zoals net een project verwijderen op project_bewerken.php).
$flash_bericht = haal_flash_bericht();

require __DIR__ . '/../includes/header.php';
?>

<section class="sectie">
    <div class="sectie-kop">
        <h1>Haakprojecten</h1>
        <a href="project_toevoegen.php" class="knop">Nieuw project toevoegen</a>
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

    <div class="filterbalk">
        <a href="projecten.php?status=alle" class="<?= $filter === 'alle' ? 'actief' : '' ?>">Alle</a>
        <a href="projecten.php?status=todo" class="<?= $filter === 'todo' ? 'actief' : '' ?>">To-Do</a>
        <a href="projecten.php?status=wip" class="<?= $filter === 'wip' ? 'actief' : '' ?>">Onderhanden</a>
        <a href="projecten.php?status=voltooid" class="<?= $filter === 'voltooid' ? 'actief' : '' ?>">Voltooid</a>
    </div>

    <!-- Exportknoppen: ze nemen het gekozen filter mee, zodat je precies exporteert wat je op het scherm ziet -->
    <div class="export-knoppen">
        <span>Exporteren:</span>
        <a href="../export/export_pdf.php?soort=projecten&amp;status=<?= urlencode($filter) ?>" class="knop secundair klein">PDF</a>
        <a href="../export/export_xls.php?soort=projecten&amp;status=<?= urlencode($filter) ?>" class="knop secundair klein">Excel</a>
    </div>

    <?php if (empty($projecten)): ?>
        <p>Geen projecten gevonden voor dit filter.</p>
    <?php else: ?>

        <div class="kaarten-grid">
            <!-- Voor elke project wordt een nieuwe kaart gemaakt en worden de gegevens ingevuld -->
            <?php foreach ($projecten as $project): ?>
                <div class="kaart fade-in">
                    <span class="status-badge <?= $project['status'] ?>">
                        <?= $project['status'] === 'todo' ? 'To-Do' : ($project['status'] === 'wip' ? 'Onderhanden' : 'Voltooid') ?>
                    </span>
                    <h3><?= htmlspecialchars($project['naam']) ?></h3>
                    <p>
                        <span class="garen-swatch" style="background-color: <?= htmlspecialchars($project['garenkleur']) ?>"></span>
                        <?= htmlspecialchars($project['garen']) ?> — naald <?= htmlspecialchars($project['haaknaaldmaat']) ?> mm
                    </p>
                    <?php if ($project['patroonnaam']): ?>
                        <p>Patroon: <?= htmlspecialchars($project['patroonnaam']) ?></p>
                    <?php endif; ?>
                    <p>Gestart: <?= date('d-m-Y', strtotime($project['startdatum'])) ?>
                        <?php if ($project['einddatum']): ?>
                            · Klaar: <?= date('d-m-Y', strtotime($project['einddatum'])) ?>
                        <?php endif; ?>
                    </p>
                    <?php if ($project['notities']): ?>
                        <p><em><?= nl2br(htmlspecialchars($project['notities'])) ?></em></p>
                    <?php endif; ?>
                    <a href="project_bewerken.php?id=<?= (int)$project['id'] ?>">Bewerken / verwijderen</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
