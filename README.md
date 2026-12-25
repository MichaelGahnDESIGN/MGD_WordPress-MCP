<!-- MGD-HEADER -->
<p align="center"><a href="https://Michael-Gahn.de"><img src="assets/mgd-logo.png" alt="Michael Gahn DESIGN" width="48"></a></p>

<p align="center"><img src="assets/banner.svg" alt="MGD WordPress MCP" width="100%"></p>

<p align="center">
  <img alt="Lizenz" src="https://img.shields.io/github/license/MichaelGahnDESIGN/MGD_WordPress-MCP?label=Lizenz">
  <a href="https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP/releases/latest"><img alt="Release" src="https://img.shields.io/github/v/release/MichaelGahnDESIGN/MGD_WordPress-MCP?label=Release"></a>
  <img alt="Sprache" src="https://img.shields.io/badge/Sprache-PHP-2f6fed">
  <a href="https://Michael-Gahn.de"><img alt="by Michael Gahn DESIGN" src="https://img.shields.io/badge/by-Michael%20Gahn%20DESIGN-cd1616"></a>
</p>
<!-- /MGD-HEADER -->

# MGD WordPress MCP

**WordPress trifft KI. Sicher, verständlich und kontrollierbar.**

MGD WordPress MCP verbindet WordPress mit MCP-kompatiblen KI-Agenten wie Claude Code, OpenAI Codex und anderen MCP-Clients. Das Plugin stellt klar begrenzte WordPress-Abilities für Inhalte, Medien, SEO, Divi 5, WPForms, UpdraftPlus, Updates und die Website-Umgebung bereit.


## Vorherige Neuerungen in 2.5.6

- Neue Seite **MGD Tools > Konfiguration**: Upload-Limit als Datei sichern und wieder einspielen.
- Aus Sicherheitsgründen nicht in der Datei: Sicherheitsprofil, alle Freigaben und das Audit-Log. Eine fremde Datei kann also keinen Zugang öffnen.

## MGD Tools: Ein- und Ausschalten und Lizenz

Alle MGD-Plugins findest Du an einer Stelle: im Menü **MGD Tools**.

1. Öffne im WordPress-Menü **MGD Tools**.
2. Bei jedem Plugin gibt es einen Schalter **Aktivieren / Deaktivieren**. So schaltest Du es an oder aus, ohne die Plugin-Liste zu öffnen.
3. Daneben steht die **Lizenz**: Free oder Pro, und ob sie gültig ist.

## Aktueller Stand: 2.6.1 · Einfache Verbindung & WooCommerce-Tests

[Installierbare Plugin-ZIP herunterladen](https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP/releases/latest/download/mgd-wordpress-mcp.zip) · [Release](https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP/releases/latest) · [Natives GitHub-Wiki](https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP/wiki)

Die veröffentlichte ZIP 2.6.1 wurde heruntergeladen und ihre SHA-256-Prüfsumme, Struktur und Version wurden verifiziert. [Update-Manifest für den zentralen Feed](docs/update-manifest-v2.6.1.json). Der bestehende WordPress-Updater benötigt zusätzlich das aktualisierte MGD-Update-Manifest. Beim letzten verifizierten Live-Abruf zeigte der Feed noch Version 2.5.8; bis zur Freigabe auf dem Update-Server kann die aktuelle Version manuell als ZIP installiert werden.

Die Startseite bietet einen direkten Einstieg, zeigt die offenen Anfragen und Schlüssel sowie die verwalteten Verbindungen. Tool-Rechte sind nach Aufgaben gruppiert. Die manuelle Einrichtung und technische Diagnose bleiben verfügbar. WooCommerce wird erkannt; spezifische WooCommerce-Bestell- und Zahlungswerkzeuge werden dadurch nicht freigeschaltet.

Der schnellste Weg zu einer kontrollierten MCP-Verbindung:

