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
// De opmaak staat in een extern bestand (assets/css/pdf.css) en wordt hier in de PDF gezet
$html = '<style>' . file_get_contents(__DIR__ . '/../assets/css/pdf.css') . '</style>';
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
