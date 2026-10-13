<?php
// Pagina's in een submap zetten $basis = '../'; de hoofdpagina niet. Zo kloppen alle links vanuit elke map.
$basis = $basis ?? '';
// Bepaal welke pagina actief is, zodat de navbar dit kan tonen
// is een ingebouwde PHP-variabele die het pad van het huidige script bevat, bijvoorbeeld /haakwebsite/projecten.php
// basename() haalt daar alleen het laatste stukje uit dus alleen projecten.php, zonder de mappen ervoor.
$huidige_pagina = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Zorgt ervoor dat de juiste pagina wordt weergegeven in de zoekresultaten van Google -->
     <!-- Mocht de juiste titel niet opgehaald kunnen worden valt hij terug op enkel "Haakdraad" als titel. -->
    <title><?= isset($paginatitel) ? htmlspecialchars($paginatitel) . ' — Haakdraad' : 'Haakdraad' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=Karla:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $basis ?>assets/css/style.css">
    <?php if (!empty($extra_css)): ?>
    <!-- Internal stylesheet met de kleuren uit de database (alleen gevalideerde kleurcodes, zie helpers.php) -->
    <style>
<?= $extra_css ?>    </style>
    <?php endif; ?>
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <!-- Maakt het logo SVG en tekst -->
        <!-- aria-label geeft een schermlezer een duidelijke omschrijving, omdat de link zelf geen leesbare tekst bevat -->
        <a href="<?= $basis ?>index.php" class="logo-link" aria-label="Naar de homepage">
            <svg class="logo-rotor" viewBox="0 0 100 100" role="img" aria-hidden="true">
                <!-- De eerste twee cirkels hebben fill="none" (geen vulling, alleen een rand/stroke) en stroke-dasharray="8 6" dat maakt er een gestippelde/gestreepte cirkelrand van (8 eenheden lijn, dan 6 eenheden gat, herhaald). -->
                <circle cx="50" cy="50" r="42" fill="none" stroke="#C98A3B" stroke-width="6" stroke-dasharray="8 6"/>
                <circle cx="50" cy="50" r="30" fill="none" stroke="#A63D40" stroke-width="6" stroke-dasharray="6 5"/>
                <circle cx="50" cy="50" r="18" fill="#4C6444"/>
            </svg>
            <span class="logo-tekst">Haakdraad</span>
        </a>
        <nav class="hoofdnavigatie" aria-label="Hoofdnavigatie">
            <!-- Dit is het hamburgermenu-knopje, dat alleen zichtbaar wordt op kleine schermen -->
            <!-- aria-expanded="false" vertelt een schermlezer of het menu open of dicht is. In js/script.js wordt dit dynamisch aangepast zodra iemand erop klikt. aria-controls="navLijst" koppelt de knop expliciet aan het menu dat hij bedient. -->
            <button class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="navLijst" aria-label="Menu openen">
                <!-- De drie lege <span>-elementjes worden met CSS tot drie horizontale streepjes gestyled -->
                <span></span><span></span><span></span>
            </button>
            <ul class="nav-lijst" id="navLijst">
                <!-- Als de huidige pagina overeenkomt met de link, krijgt die link de class "actief" zodat hij visueel opvalt. Dit wordt gedaan met een inline PHP-voorwaarde -->
                <li><a href="<?= $basis ?>index.php" class="<?= $huidige_pagina === 'index.php' ? 'actief' : '' ?>">Home</a></li>
                <!-- Alleen ingelogde gebruikers krijgen de interne links + een uitlogknop te zien. Niet-ingelogde bezoekers krijgen alleen inloggen/registreren, want zonder account mag je de rest van de site niet gebruiken (dat wordt hieronder ook echt afgedwongen via vereis_login() op elke pagina). -->
                <?php if (ingelogd()): ?>
                    <li><a href="<?= $basis ?>projecten/projecten.php" class="<?= $huidige_pagina === 'projecten.php' || $huidige_pagina === 'project_toevoegen.php' || $huidige_pagina === 'project_bewerken.php' ? 'actief' : '' ?>">Projecten</a></li>
                    <li><a href="<?= $basis ?>patronen/patronen.php" class="<?= $huidige_pagina === 'patronen.php' || $huidige_pagina === 'patroon_toevoegen.php' || $huidige_pagina === 'patroon_bewerken.php' ? 'actief' : '' ?>">Patronen</a></li>
                    <li><a href="<?= $basis ?>account/backup.php" class="<?= $huidige_pagina === 'backup.php' ? 'actief' : '' ?>">Back-up</a></li>
                    <li><a href="<?= $basis ?>account/feedback.php" class="<?= $huidige_pagina === 'feedback.php' ? 'actief' : '' ?>">Feedback</a></li>
                    <li><a href="<?= $basis ?>auth/uitloggen.php">Uitloggen (<?= htmlspecialchars($_SESSION['gebruikersnaam']) ?>)</a></li>
                <?php else: ?>
                    <li><a href="<?= $basis ?>auth/inloggen.php" class="<?= $huidige_pagina === 'inloggen.php' ? 'actief' : '' ?>">Inloggen</a></li>
                    <li><a href="<?= $basis ?>auth/registreren.php" class="<?= $huidige_pagina === 'registreren.php' ? 'actief' : '' ?>">Account aanmaken</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<!-- Wordt hier geopend, maar nog niet gesloten. De inhoud van de pagina wordt hier geplaatst, en daarna wordt het main-element gesloten in de footer.php. -->
<main class="site-main">
