# Bewerbungs-Tracker + Praktikums-Recherche

Dieses Projekt ist ein webbasierter Bewerbungstracker mit neuer Praktikums-Rechercheliste fuer FIAE/FISI im Raum Mannheim/Kaefertal.

## Was wurde neu gebaut

### 1) Praktikumsliste (Recherche)

- Neue Seite mit Filter, Suche und Tabelle: [public/research.php](public/research.php)
- Vollstaendige Sortierung per Klick auf Spaltenueberschriften: Rang, Unternehmen/Behoerde, Ort, Entfernung, Sektor, Oeffentlicher Dienst, Stadtwerke/Versorger, IHK-Status, Rating

### 2) Praktikumseintrag -> Bewerbung uebernehmen

- In der Praktikumsliste gibt es pro Zeile die Aktion "Als Bewerbung".
- Diese oeffnet das Bewerbungsformular bereits vorausgefuellt.
- Datei: [public/create.php](public/create.php)

### 3) CSV-Import fuer KI-Recherchelisten

- Neue Import-Seite: [public/research_import.php](public/research_import.php)
- Du kannst Listen aus einer anderen KI direkt als CSV einfuegen und importieren.

### 4) Starterdaten fuer Mannheim

- Schnellimport fuer erste Firmenliste: [public/research_seed.php](public/research_seed.php)

### 5) Datenbank-Erweiterung

- Neue Tabelle fuer Praktikums-Leads: internship_leads
- Automatische Schema-Anlage fuer bestehende Installationen in [includes/db.php](includes/db.php)
- Initialschema erweitert in [db/init.sql](db/init.sql)

### 6) UI-Anpassungen

- Navigation erweitert um Praktikumsliste
- Zusatzelemente fuer Filter/Sortierung/Badges in [public/css/style.css](public/css/style.css)

## Projektstruktur (wichtige Dateien)

- [public/research.php](public/research.php): Rechercheliste mit Filtern und Sortierung
- [public/research_create.php](public/research_create.php): Neuen Rechercheeintrag erstellen
- [public/research_edit.php](public/research_edit.php): Rechercheeintrag bearbeiten
- [public/research_delete.php](public/research_delete.php): Rechercheeintrag loeschen
- [public/research_import.php](public/research_import.php): CSV-Import fuer KI-Listen
- [public/research_seed.php](public/research_seed.php): Starterliste Mannheim importieren
- [public/create.php](public/create.php): Bewerbung erstellen (mit Lead-Vorbefuellung)

## Tech-Stack

| Bereich | Technologie |
| --- | --- |
| Backend | PHP 8.x (Vanilla) |
| Frontend | HTML5, CSS3, Vanilla JS |
| Datenbank | SQLite 3 |
| Server lokal | Docker (Nginx + PHP-FPM) |

## Nutzerhandbuch

### A) Lokaler Start (Windows + Docker)

1. In den Projektordner wechseln:

   `cd bewerbungs-tracker`

2. Container starten:

   `docker compose up -d`

3. Browser oeffnen:

   `http://localhost:8082`

4. Registrieren und einloggen.

Hinweis:

- Die SQLite-Datei wird im Ordner db erzeugt.

### B) Praktikumsliste nutzen

1. In der Navigation auf "Praktikumsliste" gehen.
2. Optional auf "Starterliste Mannheim importieren" klicken.
3. Ueber Suchfeld und Filter eingrenzen.
4. Ueber Spaltenueberschriften sortieren.
5. Bei passenden Treffern auf "Als Bewerbung" klicken.
6. Im Formular ggf. Details ergaenzen und speichern.

### C) CSV-Import nutzen

1. In der Praktikumsliste auf "CSV Import" klicken.
2. CSV in das Textfeld einfuegen.
3. Import starten.

Erwartete Kopfzeile (genau so):

```csv
company;location;distance_km;sector;public_service;utility_company;ihk_status;rating;source_url;notes
```

Beispiel:

```csv
company;location;distance_km;sector;public_service;utility_company;ihk_status;rating;source_url;notes
Stadt Mannheim - IT Service;Mannheim;5.0;Oeffentlicher Dienst;Ja;Nein;Offen - vorab klaeren;3;https://www.mannheim.de;IT Service und Support
MVV Energie AG;Mannheim;6.0;Kommunaler Versorger;Nein;Ja;Offen - vorab klaeren;4;https://www.mvv.de;Netzbetrieb und Infrastruktur
```

Import-Regeln:

- Trennzeichen: Semikolon ;
- Pflichtfelder: company, location
- rating: 1 bis 5 (sonst Standard 3)
- Doppelte Eintraege (company + location) werden uebersprungen

## Was soll ich einer anderen KI sagen

Nutze diesen Prompt, um eine importierbare Liste erzeugen zu lassen:

```text
Erstelle mir eine Liste mit Praktikumsstellen fuer Fachinformatiker Systemintegration (IHK) im Umkreis von 30 Minuten um Mannheim-Kaefertal.

Wichtige Bedingungen:
- Kein Auto, Fokus auf Fussweg/Fahrrad/OePNV
- Bitte nur realistische Arbeitgeber mit IT-Bezug
- Quellenlink pro Eintrag angeben
- Ausgabe als CSV mit Semikolon und exakt dieser Kopfzeile:
company;location;distance_km;sector;public_service;utility_company;ihk_status;rating;source_url;notes

Spaltenregeln:
- public_service: Ja oder Nein
- utility_company: Ja oder Nein
- rating: Zahl 1-5
- ihk_status: z.B. "Offen - vorab klaeren", "IHK anerkannt", "Rueckmeldung ausstehend"

Gib nur CSV aus, ohne Erklaertext davor oder danach.
```

## Hosting auf Webspace (z. B. lima-city)

### Ziel

Die App soll ueber Internet und mehrere Geraete erreichbar sein.

### Voraussetzungen beim Hoster

- PHP 8.x
- Schreibzugriff auf einen Datenordner
- Idealerweise moeglich: Document Root auf public setzen
- Optional besser: HTTPS aktivierbar (Let's Encrypt)

### Schritt-fuer-Schritt

1. Webspace/Domain im Hosting-Panel anlegen.
2. Projekt hochladen (FTP/SFTP), z. B. in /bewerbungs-tracker.
3. Document Root auf /bewerbungs-tracker/public setzen.
4. Sicherstellen, dass /bewerbungs-tracker/db beschreibbar ist.
5. HTTPS aktivieren.
6. Seite aufrufen, registrieren, testen.

### Wenn Document Root nicht auf public gesetzt werden kann

- Dann ist ein zusaetzliches Hardening noetig (Index-Forwarding + .htaccess-Regeln), damit interne Ordner nicht direkt erreichbar sind.
- Empfehlung: Das als naechsten Schritt einbauen, bevor die Seite oeffentlich genutzt wird.

## Backup und Betrieb

- Wichtigste Datei fuer Backup: [db/database.sqlite](db/database.sqlite)
- Backup-Intervall: mindestens taeglich oder vor groesseren Importen.

## Sicherheitshinweise

- Starke Passwoerter nutzen.
- HTTPS erzwingen.
- Keine sensiblen Daten in Klartext in Notizen speichern.
- Regelmaessig Backups testen (Restore-Probe).

## Bekannte Grenzen

- Pendelzeit wird aktuell nicht live per OePNV-API berechnet, sondern ueber manuell gepflegte Distanz/Notizen.
- Sehr grosse Datenmengen sind mit SQLite moeglich, aber fuer Shared Hosting ggf. weniger performant als MySQL.

## Naechste sinnvolle Erweiterungen

- Bulk-Import auch per Datei-Upload (nicht nur Copy/Paste)
- Ampel-Score fuer Pendelzeit (<=30 min bevorzugt)
- Direkte Verknuepfung Lead <-> Bewerbung als eigene Foreign-Key-Spalte