1. Installiere den [offiziellen WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter/releases) ab 0.7.4 und aktiviere MGD WordPress MCP.
2. Öffne **MGD Tools → WordPress MCP → KI verbinden**. Gib dem Zugang einen Namen und optional den Benutzernamen eines separaten WordPress-Kontos.
3. Klicke **Setup-Prompt erstellen**, kopiere den vertraulichen Text in deinen MCP-kompatiblen Agenten und lass ihn die Verbindung prüfen.
4. Der Agent löst den Schlüssel genau einmal innerhalb von 30 Minuten ein und verifiziert den MCP-Handshake sowie die Tool-Liste. Erst danach speichert er seine Client-Konfiguration.
5. Der neue Zugang ist zunächst **Nur lesen**. Unter KI verbinden kannst du ihn pausieren, widerrufen, das maximale Profil auswählen und einzelne Tools sperren oder unter menschliche Einzelfreigabe stellen.

Die vier Profile Nur lesen, Inhalte bearbeiten, Administration und Vollzugriff wirken zusammen mit den globalen Schaltern und WordPress-Capabilities. Ein Verbindungsprofil kann Rechte nur einschränken, nicht erweitern. Unterhalb von Vollzugriff brauchen kritische Aktionen eine echte menschliche Freigabe im Backend; ein Agent kann sie nicht selbst erteilen. Auch Vollzugriff kann einzelne Tools unter Freigabe stellen.

Der lokale Skill-Katalog enthält WordPress-, Divi- und Wartungsregeln, abrufbar über `skills-list` und `skills-get`. Wird der native Divi MCP erkannt, kann der Prompt zusätzlich um eine getrennte Verbindung mit eigenem Divi-Setup ergänzt werden.

**Verifiziert:** tatsächlicher HTTP-Handshake (MCP 2025-11-25 angeboten, ausgehandelte Version übernommen), Tool Discovery, Entwurfserstellung, Ablauf und Replay des Einmal-Schlüssels, Beschränkung auf den MGD-Endpunkt, Profile und menschliche Einzelfreigaben, Pause/Fortsetzen/Widerruf auf lokalem WordPress 7.1 mit PHP 8.4.28, offiziellem Adapter 0.7.4 und SQLite-Datenbank. HTTPS wurde in der lokalen Testumgebung simuliert. Nicht geprüft: produktive TLS-/WAF-Konfiguration, echte Codex-/Claude-Client-Installation, native Divi-Live-Verbindung und weitere Drittanbieter-Integrationen. Details in [Connect, Control & Skills](wiki/Connect-Control-Skills.md) und [Testprotokoll](docs/CONNECT-TESTS.md).

> **Wichtig:** MGD WordPress MCP ergänzt den offiziellen WordPress MCP Adapter. Der Adapter stellt die technische MCP-Schnittstelle bereit; MGD WordPress MCP ergänzt Sicherheitsprofile, WordPress-Abilities, Audit-Log, Einrichtungsassistent und clientgerechte Anleitung.

## Was das Plugin ermöglichen soll

Ein autorisierter Agent soll je nach Freigabe unter anderem Inhalte lesen und bearbeiten, Medien verwalten, SEO-Metadaten pflegen, Divi-5-Inhalte kontrolliert ändern, WPForms verwenden, UpdraftPlus-Backups anstoßen und einzelne Plugin- oder Theme-Updates durchführen können.

MGD WordPress MCP ist dabei bewusst keine unbeschränkte Remote-Administration. WordPress-Capabilities, zusätzliche Plugin-Freigaben, Bestätigungstoken und Auditierung bilden mehrere Schutzschichten.

## Privacy by Default

Die Admin-Oberfläche benötigt für ihre Darstellung keine externen UI-Ressourcen. Es werden keine Google Fonts, Font-CDNs, Icon-CDNs, JavaScript-CDNs oder extern eingebetteten Bilder geladen. Schrift wird über den lokalen System-/WordPress-Fontstack dargestellt. Plugin-Icon und Headergrafik liegen im Plugin selbst.

Externe Ziele wie GitHub, Wiki oder Michael-Gahn.de werden erst nach einem bewussten Klick geöffnet. Die optionale GitHub-Release-Prüfung für Updates ist eine funktionale Server-zu-Server-Abfrage und kann deaktiviert werden.

