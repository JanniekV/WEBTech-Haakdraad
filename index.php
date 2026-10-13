<?php
// $basis is het pad terug naar de hoofdmap (leeg, want index.php staat zelf in de hoofdmap).
$basis = '';
// Databaseverbinding laden en de paginatitel instellen vóórdat de gedeelde header wordt ingeladen (header.php gebruikt $paginatitel voor de <title>-tag)
require 'includes/db.php';
require 'includes/auth.php';
// vereis_login() stuurt je meteen naar inloggen.php als je nog niet bent ingelogd — deze regel staat daarom bovenaan elke pagina die alleen voor ingelogde gebruikers toegankelijk is.
vereis_login();

$paginatitel = 'Home';

// --- Helperfuncties voor de prioriteitenlijst ---

// Nummert de volgorde van alle prioriteiten van een gebruiker opnieuw op
// (1, 2, 3, ...) zodat er geen "gaten" ontstaan nadat er een item is verwijderd.
function herorden_prioriteiten(PDO $pdo, int $gebruiker_id): void
{
    $stmt = $pdo->prepare("SELECT id FROM prioriteiten WHERE gebruiker_id = ? ORDER BY volgorde ASC");
    $stmt->execute([$gebruiker_id]);
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($ids as $index => $id) {
        $stmt = $pdo->prepare("UPDATE prioriteiten SET volgorde = ? WHERE id = ?");
        $stmt->execute([$index + 1, $id]);
    }
}

// Verplaatst één prioriteit-item één plek omhoog of omlaag, door zijn
// volgorde-waarde om te wisselen met die van de buur ervoor/erna.
function verplaats_prioriteit(PDO $pdo, int $gebruiker_id, int $id, string $richting): void
{
    $stmt = $pdo->prepare("SELECT id, volgorde FROM prioriteiten WHERE gebruiker_id = ? ORDER BY volgorde ASC");
    $stmt->execute([$gebruiker_id]);
    $items = $stmt->fetchAll();

    // Zoek op welke positie (0, 1, 2, ...) het te verplaatsen item nu staat
    $positie = null;
    foreach ($items as $index => $item) {
        if ((int)$item['id'] === $id) {
            $positie = $index;
            break;
        }
    }
    if ($positie === null) {
        return; // dit item bestaat niet, of hoort niet bij deze gebruiker
    }

    $buur_positie = $richting === 'omhoog' ? $positie - 1 : $positie + 1;
    if ($buur_positie < 0 || $buur_positie >= count($items)) {
        return; // staat al helemaal bovenaan/onderaan, er is niets te verplaatsen
    }

    $stmt = $pdo->prepare("UPDATE prioriteiten SET volgorde = ? WHERE id = ?");
    $stmt->execute([$items[$buur_positie]['volgorde'], $items[$positie]['id']]);
    $stmt->execute([$items[$positie]['volgorde'], $items[$buur_positie]['id']]);
}

// --- Acties op de prioriteitenlijst verwerken (toevoegen/verwijderen/verplaatsen/notitie) ---
// Elke actie controleert (via WHERE gebruiker_id = ...) dat je alleen met je
// eigen prioriteitenlijst kunt werken, net als bij de projecten en patronen.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actie = $_POST['actie'] ?? '';

    if ($actie === 'toevoegen_prioriteit') {
        $project_id = $_POST['project_id'] ?? '';
        $notitie = trim($_POST['notitie'] ?? '');

        if (ctype_digit((string)$project_id)) {
            // Controleer dat dit project ook echt van de ingelogde gebruiker is,
            // anders zou iemand een project-id van een ander kunnen invullen.
            $stmt = $pdo->prepare("SELECT id FROM projecten WHERE id = ? AND gebruiker_id = ?");
            $stmt->execute([(int)$project_id, $_SESSION['gebruiker_id']]);

            if ($stmt->fetch()) {
                // Nieuwe volgorde = hoogste bestaande volgorde + 1, dus het
                // nieuwe item komt altijd onderaan de lijst te staan.
                $stmt = $pdo->prepare("SELECT COALESCE(MAX(volgorde), 0) + 1 FROM prioriteiten WHERE gebruiker_id = ?");
                $stmt->execute([$_SESSION['gebruiker_id']]);
                $nieuwe_volgorde = $stmt->fetchColumn();

                // INSERT IGNORE: als dit project al op de lijst stond, zou de
                // UNIQUE-constraint (zie database.sql) een fout geven — IGNORE
                // negeert die fout gewoon in plaats van het script te laten crashen.
                $stmt = $pdo->prepare("INSERT IGNORE INTO prioriteiten (gebruiker_id, project_id, volgorde, notitie) VALUES (?, ?, ?, ?)");
                $stmt->execute([$_SESSION['gebruiker_id'], (int)$project_id, $nieuwe_volgorde, $notitie === '' ? null : $notitie]);
                zet_flash_bericht('Project toegevoegd aan de prioriteitenlijst.');
            }
        }
    } elseif ($actie === 'verwijderen_prioriteit') {
        $id = $_POST['id'] ?? '';
        if (ctype_digit((string)$id)) {
            $stmt = $pdo->prepare("DELETE FROM prioriteiten WHERE id = ? AND gebruiker_id = ?");
            $stmt->execute([(int)$id, $_SESSION['gebruiker_id']]);
            herorden_prioriteiten($pdo, $_SESSION['gebruiker_id']);
            zet_flash_bericht('Project van de prioriteitenlijst verwijderd.');
        }
    } elseif ($actie === 'notitie_bijwerken') {
        $id = $_POST['id'] ?? '';
        $notitie = trim($_POST['notitie'] ?? '');
        if (ctype_digit((string)$id)) {
            $stmt = $pdo->prepare("UPDATE prioriteiten SET notitie = ? WHERE id = ? AND gebruiker_id = ?");
            $stmt->execute([$notitie === '' ? null : $notitie, (int)$id, $_SESSION['gebruiker_id']]);
            zet_flash_bericht('Notitie opgeslagen.');
        }
    } elseif ($actie === 'omhoog' || $actie === 'omlaag') {
        $id = $_POST['id'] ?? '';
        if (ctype_digit((string)$id)) {
            verplaats_prioriteit($pdo, $_SESSION['gebruiker_id'], (int)$id, $actie);
        }
    }

    // Na elke actie terug naar de homepage, direct naar de prioriteitenlijst
    // gescrold (via het #prioriteiten-anker) in plaats van weer bovenaan.
    header('Location: index.php#prioriteiten');
    exit;
}

