<?php
// Hulpfuncties voor de garenkleuren (de bolletjes naast projectnamen).
//
// Elk project heeft een eigen kleur uit de database. Die kleur kan niet vooraf
// in style.css staan, maar we willen ook geen inline style="..." in de HTML.
// Oplossing: per kleur die op de pagina voorkomt maken we een CSS-klasse aan
// (bv. .kleur-a63d40) in een internal stylesheet in de <head> (zie header.php).

// Geeft de klassenaam bij een kleurcode, bv. '#A63D40' wordt 'kleur-a63d40'.
// Alleen een geldige kleurcode (# + 6 hex-tekens) wordt gebruikt; bij iets anders
// geven we een standaardklasse terug. Zo kan er nooit ongecontroleerde
// invoer in de CSS terechtkomen.
function kleur_klasse(string $hex): string
{
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $hex)) {
        return 'kleur-standaard';
    }
    return 'kleur-' . strtolower(substr($hex, 1));
}

// Maakt de CSS-regels voor een lijst kleurcodes (dubbele kleuren komen maar
// één keer voor). Het resultaat zet je in $extra_css, dat header.php in de <head> plaatst.
function kleur_css(array $kleuren): string
{
    $css = '';
    foreach (array_unique($kleuren) as $hex) {
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $hex)) {
            $css .= '.' . kleur_klasse($hex) . ' { background-color: ' . strtolower($hex) . '; }' . "\n";
        }
    }
    return $css;
}