Die neue MCP-Verbindungsfunktion enthält keine Telemetrie. Der vorhandene MGD-Baukasten kann Installations- und Integritätsmeldungen an theme.michael-gahn.de senden; siehe [Datenschutz](DATENSCHUTZ.md). Keine externen UI-Schriften oder Icon-CDNs.

## Sicherheitsmodell

Schreibzugriffe sind nach der Installation standardmäßig deaktiviert. Divi-Schreibzugriff, externe Medienimporte und Wartungsaktionen besitzen zusätzliche Freigaben. WordPress-Benutzerrechte bleiben maßgeblich.

Inhalte werden über das Content-Tool nicht endgültig gelöscht, sondern in den Papierkorb verschoben. Riskantere Aktionen benötigen zusätzliche Bestätigung. Agenten-Aktionen können lokal im Audit-Log nachvollzogen werden.

Der direkte Base64-Medienupload bleibt fail-closed deaktiviert, bis tatsächlicher Dateityp, Dateiendung und MIME-Typ ausreichend gehärtet gegeneinander validiert werden können.

## Funktionsstand

| Bereich | Stand |
|---|---|
| Installation / Aktivierung | real getestet |
| Admin-Oberfläche | real auf WordPress 7.1 getestet |
| WordPress Self-Updates | **End-to-End erfolgreich getestet** |
| GitHub Release ZIP | automatischer Build erfolgreich getestet |
| Abilities API | erkannt |
| offizieller MCP Adapter | erkannt |
| HTTPS | erkannt |
| Builder-Erkennung | Divi 5 real erkannt; weitere Builder implementiert |
| WordPress Inhalte | MCP-Entwurf und Papierkorb in lokaler Integration getestet |
| Mediathek / Beitragsbild | implementiert, Base64-Direktupload deaktiviert |
| Rank Math / Yoast | implementiert, Praxistest offen |
| Divi 5 | konservative Integration implementiert, Schreibtest offen |
| WPForms | Bridge implementiert, Praxistest offen |
| UpdraftPlus | Backup-Trigger implementiert, Praxistest offen |
| Plugin-/Theme-Wartung | Einzelupdates mit Freigabe implementiert, MCP-Test offen |
| Frontend-Schutz | heuristische Erkennung implementiert und auf Testseite ausgelöst |
| Audit-Log | implementiert |

## Voraussetzungen

* WordPress 6.9 oder neuer
* PHP 8.1 oder neuer
* HTTPS für Remote-MCP-Verbindungen
* offizieller WordPress MCP Adapter
* für Remote-Zugriff ein geeigneter WordPress-Benutzer und ein separates Application Password

## Installation

1. Öffne den neuesten GitHub Release.
2. Lade ausschließlich `mgd-wordpress-mcp.zip` herunter.
3. Öffne in WordPress **Plugins → Plugin hinzufügen → Plugin hochladen**.
4. Installiere und aktiviere das Plugin.
5. Folge dem Einrichtungs-Assistenten.
6. Prüfe MCP Adapter, Builder und Sicherheitsfreigaben.
7. Erstelle den einmaligen Setup-Prompt im Tab Verbindung (alternativ bleibt die manuelle Einrichtung bestehen).

Nach erfolgreicher Erstinstallation können spätere Releases direkt über die normale WordPress-Updateoberfläche angeboten werden.

Offizieller WordPress MCP Adapter: https://github.com/WordPress/mcp-adapter

## MCP-Endpunkt

Der Endpoint folgt diesem Schema:

```text
https://DEINE-DOMAIN.TLD/wp-json/mgd-wordpress-mcp/v1/mcp
```

Für Remote-Zugriffe sollte ein separater WordPress-Benutzer mit minimal erforderlichen Rechten verwendet werden. Das Application Password gehört ausschließlich in den Secret-/Environment-Speicher des jeweiligen MCP-Clients. Der einmalige Setup-Prompt enthält einen kurzlebigen Schlüssel und darf ausschließlich mit dem gewählten autorisierten Agenten geteilt werden. Keine langfristigen Zugangsdaten in Chats, GitHub, Skills oder Screenshots.