// Haal de 4 meest recente projecten op voor de preview
// WHERE gebruiker_id = ? zorgt dat je alleen je eigen projecten ziet, niet die van andere gebruikers — daarom wordt hier nu wél geprepared/geexecute met een parameter, in plaats van de simpele query() van hiervoor
// worden georderd op aanmaakdatum (aangemaakt_op) in aflopende volgorde (DESC) en beperkt tot 4 resultaten (LIMIT 4)
$stmt = $pdo->prepare("SELECT * FROM projecten WHERE gebruiker_id = ? ORDER BY aangemaakt_op DESC LIMIT 4");
$stmt->execute([$_SESSION['gebruiker_id']]);
$recente_projecten = $stmt->fetchAll();

// Prioriteitenlijst van de ingelogde gebruiker ophalen, met de bijbehorende
// projectgegevens erbij gejoined, gesorteerd op volgorde.
$stmt = $pdo->prepare(
    "SELECT pr.id, pr.notitie, p.naam, p.status, p.garenkleur
     FROM prioriteiten pr
     JOIN projecten p ON pr.project_id = p.id
     WHERE pr.gebruiker_id = ?
     ORDER BY pr.volgorde ASC"
);
$stmt->execute([$_SESSION['gebruiker_id']]);
$prioriteiten = $stmt->fetchAll();

// Projecten die nog NIET op de prioriteitenlijst staan, voor de dropdown
// waarmee je een nieuw project aan de lijst kunt toevoegen.
$stmt = $pdo->prepare(
    "SELECT id, naam FROM projecten
     WHERE gebruiker_id = ?
     AND id NOT IN (SELECT project_id FROM prioriteiten WHERE gebruiker_id = ?)
     ORDER BY naam"
);
$stmt->execute([$_SESSION['gebruiker_id'], $_SESSION['gebruiker_id']]);
$beschikbare_projecten = $stmt->fetchAll();

$flash_bericht = haal_flash_bericht();

//start daadwerkelijk de pagina output
require 'includes/header.php';
?>

<section class="hero">
    <div>
        <h1>Van bol garen tot afgewerkt patroon</h1>
        <p>Houd bij welke haakprojecten klaar zijn en welke nog onderhanden zijn, samen met het patroon, garen en haaknaaldmaat die je gebruikte.</p>
        <a href="projecten/project_toevoegen.php" class="knop">Nieuw project toevoegen</a>
        <a href="projecten/projecten.php" class="knop secundair">Bekijk alle projecten</a>
    </div>
    <!-- Vergelijkbaar met het logo in de header, maar hier is het een grotere versie van het logo dat roterend wordt weergegeven. -->
    <svg class="hero-logo-groot" viewBox="0 0 100 100" role="img" aria-label="Roterend Haakdraad-logo">
        <circle cx="50" cy="50" r="42" fill="none" stroke="#C98A3B" stroke-width="6" stroke-dasharray="8 6"/>
        <circle cx="50" cy="50" r="30" fill="none" stroke="#A63D40" stroke-width="6" stroke-dasharray="6 5"/>
        <circle cx="50" cy="50" r="18" fill="#4C6444"/>
    </svg>
</section>

