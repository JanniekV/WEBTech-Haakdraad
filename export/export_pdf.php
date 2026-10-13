<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
// Exporteert de projecten of patronen van de ingelogde gebruiker naar PDF.
// Aanroepen met bv. export_pdf.php?soort=projecten&status=wip
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/export_data.php';
vereis_login();

$data = haal_export_data(
    $pdo,
    (int) $_SESSION['gebruiker_id'],
    $_GET['soort'] ?? '',
    $_GET['status'] ?? 'alle'
);
if ($data === null) {
    header('Location: ../index.php');
    exit;
}

// Dompdf zet HTML + CSS om naar een PDF. Daarom bouwen we hieronder gewoon
// een HTML-tabel op. htmlspecialchars() is hier net zo nodig als op de
// gewone pagina's: de gegevens zijn invoer van gebruikers.
$html = '<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #2B2A28; }
    h1 { font-size: 18px; color: #A63D40; margin-bottom: 2px; }
    p.sub { margin: 0 0 12px; color: #5A5750; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #4C6444; color: #fff; text-align: left; padding: 5px; }
    td { padding: 5px; border-bottom: 1px solid #E4DED2; vertical-align: top; }
    tr:nth-child(even) td { background: #EFEAE0; }
</style>';
$html .= '<h1>' . htmlspecialchars($data['titel']) . '</h1>';
$html .= '<p class="sub">Haakdraad — ' . htmlspecialchars($_SESSION['gebruikersnaam'] ?? '') . ' — ' . date('d-m-Y') . '</p>';

if (empty($data['rijen'])) {
    $html .= '<p>Geen gegevens om te exporteren.</p>';
} else {
    $html .= '<table><thead><tr>';
    foreach ($data['kolommen'] as $kolom) {
        $html .= '<th>' . htmlspecialchars($kolom) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($data['rijen'] as $rij) {
        $html .= '<tr>';
        foreach ($rij as $cel) {
            $html .= '<td>' . nl2br(htmlspecialchars((string) $cel)) . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';
}

// Dompdf-instellingen: geen externe bestanden/URL's laden (veiliger)
$opties = new Dompdf\Options();
$opties->set('isRemoteEnabled', false);

$dompdf = new Dompdf\Dompdf($opties);
$dompdf->loadHtml($html, 'UTF-8');
// Liggend (landscape), omdat er veel kolommen naast elkaar staan
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

// Attachment => true zorgt dat de browser het bestand downloadt
$dompdf->stream($data['bestandsnaam'] . '.pdf', ['Attachment' => true]);
exit;
