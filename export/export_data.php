<?php
// Gedeelde functie voor de PDF- en Excel-export: haalt de gegevens van de
// ingelogde gebruiker op en geeft ze terug in één vast formaat, zodat
// export_pdf.php en export_xls.php dezelfde gegevens gebruiken.
//
// Geeft terug: ['titel' => ..., 'bestandsnaam' => ..., 'kolommen' => [...], 'rijen' => [[...], ...]]
// of null als de gevraagde soort onbekend is.
function haal_export_data(PDO $pdo, int $gebruiker_id, string $soort, string $status): ?array
{
    $datum = date('Y-m-d');

    if ($soort === 'projecten') {
        // Zelfde query als projecten.php, inclusief het filter op status en altijd op gebruiker_id
        $toegestaan = ['alle', 'todo', 'wip', 'voltooid'];
        if (!in_array($status, $toegestaan, true)) {
            $status = 'alle';
        }
        $namen = ['todo' => 'To-Do', 'wip' => 'Onderhanden', 'voltooid' => 'Voltooid'];

        $sql = "SELECT p.*, pa.naam AS patroonnaam FROM projecten p
                LEFT JOIN patronen pa ON p.patroon_id = pa.id WHERE p.gebruiker_id = ?";
        $parameters = [$gebruiker_id];
        if ($status !== 'alle') {
            $sql .= " AND p.status = ?";
            $parameters[] = $status;
        }
        $sql .= " ORDER BY p.startdatum DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($parameters);

        $rijen = [];
        foreach ($stmt->fetchAll() as $p) {
            $rijen[] = [
                $p['naam'],
                $namen[$p['status']] ?? $p['status'],
                $p['garen'],
                (float) $p['haaknaaldmaat'],
                $p['patroonnaam'] ?? '',
                date('d-m-Y', strtotime($p['startdatum'])),
                $p['einddatum'] ? date('d-m-Y', strtotime($p['einddatum'])) : '',
                $p['notities'] ?? '',
            ];
        }
        return [
            'titel'        => 'Haakprojecten' . ($status !== 'alle' ? ' — ' . $namen[$status] : ''),
            'bestandsnaam' => 'haakprojecten-' . $datum,
            'kolommen'     => ['Naam', 'Status', 'Garen', 'Naald (mm)', 'Patroon', 'Gestart', 'Klaar', 'Notities'],
            'rijen'        => $rijen,
        ];
    }

    if ($soort === 'patronen') {
        $stmt = $pdo->prepare("SELECT * FROM patronen WHERE gebruiker_id = ? ORDER BY naam");
        $stmt->execute([$gebruiker_id]);

        $rijen = [];
        foreach ($stmt->fetchAll() as $p) {
            $rijen[] = [
                $p['naam'],
                ucfirst($p['moeilijkheidsgraad']),
                $p['ontwerper'] ?? '',
                $p['categorie'] ?? '',
                $p['bron_url'] ?? '',
                $p['notities'] ?? '',
            ];
        }
        return [
            'titel'        => 'Haakpatronen',
            'bestandsnaam' => 'haakpatronen-' . $datum,
            'kolommen'     => ['Naam', 'Moeilijkheid', 'Ontwerper', 'Categorie', 'Bron', 'Notities'],
            'rijen'        => $rijen,
        ];
    }

    return null;
}