<!-- Vergelijkbaar met de footer.php, maar dan omgedraait. Dit zorgt voor een visueel blok voor de recente projecten.  -->
<svg class="schulprand" viewBox="0 0 1200 40" preserveAspectRatio="none" aria-hidden="true">
    <path d="M0,40 Q30,0 60,40 Q90,0 120,40 Q150,0 180,40 Q210,0 240,40 Q270,0 300,40 Q330,0 360,40 Q390,0 420,40 Q450,0 480,40 Q510,0 540,40 Q570,0 600,40 Q630,0 660,40 Q690,0 720,40 Q750,0 780,40 Q810,0 840,40 Q870,0 900,40 Q930,0 960,40 Q990,0 1020,40 Q1050,0 1080,40 Q1110,0 1140,40 Q1170,0 1200,40 L1200,40 L0,40 Z" fill="#2B2A28"/>
</svg>

<!-- Prioriteitenlijst: hier kun je bepalen aan welke projecten je als eerste
     verder wilt werken, met een notitieveldje per project (bv. "wacht op
     garen") en knopjes om de volgorde aan te passen. Geen limiet op het
     aantal items — de lijst groeit gewoon mee. -->
<section class="sectie fade-in" id="prioriteiten">
    <h2>Prioriteitenlijst</h2>
    <p>Bepaal zelf aan welke projecten je als eerste verder wilt werken.</p>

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

    <?php if (empty($prioriteiten)): ?>
        <p>Nog geen projecten op je prioriteitenlijst.</p>
    <?php else: ?>
        <ul class="prioriteiten-lijst">
            <?php foreach ($prioriteiten as $index => $item): ?>
                <li class="prioriteit-item">
                    <!-- Omhoog/omlaag zijn allebei losse formuliertjes die terugsturen naar
                         index.php met een verborgen "actie"-veld, precies zoals bij bewerken/verwijderen
                         op de andere pagina's. De eerste krijgt geen "omhoog"-knop, de laatste geen "omlaag". -->
                    <div class="prioriteit-volgorde">
                        <form method="post" action="index.php#prioriteiten">
                            <input type="hidden" name="actie" value="omhoog">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="pijl-knop" aria-label="Omhoog" <?= $index === 0 ? 'disabled' : '' ?>>▲</button>
                        </form>
                        <span class="prioriteit-nummer"><?= $index + 1 ?></span>
                        <form method="post" action="index.php#prioriteiten">
                            <input type="hidden" name="actie" value="omlaag">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="pijl-knop" aria-label="Omlaag" <?= $index === count($prioriteiten) - 1 ? 'disabled' : '' ?>>▼</button>
                        </form>
                    </div>

                    <div class="prioriteit-inhoud">
                        <span class="status-badge <?= $item['status'] ?>">
                            <?= $item['status'] === 'todo' ? 'To-Do' : ($item['status'] === 'wip' ? 'Onderhanden' : 'Voltooid') ?>
                        </span>
                        <strong>
                            <span class="garen-swatch" style="background-color: <?= htmlspecialchars($item['garenkleur']) ?>"></span>
                            <?= htmlspecialchars($item['naam']) ?>
                        </strong>

                        <!-- Notitieveld: elk item heeft zijn eigen klein formuliertje, zodat je
                             de notitie los van de rest kunt bijwerken zonder iets anders te wijzigen. -->
                        <form method="post" action="index.php#prioriteiten" class="prioriteit-notitie-form">
                            <input type="hidden" name="actie" value="notitie_bijwerken">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <textarea name="notitie" rows="2" placeholder="Notitie, bv. 'wacht nog op garen'"><?= htmlspecialchars($item['notitie'] ?? '') ?></textarea>
                            <button type="submit" class="knop secundair klein">Opslaan</button>
                        </form>
                    </div>

                    <form method="post" action="index.php#prioriteiten" onsubmit="return confirm('Van de prioriteitenlijst verwijderen?');">
                        <input type="hidden" name="actie" value="verwijderen_prioriteit">
                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                        <button type="submit" class="knop secundair klein">Verwijderen</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <!-- Formulier om een project aan de lijst toe te voegen. Als er geen
         projecten meer over zijn om toe te voegen (alles staat al op de lijst,
         of er bestaan nog geen projecten), tonen we in plaats daarvan een
         passende melding. -->
    <?php if (!empty($beschikbare_projecten)): ?>
        <form method="post" action="index.php#prioriteiten" class="formulier prioriteit-toevoegen-form">
            <input type="hidden" name="actie" value="toevoegen_prioriteit">
            <div class="form-veld">
                <label for="project_id">Project</label>
                <select id="project_id" name="project_id" required>
                    <?php foreach ($beschikbare_projecten as $beschikbaar_project): ?>
                        <option value="<?= $beschikbaar_project['id'] ?>"><?= htmlspecialchars($beschikbaar_project['naam']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-veld">
                <label for="notitie">Notitie (optioneel)</label>
                <input type="text" id="notitie" name="notitie" placeholder="bv. wacht nog op garen">
            </div>
            <button type="submit" class="knop">Toevoegen aan prioriteitenlijst</button>
        </form>
    <?php elseif (empty($prioriteiten)): ?>
        <p>Je hebt nog geen projecten om aan de lijst toe te voegen. <a href="projecten/project_toevoegen.php">Voeg er eerst een toe</a>.</p>
    <?php else: ?>
        <p>Al je projecten staan al op de prioriteitenlijst.</p>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
