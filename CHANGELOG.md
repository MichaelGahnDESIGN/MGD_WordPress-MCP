# Changelog

## [2.6.3] - 2026-12-30

- Baukasten 1.37.0: Updates kommen jetzt direkt von theme.michael-gahn.de. Automatische Updates sind aus, bis du sie mit deinem Konto einschaltest. Von Hand aktualisieren geht immer ohne Konto.

## [2.6.2] - 2026-12-26
- Baukasten 1.34.0: Updates tragen jetzt ein digitales Wasserzeichen, damit Originaldateien erkennbar bleiben. Dein Plugin läuft wie bisher ohne Konto weiter.

## [2.6.1] - 2026-12-25 — Einfach verbinden
- KI verbinden als Startseite; Start-Prompt direkt daneben.
- Geführter Setup-Prompt, geschützte Zwischenablage, klare Statusanzeigen und getrennte Freigaben.
- Gruppen und verständliche Bezeichnungen für Tool-Rechte, manuelle Einrichtung separat.
- Automatisierter Integrationstest mit echtem WooCommerce und Testprodukt, inklusive REST-Abgrenzung.
- Unveränderte Sicherheitsprofile, lokale Assets, bestehender Update-Workflow.

## [2.6.0] - 2026-12-25 — Connect, Control & Skills

- Einmaliger HTTPS-Setup-Prompt mit 30 Minuten Gültigkeit; separates WordPress-Application-Password ausschließlich für den MGD-MCP-Endpunkt.
- Verbindungsverwaltung mit Pause, Widerruf, maximalem Sicherheitsprofil und individuellen Tool-Sperren bzw. menschlichen Einzelfreigaben.
- Kritische Tools im Profil Administration verlangen eine menschliche Bestätigung der konkreten Argumente; Vollzugriff respektiert weiterhin WordPress-Capabilities und Einzelregeln.
- Lokaler versionierter Skill-Katalog; Erkennung des registrierten nativen Divi-MCP-Endpunkts und separater Verbindungsweg.
- Echter HTTP-Integrationstest mit WordPress 7.1, MCP Adapter 0.7.4 und PHP 8.4; Release-Workflow verlangt CI-Erfolg. Vorhandener MGD-Baukasten, Branding und ZIP-Vertrag unverändert.

## [2.5.8] - 2026-12-24

- Baukasten 1.33.0: Die freiwillige Integritätsmeldung sendet nur noch einen Gesamt-Wert der Programmdateien (keine Dateinamen). Neu: Hinweise zu Lizenz und Diensten (MGD-HINWEISE.md). Dein Plugin läuft wie bisher ohne Konto weiter.

## [2.5.7] - 2026-12-16

- Neu: Einmal am Tag wird geprüft, ob die Dateien des Plugins noch dem Original entsprechen. Weicht etwas ab, bekommst du einen Hinweis im Admin und eine E-Mail. Es wird nichts abgeschaltet. Baukasten 1.32.0.

## [2.5.6] - 2026-12-13

- Neu: Unter MGD Tools gibt es jetzt die Seite "Konfiguration". Du kannst das Upload-Limit als Datei sichern und wieder einspielen. Vorher siehst du, was sich ändert. Der alte Stand wird als Snapshot gesichert (die letzten 10).
- Aus Sicherheitsgründen nicht in der Datei: Sicherheitsprofil, alle Freigaben (Schreiben, Divi, Medien-Import, Wartung) und das Audit-Log. Eine fremde Datei kann also keinen Zugang öffnen. Lizenzschlüssel und Zugangsdaten sind nie drin.
- Neuer Baukasten 1.26.1.

## [2.5.5] - 2026-12-13

- Neuer Baukasten 1.25.0: Wenn der Lizenzserver mal nicht erreichbar ist, bleibt Pro jetzt 7 Tage lang an (vorher 2 Tage). Danach läuft das Plugin mit den Free-Funktionen weiter.
- Klarere Hinweise im Lizenzmenü, zum Beispiel bei zu vielen Domains.

## [2.5.4] - 2026-12-13

- Neues Design für MGD Tools: Das Menü hat jetzt Gruppen, die Lizenz-Seite ist übersichtlicher (Baukasten 1.24.0).
- "Pro buchen" erscheint nur noch, wenn du kein Pro hast. Mit Pro steht dort "Konto verwalten".

## [2.5.3] - 2026-12-12

- Neuer Kasten "MGD Tools" unter Dashboard > Aktualisierungen: nach MGD-Updates suchen und die Seite mit einem Klick im Lizenzsystem eintragen (Baukasten 1.23.0).
- Der Kasten zeigt, ob die Domain bestätigt ist und welche privaten Produkte noch keine Freigabe haben.
- Aufräumarbeiten.

## [2.5.2] - 2026-12-03