### Codex verbinden

Empfohlen: den einmaligen Connect-Prompt verwenden (HTTP MCP mit lokalem Secret über `env_http_headers`). Der Agent prüft zuerst die Verbindung und muss die Konfiguration seiner installierten Codex-Version berücksichtigen. Der nachfolgende manuelle Proxy-Weg bleibt als Alternative verfügbar.

Im Einrichtungs-Assistenten unter **MGD Tools → WordPress MCP → Einrichtungs-Assistent** befindet sich eine separate Codex-Konfiguration. Sie ist absichtlich TOML, weil Codex seine MCP-Server in `~/.codex/config.toml` verwaltet. Nur auf dem eigenen Rechner werden der WordPress-Benutzername und das zugehörige Application Password eingesetzt.

Danach zeigt `codex mcp list`, ob der lokale Proxy erkannt wurde. Erst dann sollte ein Agent eine reine Leseanfrage ausführen. Das Plugin speichert diese Zugangsdaten nicht und kann einen lokalen Codex-Handshake daher nicht vortäuschen oder heimlich durchführen.

## Einrichtungs-Assistent

Der Assistent startet nach der ersten Aktivierung und kann später über **MGD Tools → WordPress MCP → Einrichtungs-Assistent** bewusst neu gestartet werden. Er führt als echter Ablauf mit Fortschrittsanzeige einzeln durch Website-Check, Auswahl von KI-Agent und Betriebssystem, separatem Application Password, lokaler Client-Konfiguration sowie Sicherheitsprofil. Codex, Claude Code, Cursor / VS Code sowie andere Stdio-kompatible MCP-Clients stehen zur Auswahl; macOS, Windows und Linux erhalten passende Hinweise.

Benutzername und Application Password werden dabei ausschließlich im Browser verarbeitet: Sie werden weder per WordPress-Formular übertragen noch in WordPress, im Plugin oder im Audit-Log gespeichert. Nach dem Kopieren entfernt der Assistent beide Angaben wieder aus seiner Oberfläche. Für Codex auf macOS und Linux kann er zusätzlich einen Terminal-Befehl kopieren, der das Kennwort erst im lokalen Terminal verdeckt abfragt.

Der Assistent erkennt außerdem die WordPress-Umgebung und unterstützt bei der Auswahl des bevorzugten Builders. Divi 5, Elementor, Gutenberg, Bricks und Beaver Builder werden berücksichtigt. Ein anderes System kann manuell angegeben werden.

Bei Divi 5 empfiehlt der Assistent zusätzlich den MGD Divi 5 Dev Skill. Ein WordPress-Plugin installiert diesen Skill nicht ungefragt auf dem lokalen Computer.

Der Assistent zeigt außerdem den MCP-Endpunkt und Hinweise zu Application Passwords, Schreibfreigaben und möglichem Frontend-Schutz.

## Divi 5

Für Divi-Projekte empfiehlt das Plugin zusätzlich den kostenlosen **MGD Divi 5 Dev Skill**:
https://github.com/MichaelGahnDESIGN/MGD_Divi5-Dev_SKILL

Der Skill liefert Agenten Divi-spezifisches Wissen und Arbeitsregeln. MGD WordPress MCP stellt die kontrollierte WordPress-Werkzeugschicht bereit.

Divi-Schreiboperationen sind separat freizugeben. Vor vorgesehenen Raw-Layout-Änderungen werden WordPress-Revisionen berücksichtigt. Die reale Layout-Integritätsprüfung im Visual Builder gehört zur nächsten Testphase.

## Frontend-Sperren

MGD WordPress MCP erkennt typische aktive Shield-, Passwort-, Restricted-Access-, Maintenance- und Coming-Soon-Plugins heuristisch.

