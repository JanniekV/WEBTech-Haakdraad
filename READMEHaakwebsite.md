# Haakdraad — haakproject-tracker

Schoolproject: dynamische website (HTML, CSS, JavaScript, PHP, MySQL) om haakprojecten
en patronen bij te houden.

## Installatie (XAMPP/MAMP)

1. Zet de map `haakwebsite` in je `htdocs`-map (XAMPP) of `htdocs`/`Sites` (MAMP).
2. Start Apache en MySQL vanuit het XAMPP/MAMP-configuratiescherm.
3. Open **phpMyAdmin** (meestal `http://localhost/phpmyadmin`).
4. Ga naar het tabblad **Importeren** (of **SQL**) en importeer `database.sql`.
   Dit maakt de database `haaktracker` aan met twee tabellen en wat voorbeelddata.
5. Open de site in je browser: `http://localhost/haakwebsite/`.

Kopieer `.env.example` naar `.env` en vul je databasewachtwoord (en Mailtrap-gegevens) in.

## Mappenstructuur

```
haakwebsite/
├── css/style.css          Alle styling, kleuren, animaties, responsive layout
├── js/script.js           Mobiel menu + fade-in scroll-animatie
├── includes/
│   ├── db.php             Databaseverbinding (PDO)
│   ├── header.php         Navigatiebalk + roterend logo (op elke pagina)
│   └── footer.php         Footer + schulprand-motief
├── index.php              Homepage
├── projecten.php          Projectenoverzicht + filter op status
├── project_toevoegen.php  Formulier om een project toe te voegen
├── project_bewerken.php   Project bewerken/verwijderen
├── patronen.php           Patronenoverzicht
├── patroon_toevoegen.php  Formulier om een patroon toe te voegen
├── patroon_bewerken.php   Patroon bewerken/verwijderen
└── database.sql           Databaseschema + voorbeelddata
```

## Hoe elke uservstory is ingevuld

| Userstory | Waar / hoe |
|---|---|
| 1. Duidelijke homepage-navigatie | `includes/header.php` wordt op elke pagina ingeladen — één navbar, overal hetzelfde |
| 2. Roterend logo | CSS `@keyframes draai` in `style.css`, gebruikt `transform` (GPU-versneld, geen invloed op prestaties), met `prefers-reduced-motion`-fallback |
| 3. Boeiende animaties | (1) roterend logo, (2) fade-in bij scrollen via `IntersectionObserver` in `script.js`, (3) hover-effect op projectkaarten — dat zijn er drie, ruim boven het minimum van twee |
| 4. Registratie van gegevens | `project_toevoegen.php` en `patroon_toevoegen.php`: server-side validatie (verplichte velden, getalcontrole, URL-check, datumlogica) + PDO prepared statements tegen SQL-injectie |
| 5. Gegevensbeheer, 2 soorten gegevens | Tabellen `projecten` en `patronen`, elk met eigen overzichts-, toevoeg- en bewerkpagina (CRUD: aanmaken, lezen, bijwerken, verwijderen) |
| 6. Consistente gebruikerservaring | Eén `style.css` met CSS-variabelen, dezelfde header/footer overal |
| 7. Responsief ontwerp | CSS Grid met `auto-fill`, mobiel hamburgermenu onder 760px, `clamp()` voor vloeiende tekstgroottes |

## Nog te doen / ideeën om verder uit te werken

- Inloggen/gebruikersaccounts, als de opdracht dat vereist
- Foto's uploaden per project
- Zoekfunctie naast de statusfilter
- Een `.htaccess` voor nettere URL's

## Composer, .env en export

Na het clonen: voer `composer install` uit (maakt de map `vendor/` aan) en kopieer
`.env.example` naar `.env`. `vendor/` en `.env` staan in `.gitignore`.

Gebruikte packages: `phpmailer/phpmailer` (feedbackmail), `dompdf/dompdf` (PDF-export),
`phpoffice/phpspreadsheet` (Excel-export) en `vlucas/phpdotenv` (leest `.env`).
Exporteren kan via de knoppen op de pagina's Projecten (met actief filter) en Patronen.
PhpSpreadsheet heeft de PHP-extensies `gd` en `zip` nodig (in XAMPP/MAMP aan te zetten in php.ini).
