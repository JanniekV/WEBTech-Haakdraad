-- Database schema voor de Haakproject-tracker
-- Importeer dit bestand via phpMyAdmin (tabblad "SQL") of:
-- mysql -u root -p < database.sql

-- LET OP: als je de site al eerder had geïnstalleerd zonder accounts, verwijder
-- dan eerst de oude database en importeer dit bestand daarna helemaal opnieuw:
--   DROP DATABASE IF EXISTS haaktracker;
-- (dit gooit je eerder ingevoerde testdata weg, want het schema hieronder is
-- gewijzigd: elke tabel heeft nu een gebruiker_id-koppeling)
--
-- Heb je de site al mét accounts draaien en wil je je bestaande projecten en
-- patronen NIET kwijtraken? Dan hoef je niet de hele database opnieuw te
-- importeren — voer in phpMyAdmin (tabblad "SQL") alleen het losse
-- "CREATE TABLE IF NOT EXISTS prioriteiten (...)"-blok hieronder uit
-- (selecteer die paar regels en plak ze apart in het SQL-tabblad).
--
-- Heb je de site al draaien mét het "wip"/"voltooid"-schema van hiervoor
-- (dus zonder de "todo"-status)? Voer dan dit ene commando los uit om de
-- kolom uit te breiden, zonder je bestaande projecten kwijt te raken:
--   ALTER TABLE projecten MODIFY status ENUM('todo', 'wip', 'voltooid') NOT NULL DEFAULT 'todo';

CREATE DATABASE IF NOT EXISTS haaktracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE haaktracker;

-- Tabel 1: Gebruikers (accounts). Wachtwoorden worden nooit als platte tekst
-- opgeslagen, alleen als hash (zie password_hash() in registreren.php).
CREATE TABLE IF NOT EXISTS gebruikers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gebruikersnaam VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    wachtwoord_hash VARCHAR(255) NOT NULL,
    aangemaakt_op TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel 2: Patronen (moet eerst bestaan, want projecten verwijst hiernaar).
-- Elk patroon hoort nu bij precies één gebruiker (gebruiker_id).
CREATE TABLE IF NOT EXISTS patronen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gebruiker_id INT NOT NULL,
    naam VARCHAR(100) NOT NULL,
    ontwerper VARCHAR(100) NULL,
    bron_url VARCHAR(255) NULL,
    moeilijkheidsgraad ENUM('beginner', 'gevorderd', 'expert') NOT NULL DEFAULT 'beginner',
    categorie VARCHAR(50) NULL,
    notities TEXT NULL,
    aangemaakt_op TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (gebruiker_id) REFERENCES gebruikers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabel 3: Haakprojecten. Ook hier hoort elk project bij precies één gebruiker.
CREATE TABLE IF NOT EXISTS projecten (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gebruiker_id INT NOT NULL,
    naam VARCHAR(100) NOT NULL,
    status ENUM('todo', 'wip', 'voltooid') NOT NULL DEFAULT 'todo',
    garen VARCHAR(100) NOT NULL,
    garenkleur VARCHAR(7) NOT NULL DEFAULT '#A63D40',
    haaknaaldmaat DECIMAL(3,1) NOT NULL,
    patroon_id INT NULL,
    startdatum DATE NOT NULL,
    einddatum DATE NULL,
    notities TEXT NULL,
    aangemaakt_op TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (gebruiker_id) REFERENCES gebruikers(id) ON DELETE CASCADE,
    FOREIGN KEY (patroon_id) REFERENCES patronen(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tabel 4: Prioriteitenlijst. Koppelt een bestaand project aan een gebruiker,
-- met een eigen volgorde (voor de rangschikking) en een optionele notitie
-- (bv. "wacht nog op garen"). UNIQUE zorgt dat je hetzelfde project niet
-- twee keer op je eigen lijst kunt zetten.
CREATE TABLE IF NOT EXISTS prioriteiten (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gebruiker_id INT NOT NULL,
    project_id INT NOT NULL,
    volgorde INT NOT NULL,
    notitie TEXT NULL,
    aangemaakt_op TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (gebruiker_id) REFERENCES gebruikers(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projecten(id) ON DELETE CASCADE,
    UNIQUE KEY unieke_project_per_gebruiker (gebruiker_id, project_id)
) ENGINE=InnoDB;

-- Geen testdata meer hardcoded in dit bestand: elk project/patroon heeft nu
-- een gebruiker_id nodig die naar een bestaande rij in "gebruikers" verwijst,
-- en een wachtwoord(-hash) hoort nooit los in een SQL-bestand te staan.
-- Maak dus eerst een account aan via registreren.php, en voeg daarna zelf
-- een paar projecten/patronen toe — bijvoorbeeld deze twee patronen en twee
-- projecten die je hiervoor als testdata gebruikte:
--
--   INSERT INTO patronen (gebruiker_id, naam, ontwerper, bron_url, moeilijkheidsgraad, categorie) VALUES
--   (1, 'Granny Square Deken', 'Anna B.', 'https://www.ravelry.com', 'beginner', 'Deken'),
--   (1, 'Amigurumi Vosje', 'Lauren Espy', 'https://www.ravelry.com', 'gevorderd', 'Amigurumi');
--
--   INSERT INTO projecten (gebruiker_id, naam, status, garen, garenkleur, haaknaaldmaat, patroon_id, startdatum, einddatum, notities) VALUES
--   (1, 'Herfstdeken', 'wip', 'Scheepjes Stone Washed', '#A63D40', 4.0, 1, '2026-08-01', NULL, 'Rij 40 van 120, kleurwissel gaat goed.'),
--   (1, 'Vosje voor Mila', 'voltooid', 'DMC Natura Just Cotton', '#C98A3B', 2.5, 2, '2026-06-10', '2026-06-28', 'Eerste amigurumi, staartje was lastig.');
--
-- (vervang de 1 door het echte id van je eigen account, te vinden via
-- SELECT id FROM gebruikers; als je maar één account hebt aangemaakt is dat sowieso 1)