Wird eine visuelle Prüfung tatsächlich blockiert, soll ein Agent den autorisierten Benutzer nach dem legitimen Entsperrweg oder einer temporären Freigabe fragen. Das Plugin implementiert keine Funktion zum Umgehen solcher Schutzmechanismen. PINs und Passwörter werden nicht als Plugin-Konfiguration oder Audit-Daten gespeichert.

## WordPress Self-Updates

> **Updates:** Sie kommen von theme.michael-gahn.de (Plugin-Baukasten). Vor dem Einspielen werden Größe und Prüfsumme (SHA-256) der Datei geprüft. Es gibt keine automatischen Updates. Alles dazu steht im Menüpunkt **MGD Tools** (Übersicht und Updates). Der folgende Abschnitt beschreibt den alten GitHub-Updater bis Version 0.5.x.

MGD WordPress MCP prüft optional den neuesten stabilen GitHub Release dieses Repositorys. Als Updatepaket wird ausschließlich ein Release-Asset akzeptiert, das den erwarteten Repository-Pfad, GitHub als Downloadhost und den exakten Namen

```text
mgd-wordpress-mcp.zip
```

besitzt.

### Erfolgreich verifizierter Test

Am 15. September 2026 wurde die vollständige Updatekette real getestet:

```text
MGD WordPress MCP 0.2.7 installiert
        ↓
GitHub Release v0.2.8 veröffentlicht
        ↓
GitHub Actions erzeugt mgd-wordpress-mcp.zip
        ↓
WordPress → Dashboard → Aktualisierungen → Erneut überprüfen
        ↓
WordPress erkennt MGD WordPress MCP 0.2.8 automatisch
```

WordPress zeigte dabei die installierte Version 2.3.0, die verfügbare Version 2.3.0, das lokale Plugin-Icon, den Link zu den Versionsdetails sowie die Kompatibilitätsinformation für WordPress 7.1 korrekt an.

### Warum frühere Versuche scheiterten

Die frühen 0.2.x-Versionen enthielten zwei Probleme. Zunächst wurde zu stark auf den Zustand des WordPress-Update-Transients vertraut. Später konnte ein mehrere Stunden gültiger GitHub-Release-Cache einen gerade neu veröffentlichten Release verdecken.

Seit 0.2.7 wird ein Cache erneut geprüft, sobald dessen Release-Version nicht neuer als die lokal installierte Version ist. Der klassische WordPress-Update-Transient wird als kompatibler Pfad verwendet; die Update-URI-Integration bleibt ergänzend vorhanden.

## Release-Prozess

Ein Release-Tag folgt dem Schema `vX.Y.Z`. Plugin-Version und `Stable tag` müssen dazu passen.

Der GitHub-Workflow prüft die Release-Metadaten und PHP-Syntax und erzeugt anschließend das installierbare Asset `mgd-wordpress-mcp.zip` mit stabilem Plugin-Ordner. Source-Code-ZIPs von GitHub sind nicht das definierte Updatepaket.

## Qualitätssicherung

CI prüft PHP 8.1, 8.3 und 8.4. Das Plugin wurde zusätzlich real mit WordPress 7.1 und PHP 8.5.x betrieben. Auf dieser Testinstallation wurden Abilities API, offizieller MCP Adapter, HTTPS und Divi 5 erkannt.

Der Self-Updater ist real verifiziert. MCP Read-/Write, Setup und Approvals sind lokal automatisiert getestet; Live-Client- und Drittanbieterprüfungen werden in `agent-readme.md` geführt.

## Dokumentation

Die ausführliche Dokumentation liegt im Ordner [`wiki/`](wiki/).