- Farben nur noch Schwarz, Weiß, Rot (Hinweistafeln gelb und grün)
- Knöpfe rot statt blau
- Einheitlicher Seitenrahmen mit Hell/Dunkel-Umschalter (Baukasten 1.22.5).

## [2.5.1] - 2026-12-03

- Eigene Primärfarbe aus MGD Tools jetzt auch auf Knöpfen, Schildern und Links, im Dunkel-Modus automatisch gut lesbar.
- Ruhigeres MGD-Design: Kopfzeile dezent Anthrazit zu rötlich, keine farbigen Streifen links, keine Punkt-Ketten, Katalog ohne Karte in Karte (Baukasten 1.21.9).

## [2.5.0] - 2026-12-03

- Einheitliches MGD-Design mit Hell/Dunkel und Umschalter, Konto-Karte ganz oben (Baukasten 1.21.6).

## [2.4.1] - 2026-12-03

- Konto verbinden klappt auch mit Sicherheits-Plugins, die die REST-Schnittstelle sperren (Baukasten 1.20.2).

## [2.4.0] - 2026-12-01

- MGD Tools: Konto-Karte, Website mit dem Konto auf theme.michael-gahn.de verbinden und trennen (Baukasten 1.19.0).

## [2.3.0] - 2026-11-28

- MGD Tools: Lizenz-Status-Karte mit Schlüssel kopieren, Aktualisieren-Knopf, ein gemeinsamer Hinweis (Baukasten 1.18.0).

## [2.2.0] - 2026-11-27

- MGD Tools immer farbig hervorgehoben, neue Einstellung Primärfarbe für alle MGD-Plugins (Baukasten 1.17.0).

## [2.1.4] - 2026-11-26

- MGD Tools: inaktive MGD-Plugins in der Übersicht, alle Karten in Weitere Plugins (Baukasten 1.16.1).
- Aktivieren über MGD Tools führt nicht mehr in den Einrichtungsassistenten, die Meldung „ist jetzt aktiv“ bleibt sichtbar.
- Der Hinweis zum MCP Adapter lässt sich mit dem X dauerhaft ausblenden (je Benutzer).

## [2.1.3] - 2026-11-26

- MGD Tools: Plugins an- und abschalten, Lizenz je Plugin.

## [2.1.1] - 2026-11-25

- Gemeinsame Verwaltung unter MGD Tools, einheitliche Darstellung, Icons.

## Unveröffentlicht – Umbau auf MGD Tools

- Alles liegt jetzt unter dem Menüpunkt **MGD Tools**: Übersicht und Updates, Weitere Plugins und die Einstellungen von MGD WordPress MCP. Das eigene Menü unter „Werkzeuge“ ist weg, alte Links leiten von selbst um.
- Plugin-Kopf nach Norm, Icons 128 und 256 Pixel, Baukasten 1.12.1 neu erzeugt.
- Mindestens PHP 8.1. Alter GitHub-Updater, alte Liste und alter Admin-Baustein sind entfernt. Der Schalter „Plugin-Updates über GitHub prüfen“ entfällt.
- Rechte, Anmeldung und MCP-Zugriffe unverändert.

## 0.6.2 – 2026-11-23

- „Weitere Plugins“ zeigt nach einem Update sofort die aktuelle Liste statt der alten aus dem Zwischenspeicher (Baukasten-Fix).

## 0.6.1 – 2026-11-23

- „Weitere Plugins“ (unter Werkzeuge → Info und Updates) hat jetzt das Design der MGD Plugin-Kollektion: Bilder, Kategorien, Suche, Filter und ein Details-Fenster.
- Kostenlose Plugins kannst du dort mit einem Klick installieren. Sie werden nie automatisch aktiviert.
- Die alte Seite „Weitere Plugins“ ist ganz entfernt. Auf PHP 7.4 und 8.0 gibt es keine Plugin-Liste mehr, Updates laufen dort weiter über GitHub.
- Rechte, Authentifizierung und MCP-Zugriffe unverändert.

## 0.6.0 – 2026-11-21

- Brückenversion mit dem Plugin-Baukasten (Produkt `mgd-mcp-wordpress`): Updates über theme.michael-gahn.de mit Prüfung von Größe und SHA-256, kein Auto-Update.
- Neue Seite „Info und Updates“ (Werkzeuge): Info, Updates, Weitere Plugins, Installation melden. Lizenz-Baustein bleibt aus.
- Abmeldung bei theme.michael-gahn.de beim Löschen (eigene `uninstall.php`). Einstellungen und Audit-Log bleiben ohne `MGD_WPMCP_PURGE_ON_UNINSTALL` erhalten.
- Alte Update-Zwischenspeicher (`mgd_wpmcp_release_*`) werden einmal aufgeräumt.
- Der Baukasten braucht PHP 8.1. Auf PHP 7.4 und 8.0 bleiben alter GitHub-Updater und alte Plugin-Liste aktiv.
- Rechte, Authentifizierung und MCP-Zugriffe unverändert.

