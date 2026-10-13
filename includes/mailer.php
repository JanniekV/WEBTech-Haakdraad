<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Verstuurt een bevestigingsmail na het insturen van feedback.
// Geeft een array terug: ['ok' => true/false, 'fout' => 'tekst bij mislukken'].
// We gooien hier bewust geen fout naar buiten: de feedback zelf is op dat
// moment al gelogd, dus een mislukte mail mag de pagina niet laten crashen.
function stuur_feedback_bevestiging(string $naar_adres, string $naar_naam, string $type, string $bericht): array
{
    // Composer maakt vendor/autoload.php aan. Bestaat die niet, dan is
    // "composer install" nog niet uitgevoerd — dan geven we een duidelijke
    // melding terug in plaats van een onbegrijpelijke fatal error.
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        return ['ok' => false, 'fout' => 'PHPMailer is nog niet geïnstalleerd (voer "composer install" uit).'];
    }
    require_once $autoload;

    // De mailgegevens staan in het .env-bestand (dat in .gitignore staat).
    // env.php laadt dat bestand. Ontbreekt MAIL_HOST, dan is .env niet ingevuld.
    require_once __DIR__ . '/env.php';
    if (env('MAIL_HOST') === null) {
        return ['ok' => false, 'fout' => '.env ontbreekt of MAIL_HOST is niet ingevuld (kopieer .env.example naar .env).'];
    }
    $config = [
        'host'       => env('MAIL_HOST'),
        'poort'      => (int) env('MAIL_POORT', 2525),
        'gebruiker'  => env('MAIL_GEBRUIKER', ''),
        'wachtwoord' => env('MAIL_WACHTWOORD', ''),
        'van_adres'  => env('MAIL_VAN_ADRES', 'noreply@haakdraad.test'),
        'van_naam'   => env('MAIL_VAN_NAAM', 'Haakdraad'),
    ];

    // true = PHPMailer gooit een Exception bij een fout, die we hieronder opvangen
    $mail = new PHPMailer(true);

    try {
        // --- Verbinding met de mailserver ---
        $mail->isSMTP();
        $mail->Host       = $config['host'];
        $mail->Port       = $config['poort'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['gebruiker'];
        $mail->Password   = $config['wachtwoord'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet    = 'UTF-8';

        // --- Afzender en ontvanger ---
        $mail->setFrom($config['van_adres'], $config['van_naam']);
        $mail->addAddress($naar_adres, $naar_naam);

        // --- Inhoud ---
        // htmlspecialchars: het bericht is invoer van een gebruiker en komt
        // hier in HTML terecht, dus speciale tekens moeten veilig worden gemaakt.
        // nl2br behoudt de regelafbrekingen die de gebruiker zelf typte.
        $veilig_naam    = htmlspecialchars($naar_naam);
        $veilig_type    = htmlspecialchars($type);
        $veilig_bericht = nl2br(htmlspecialchars($bericht));

        $mail->isHTML(true);
        $mail->Subject = 'We hebben je feedback ontvangen';
        $mail->Body    = "<p>Hoi {$veilig_naam},</p>"
                       . "<p>Bedankt voor je {$veilig_type}! We hebben je bericht ontvangen:</p>"
                       . "<blockquote>{$veilig_bericht}</blockquote>"
                       . "<p>Groetjes,<br>Haakdraad</p>";
        // AltBody is de platte-tekstversie, voor mailprogramma's zonder HTML.
        $mail->AltBody = "Hoi {$naar_naam},\n\nBedankt voor je {$type}! We hebben je bericht ontvangen:\n\n{$bericht}\n\nGroetjes,\nHaakdraad";

        $mail->send();
        return ['ok' => true, 'fout' => ''];
    } catch (Exception $e) {
        // ErrorInfo bevat de leesbare reden (bv. verkeerde inloggegevens)
        return ['ok' => false, 'fout' => $mail->ErrorInfo];
    }
}