* [Wiki Home](wiki/Home.md)
* [Connect, Control & Skills](wiki/Connect-Control-Skills.md)
* [Testprotokoll 2.6.0](docs/CONNECT-TESTS.md)
* [Testprotokoll 2.6.1 mit WooCommerce](docs/UX-WOOCOMMERCE-TESTS.md)
* [Installation und Voraussetzungen](wiki/Installation-und-Voraussetzungen.md)
* [Einrichtungs-Assistent](wiki/Einrichtungs-Assistent.md)
* [MCP und Architektur](wiki/MCP-und-Architektur.md)
* [Sicherheit und Berechtigungen](wiki/Sicherheit-und-Berechtigungen.md)
* [Divi 5 Integration](wiki/Divi-5-Integration.md)
* [Builder und Agent Skills](wiki/Builder-und-Agent-Skills.md)
* [Frontend-Sperren und Zugang](wiki/Frontend-Sperren-und-Zugang.md)
* [WPForms Integration](wiki/WPForms-Integration.md)
* [UpdraftPlus und Backups](wiki/UpdraftPlus-und-Backups.md)
* [SEO mit Rank Math und Yoast](wiki/SEO-Rank-Math-und-Yoast.md)
* [Updates und Wartung](wiki/Updates-und-Wartung.md)
* [Datenschutz und Rechtliches](wiki/Datenschutz-und-Rechtliches.md)
* [Fehlerbehebung](wiki/Fehlerbehebung.md)
* [Roadmap](wiki/Roadmap.md)
* [Agenten-/Entwicklercheckliste](agent-readme.md)

## Passende MGD-Projekte

* MGD Divi 5 Dev Skill: https://github.com/MichaelGahnDESIGN/MGD_Divi5-Dev_SKILL
* MGD AI Kennzeichnung WordPress: https://github.com/MichaelGahnDESIGN/MGD-AI-Kennzeichnung-WordPress
* MGD Blogpost Skill: https://github.com/MichaelGahnDESIGN/MGD_Blogpost-Skill

## Sicherheit

Sicherheitslücken bitte nicht als öffentliches Issue mit Exploitdetails veröffentlichen. Siehe [`SECURITY.md`](SECURITY.md) und [`SECURITY-AUDIT.md`](SECURITY-AUDIT.md).

## Plugin-Icon – Version 2.3.0

Eigenes lokales Icon in der WordPress-Pluginliste. Die Grafik ist im Release-Paket enthalten; keine externen Bilddienste und keine neuen gespeicherten Daten. Vorhandene Funktionen und Einstellungen bleiben unverändert.

## 0.6.2 – Liste sofort aktuell

- „Weitere Plugins“ zeigt nach einem Update sofort die aktuelle Liste statt der alten aus dem Zwischenspeicher.

## 0.6.1 – Neue Ansicht „Weitere Plugins“

- „Weitere Plugins“ (unter MGD Tools) hat jetzt das Design der MGD Plugin-Kollektion: Bilder, Kategorien, Suche, Filter und ein Details-Fenster.
- Kostenlose Plugins kannst du dort mit einem Klick installieren. Sie werden nie automatisch aktiviert.
- Die alte Seite „Weitere Plugins“ ist ganz entfernt.

## 0.5.15 – Icons und Hintergründe aus dem Feed

- Icons und Hintergründe der Karten unter „Weitere Plugins“ kommen jetzt aus theme.michael-gahn.de. Der Server holt sie einmal und speichert sie lokal, der Browser lädt nichts von extern. Ohne Bild bleibt das mitgelieferte Motiv. Versionen werden ohne führendes „v“ angezeigt.

## 0.5.14 – Schrittweise Einrichtung

- Navigation in eine feste, verständliche Reihenfolge gebracht;
- Einrichtungsassistent zeigt immer nur einen Schritt mit Weiter-/Zurück-Navigation;
- Fortschritt bleibt nach dem Speichern von Builder oder Sicherheitsprofil bei Schritt 5.

## 0.5.13 – Geführte lokale Verbindung

- Auswahl von KI-Agent und Betriebssystem vor der Verbindungsanleitung;
- lokaler Konfigurationsgenerator ohne Speicherung oder Übertragung von Zugangsdaten;
- sicherer Codex-Terminalweg für macOS und Linux ohne Klartextkennwort im Befehl;
- Assistent kann bewusst erneut gestartet werden.

## 0.5.12 – Einfachere Codex-Verbindung