## 0.5.15 – 2026-10-27

- Icons und Hintergründe der Karten unter „Weitere Plugins“ kommen jetzt aus theme.michael-gahn.de. Der Server holt sie einmal und speichert sie lokal, der Browser lädt nichts von extern. Ohne Bild bleibt das mitgelieferte Motiv. Versionen werden ohne führendes „v“ angezeigt.

## 0.5.14 – 2026-10-26

- Plugin-Navigation in die vereinbarte Reihenfolge gebracht und um den Link zur gemeinsamen Seite „Plugin-Empfehlungen“ ergänzt.
- Einrichtungsassistent von einer langen Seite zu einem geführten Ablauf mit sechs einzelnen Schritten, Fortschrittsanzeige sowie Weiter- und Zurück-Navigation umgebaut.
- Progressive Enhancement: Ohne JavaScript bleiben alle Informationen und Formulare erreichbar; mit JavaScript wird jeweils nur der aktuelle Schritt angezeigt.
- Formular-Weiterleitungen für Builder und Sicherheitsprofil führen zurück zu Schritt 5.

## 0.5.13 – 2026-10-26

- Geführter Einrichtungs-Assistent für Agent und Betriebssystem ergänzt.
- Separate Auswahl für Codex, Claude Code, Cursor / VS Code und andere MCP-Clients sowie macOS, Windows und Linux.
- Die lokale Konfiguration entsteht ausschließlich im Browser: Application Password und Benutzername werden weder an WordPress gesendet noch gespeichert und nach dem Kopieren entfernt.
- Optionaler Codex-Terminalweg für macOS und Linux fragt das Kennwort verdeckt erst im lokalen Terminal ab; es erscheint weder im kopierten Befehl noch im Plugin.
- Assistent kann nach Abschluss bewusst neu gestartet werden.

## 0.5.12 – 2026-10-25

- Codex erhält eine echte TOML-Konfiguration statt einer unpassenden JSON-Kopie.
- Der lokale WordPress-Remote-Proxy wird auf eine getestete Version festgelegt; `@latest` wird nicht mehr verwendet.
- Einrichtungsassistent trennt Website-Voraussetzungen klar vom echten Client-Handshake.
- Connection Doctor liefert der Admin-Oberfläche eindeutige Prüfzustände.
- Regressionstest für Client-Konfigurationen ergänzt.

## 0.5.10 – 2026-10-22

- GitHub-Prüfungen auf verfügbare GitHub-Runner umgestellt.
- Plugin-Icon lokal eingebunden und im Release-Paket enthalten.
- Darstellung in der Erweiterungsverwaltung ergänzt beziehungsweise verbessert.
- Keine Änderung an Fachlogik, Einstellungen oder Datenbank.

Alle wesentlichen Änderungen an **MGD WordPress MCP** werden hier dokumentiert.

## [0.2.1] - 2026-09-15

### Hinzugefügt

- lokales MGD WordPress MCP Plugin-Icon
- lokale KI-/Vibecoding-Herografik in Schwarz, Weiß und Rot
- modernisierte Übersichtsseite mit Funktionskarten, Systemstatus und Ressourcen
- direkte Links zu Michael-Gahn.de, GitHub und Wiki in der WordPress-Pluginliste
- ausführlichere WordPress-Plugin-Detailansicht
- Privacy-by-Default-Dokumentation

### Geändert

- Admin-Oberfläche deutlich vereinfacht und für Einsteiger verständlicher aufgebaut
- Plugin-Metadaten und Ressourcenlinks verbessert
- Plugin-Version und Stable Tag auf 0.2.1 angehoben
- UI verwendet ausschließlich lokale Assets und den System-/WordPress-Fontstack

### Datenschutz

- keine extern geladenen Fonts
- keine Icon-CDNs
- keine JavaScript- oder CSS-CDNs für die Plugin-Oberfläche
- keine extern eingebetteten UI-Bilder
- GitHub wird automatisch nur für die optional aktivierte Release-/Updateprüfung kontaktiert

## [0.2.0] - 2026-09-15

- Einrichtungs-Assistent
- Builder-Erkennung
- Frontend-Sperren-Erkennung
- Divi 5 Dev Skill Verknüpfung
- GitHub-Update-System
- Security- und Datenschutz-Härtung

## [0.1.0] - 2026-09-14

- erster öffentlicher Plugin-Kern auf Basis der WordPress Abilities API
- Inhalte, Medien, SEO, Divi, WPForms, UpdraftPlus und Wartung
- Audit-Log und GitHub Release Updater
