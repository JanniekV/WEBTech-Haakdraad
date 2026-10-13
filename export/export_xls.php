<?php
// $basis is het pad terug naar de hoofdmap. header.php, footer.php en auth.php gebruiken dit
// voor hun links, omdat deze pagina in een submap staat.
$basis = '../';
// Exporteert de projecten of patronen van de ingelogde gebruiker naar Excel (.xlsx).
// Aanroepen met bv. export_xls.php?soort=patronen
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/export_data.php';
vereis_login();

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Fill;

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

$spreadsheet = new Spreadsheet();
$blad = $spreadsheet->getActiveSheet();
// Werkbladnamen mogen max. 31 tekens en geen speciale tekens bevatten
$blad->setTitle(preg_match('/^Haakprojecten/', $data['titel']) ? 'Projecten' : 'Patronen');

// Kopregel (rij 1)
foreach ($data['kolommen'] as $i => $kolom) {
    $blad->setCellValue([$i + 1, 1], $kolom);
}
$laatste_kolom = Coordinate::stringFromColumnIndex(count($data['kolommen']));
$blad->getStyle("A1:{$laatste_kolom}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
$blad->getStyle("A1:{$laatste_kolom}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4C6444');

// Gegevens vanaf rij 2.
// Tekst gaat via setCellValueExplicit met TYPE_STRING: anders zou een
// notitie die met "=" begint door Excel als formule worden uitgevoerd.
foreach ($data['rijen'] as $r => $rij) {
    foreach ($rij as $c => $waarde) {
        if (is_float($waarde) || is_int($waarde)) {
            $blad->setCellValue([$c + 1, $r + 2], $waarde);
        } else {
            $blad->setCellValueExplicit([$c + 1, $r + 2], (string) $waarde, DataType::TYPE_STRING);
        }
    }
}

// Kolombreedte automatisch aanpassen en de kopregel vastzetten bij scrollen
foreach (range(1, count($data['kolommen'])) as $kolomnummer) {
    $blad->getColumnDimensionByColumn($kolomnummer)->setAutoSize(true);
}
$blad->freezePane('A2');

// Headers: vertelt de browser dat dit een Excel-download is
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $data['bestandsnaam'] . '.xlsx"');
header('Cache-Control: max-age=0');

(new Xlsx($spreadsheet))->save('php://output');
exit;