- eigene TOML-Konfiguration für Codex statt einer JSON-Kopie;
- fest geprüfte Version des lokalen WordPress-MCP-Proxys;
- klar getrennte Website- und Client-Prüfung im Einrichtungs-Assistenten;
- neue Regressionstests für die Client-Konfiguration;
- gemeinsame MGD-Plugin-Kollektion mit lokalen Icons und Hintergrundbildern.

## 0.5.11 – Plugin-Verwaltung

Separate Update-Prüfung, Plugin-Links und ergänzte lokale Details. [Anleitung](docs/WORDPRESS-VERWALTUNG.md).

<!-- MGD-RELATED:START -->
## Skill-Empfehlungen

## Verwandte MGD Projekte

<details><summary>Alle MGD-Skills und Werkzeuge anzeigen</summary>

| Projekt | Befehl | Wofür |
|---|---|---|
| [MGD_Todo_SKILL](https://github.com/MichaelGahnDESIGN/MGD_Todo_SKILL) | `/todo` | Aufgabenliste in einer HTML-Datei, dazu /board, /wissen, /fragenkatalog, /prozesse |
| [MGD_DEV_SKILL](https://github.com/MichaelGahnDESIGN/MGD_DEV_SKILL) | `/dev` | Release, Sync, Backup, Cleanup, Tests und Wissensdokumentation |
| [MGD_Autopilot_SKILL](https://github.com/MichaelGahnDESIGN/MGD_Autopilot_SKILL) | `/autopilot` | Projektziele sicher unbeaufsichtigt abarbeiten |
| [MGD_Backup_SKILL](https://github.com/MichaelGahnDESIGN/MGD_Backup_SKILL) | `/backup` | Backups lokal, NAS und Cloud mit Prüfsummen |
| [MGD_AI-Thread](https://github.com/MichaelGahnDESIGN/MGD_AI-Thread) | `/thread` | Ehrliche Übergabe, bevor das Kontextfenster voll ist |
| [MGD_ProjectClean_SKILL](https://github.com/MichaelGahnDESIGN/MGD_ProjectClean_SKILL) | `/projectclean` | Abschluss und Aufräumen: Version, Tests, Commit, Doku, Backup |
| [MGD_Living-Documentation](https://github.com/MichaelGahnDESIGN/MGD_Living-Documentation) | `/doku` | Lebendige Dokumentation: keine Entscheidung geht verloren |
| [MGD_BugReport_SKILL](https://github.com/MichaelGahnDESIGN/MGD_BugReport_SKILL) | `/bugreport` | Handbuch für Bug-Reports, Feedback und QA in Apps |
| [MGD_AI-PlayTest_SKILL](https://github.com/MichaelGahnDESIGN/MGD_AI-PlayTest_SKILL) | `/playtest` | Test aus Nutzerperspektive für KI-gebaute Funktionen |
| [MGD_AI-Testaccount_SKILL](https://github.com/MichaelGahnDESIGN/MGD_AI-Testaccount_SKILL) | `/testaccount` | Testkonten per Plus-Adresse mit klaren Sicherheitsregeln |
| [MGD_Software-Updater_SKILL](https://github.com/MichaelGahnDESIGN/MGD_Software-Updater_SKILL) | `/software-updater` | Update-Systeme planen und umsetzen |
| [MGD_Divi5-Dev_SKILL](https://github.com/MichaelGahnDESIGN/MGD_Divi5-Dev_SKILL) | `/divi` | WordPress und Divi 5: Animationen, Plugins, Child-Themes |
| [MGD_JTL-OPC_SKILL](https://github.com/MichaelGahnDESIGN/MGD_JTL-OPC_SKILL) | `/jtl-opc` | JTL-Shop-5-Seiten im OnPage Composer automatisch befüllen |
| [MGD-SEO](https://github.com/MichaelGahnDESIGN/MGD-SEO) | `/seo` | SEO-Skill mit lokalem Prüfkern |
| [MGD-Motion-Graphics-Video-Skill](https://github.com/MichaelGahnDESIGN/MGD-Motion-Graphics-Video-Skill) | `/mgd-video` | Reels, YouTube, Werbefilme und Animationen |
| [MGD-Foundry-VTT_Skill](https://github.com/MichaelGahnDESIGN/MGD-Foundry-VTT_Skill) | `/vttl-notizbuch` | Foundry VTT und D&D-Notizbücher |
| [MGD_AI-Basic-Projektordner_TOOL](https://github.com/MichaelGahnDESIGN/MGD_AI-Basic-Projektordner_TOOL) | `Vorlage` | Projektordner für ChatGPT Codex, Cowork und Claude Code |
| [MGD_Docker_Projektbuilder](https://github.com/MichaelGahnDESIGN/MGD_Docker_Projektbuilder) | `Generator` | Docker-Plattform-Gerüste aus sechs Fragen |
| [MGD_Claude-Codex_MCP](https://github.com/MichaelGahnDESIGN/MGD_Claude-Codex_MCP) | `MCP` | Lokales MCP für Aufgaben, Chat und Übergaben zwischen KI-Agenten |

</details>

Mit `/skill-update` (im Todo-Skill) holst du alle lokal installierten MGD-Skills auf den neuesten Stand.
<!-- MGD-RELATED:END -->

Alle MGD-Plugins für WordPress, Shopware, JTL und Shopify findest du im Katalog: [theme.michael-gahn.de/plugins](https://theme.michael-gahn.de/plugins).

<!-- MGD-USAGE-SUPPORT:START -->
> [!CAUTION]
> **Nutzung auf eigene Gefahr**
>
> Die Nutzung dieses Projekts erfolgt auf eigene Verantwortung. Prüfe Funktionen, Anleitungen und Ergebnisse für deinen konkreten Einsatzzweck und sichere betroffene Daten vor Änderungen. Tests und Beispiele können nicht alle Systemumgebungen und Anwendungsfälle abdecken.

> [!TIP]
> **Support durch Michael Gahn DESIGN**
>
> Unterstützung bei Einrichtung, individuellen Anpassungen und Fehleranalyse erhältst du bei [Michael Gahn DESIGN](https://michael-gahn.de/kontakt/) oder per E-Mail an [Anfrage@Michael-Gahn.de](mailto:Anfrage@Michael-Gahn.de). Der Support kann kostenpflichtig sein; Umfang und Kosten werden vorab abgestimmt.
<!-- MGD-USAGE-SUPPORT:END -->

<!-- MGD-LEGAL -->
---

## Lizenz

Dieses Plugin steht unter der [GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html). Den vollständigen Text enthält die Datei [LICENSE](LICENSE).

## Impressum

**Angaben gemäß § 5 DDG (Digitale-Dienste-Gesetz)**

Michael Gahn DESIGN  
Michael Gahn  
Dr.-Theodor-Brugsch Str. 12  
08529 Plauen  
Sachsen  
Deutschland

Tel.: +49 (0) 151 59156639  
E-Mail: Anfrage@Michael-Gahn.de

Umsatzsteuer-Identifikationsnummer gemäß § 27 a Umsatzsteuergesetz:  
Ust-ID: DE288143343

Wir sind zur Teilnahme an einem Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle weder verpflichtet noch bereit.

**Redaktionell verantwortlich:**

Michael Gahn DESIGN  
Michael Gahn  
Dr.-Theodor-Brugsch Str. 12  
08529 Plauen  
Sachsen  
Deutschland

Tel.: +49 (0) 151 59156639  
E-Mail: Anfrage@Michael-Gahn.de
<!-- /MGD-LEGAL -->


## Lizenzvertrag und Dienste

Lizenz: GPL-2.0-or-later, siehe `LICENSE`. Hinweise zu Marke, Namensnennung und dem offiziellen Update-Service: `MGD-HINWEISE.md`. Updates und Support gibt es optional über ein Konto auf https://theme.michael-gahn.de (Bedingungen: /nutzungsbedingungen). Ohne Konto läuft das Produkt weiter.

_Keine Rechtsberatung._
