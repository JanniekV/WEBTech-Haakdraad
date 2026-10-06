<?php
// Schrijft één feedback-melding als nieuwe regel in logs/feedback.log.
// Elke regel is een stukje JSON ("JSON Lines"). Dat heeft twee voordelen:
// het blijft leesbaar, én een bericht met meerdere regels of vreemde tekens
// kan de structuur van het logbestand nooit stukmaken, omdat json_encode
// alles netjes escaped.
function schrijf_feedback_log(array $gegevens): bool
{
    $map = __DIR__ . '/../logs';

    // De logs-map aanmaken als die er nog niet is
    if (!is_dir($map) && !mkdir($map, 0755, true)) {
        return false;
    }

    // Het logbestand mag nooit via de browser op te vragen zijn (daar staan
    // bijvoorbeeld e-mailadressen in). Dit .htaccess-bestand blokkeert
    // alle toegang via Apache. Het wordt eenmalig aangemaakt.
    $htaccess = $map . '/.htaccess';
    if (!file_exists($htaccess)) {
        file_put_contents($htaccess, "Require all denied\n");
    }

    $gegevens = ['tijdstip' => date('Y-m-d H:i:s')] + $gegevens;
    $regel = json_encode($gegevens, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";

    // FILE_APPEND: voeg toe aan het einde in plaats van het bestand te
    // overschrijven. LOCK_EX: als twee mensen tegelijk feedback insturen,
    // wachten ze op elkaar zodat hun regels niet door elkaar heen komen.
    return file_put_contents($map . '/feedback.log', $regel, FILE_APPEND | LOCK_EX) !== false;
}
