# Datenschutz: MGD WordPress MCP

**Entwurf, bitte anwaltlich prüfen lassen.**

Stand: Code vom 13.12.2026 (eingebauter MGD-Baukasten 1.37.0).
Hier steht nur, was im Programmcode zu sehen ist. Was die Server der Gegenseite mit den Daten machen, ist nicht geprüft.

MCP ist eine Schnittstelle, über die ein KI-Programm (der "Agent") auf deiner Website arbeiten kann.

Es gibt schon eine Wiki-Seite: [Datenschutz und Rechtliches](wiki/Datenschutz-und-Rechtliches.md). Zwei Aussagen dort passen nicht mehr zum Code:
- Dort steht "keine Telemetrie". Der Code meldet die Installation an `theme.michael-gahn.de`, voreingestellt eingeschaltet (Abschnitt 4).
- Dort steht, Updates kämen über die GitHub Releases API. Der Code fragt `theme.michael-gahn.de`, die Datei selbst kommt von GitHub.

## 1. Kurz gesagt

- Das Plugin schickt von sich aus keine Website-Inhalte an einen KI-Anbieter. Was ein Agent abruft, landet aber bei dem Anbieter, den du verwendest.
- Was Agenten tun, steht in einem Protokoll (Audit-Log) in deiner Datenbank.
- Verwaltung: Der eingebaute Baukasten verbindet sich mit `theme.michael-gahn.de`.

## 2. Zugriffe durch KI-Programme und eigene Verbindungen

- Der Agent meldet sich mit einem WordPress-Konto an. Er kann nur, was Konto und Plugin-Freigaben erlauben. Welche Daten dabei an den KI-Anbieter gehen, hängt vom Auftrag ab.
- Lässt der Agent ein Medium von einer Adresse holen, lädt dein Server die Datei von dieser Adresse.
- Der Diagnose-Test ("Doctor") ruft die Schnittstelle deiner eigenen Website auf.
- Lässt der Agent Plugin-Updates prüfen oder einspielen, nutzt WordPress seine üblichen Update-Quellen.
- Das Plugin zeigt Links zu GitHub (Anleitung, WordPress MCP Adapter). Sie werden nur auf Klick geöffnet.
- Der WordPress MCP Adapter ist ein eigenes Programm und hier nicht geprüft.

## 2a. Connect, Control & Skills (2.6.0)

- Setup-Schlüssel sind 30 Minuten gültig. Nur ihr SHA-256-Hash, Benutzer-ID, Name und Ablauf werden lokal gespeichert. Das einmalige Geheimnis erscheint im Copy-Prompt; der gewählte Agent bzw. dessen Anbieter verarbeitet es.
- WordPress erzeugt und hasht ein eigenes Application Password. Die Klartextantwort wird einmalig per HTTPS gesendet und vom Plugin nicht gespeichert. WordPress Core protokolliert bei Verwendung ggf. letzten Nutzungszeitpunkt und IP-Adresse.
- Lokale Verbindung enthält Kennwort-UUID, Benutzer-ID, Bezeichnung, Zeitpunkt, Profil, Freigaben und letzten bestätigten Tool-Abruf. Pause und Widerruf sind möglich.
- Freigabeanfragen speichern bis zu fünf Minuten eine Vorschau der Argumente (Schlüssel mit typischen Geheimnisnamen werden maskiert) sowie einen Hash der exakten Argumente, Kennwortbezug und Nutzer. Freitext kann dennoch personenbezogene Daten enthalten. Keine Geheimnisse in Tool-Argumenten verwenden. Die Freigaben werden bei Zugriff und zusätzlich stündlich per WP-Cron bereinigt; bei deaktiviertem WP-Cron kann die physische Löschung später erfolgen. Abgelaufene Datensätze sind nicht mehr nutzbar.
- Die neue Einrichtung führt keine externen HTTP-Aufrufe aus; der MCP-Client selbst verbindet sich mit der Website. Beim nativen Divi MCP besteht eine separate Verbindung.
- Normale Plugin-Deaktivierung und Deinstallation widerrufen verwaltete Application Passwords und löschen Setup-/Approval-Daten. Vor manuellem Entfernen der Dateien alle Zugänge im WordPress-Profil widerrufen.

## 3. Was gespeichert wird

| Ort | Inhalt | Dauer | Beim Löschen des Plugins |
|---|---|---|---|
| Option `mgd_wordpress_mcp_settings` | Freigaben und Einstellungen | unbegrenzt | bleibt stehen (*) |
| Option `mgd_wordpress_mcp_wizard` | Angaben aus der Einrichtung (z. B. Website-System) | unbegrenzt | bleibt stehen (*) |
| Tabelle `..._mgd_wordpress_mcp_audit` | Zeitpunkt, Benutzer-ID, Aktion, Risikoklasse, Objektart und -ID, Erfolg, Kurzbeschreibung | höchstens 2000 Einträge, dann werden die ältesten gelöscht (zurück auf 1500) | bleibt stehen (*) |
| Benutzer-Feld `mgd_wpmcp_hide_adapter_notice` | Hinweis ausgeblendet | unbegrenzt | bleibt stehen (*) |
| Zwischenspeicher | Zähler gegen zu viele Anfragen, Freigabe-Codes (5 Minuten) | kurzlebig | laufen von selbst ab |

(*) Wird gelöscht, wenn vor der Deinstallation in `wp-config.php` steht: `define( 'MGD_WPMCP_PURGE_ON_UNINSTALL', true );`

Das Protokoll lässt sich in den Einstellungen abschalten.

## 4. Eingebauter MGD-Baukasten (gilt für die Verwaltung)

### 4.1 Verbindungen

Bei jeder Verbindung sieht die Gegenseite technisch die IP-Adresse deines Webservers.

| Wann | Ziel | Was wird gesendet |
|---|---|---|
| Automatische Updates, nur wenn du sie einschaltest. Beim Einschalten, dann höchstens einmal am Tag im Verwaltungsbereich, außerdem bei der Update-Suche | `https://theme.michael-gahn.de/api/v1/updates/mgd-mcp-wordpress.json` | zufällige Installations-ID, Plattform (`wordpress`), Domain der Website, Plugin-Version, nach der ersten Meldung ein Installations-Schlüssel, Kennung `MGDInstallClient` |
| Klick auf „Jetzt prüfen“ (geht auch mit ausgeschaltetem Schalter) oder Ausfall des Dienstes | `https://theme.michael-gahn.de/plugin-updates/mgd-mcp-wordpress.json` | keine Angaben zur Website, nur die Kennung des Programms |
| Automatische Updates ausschalten oder Plugin löschen | `https://theme.michael-gahn.de/api/v1/installs` | Löschauftrag mit Produktname, Installations-ID und Schlüssel |
| Update installieren | `https://theme.michael-gahn.de/download/paket/…`, ersatzweise `github.com` (Release-Datei, ggf. Weiterleitung zum GitHub-Dateiserver) | theme.michael-gahn.de: nur eine neutrale Kennung. GitHub: Standard-Kennung von WordPress (enthält üblicherweise WordPress-Version und Adresse der Website) |
| Liste "Weitere Plugins" (MGD Tools, Zwischenspeicher 15 Minuten) | `https://theme.michael-gahn.de/api/v1/recommendations/wordpress.json` | keine Angaben zur Website, nur Kennung `MGDKit` mit Plattform |
| Bilder zur Liste | `https://theme.michael-gahn.de/uploads/catalog/` | Dein Server holt die Bilder und speichert Kopien. Der Browser lädt nur diese Kopien. Standard-Kennung von WordPress |
| Klick auf "Installieren" in der Liste | `https://theme.michael-gahn.de/api/v1/updates/<produkt>.json`, danach `github.com` | Standard-Kennung von WordPress |
| Konto-Status. Nur wenn schon ein Installations-Schlüssel da ist, beim Öffnen von MGD Tools bzw. der Update-Seite | `https://theme.michael-gahn.de/api/connect/status` | Produktname, Installations-ID, Schlüssel |
| Konto verbinden oder trennen (nur auf Klick) | `https://theme.michael-gahn.de/api/connect/...`, danach öffnet sich `theme.michael-gahn.de/app/verbinden` im Browser | Produktname, Installations-ID, Schlüssel, Einmal-Code. Zum Nachweis der Domain ruft die Gegenseite kurz deine Website auf |

Automatische Updates schaltest du unter MGD Tools ein und aus. Ab Werk sind sie aus, auch wenn früher „Automatische Updates“ an war.
Laut Kommentar im Code werden Einträge auf dem Server nach 12 Monaten ohne Meldung gelöscht (nicht geprüft).

### 4.2 Speicherung in deiner WordPress-Datenbank

| Ort | Inhalt | Beim Löschen des Plugins |
|---|---|---|
| `mgd_install_mgd_mcp_wordpress` | Schalter, Installations-ID, Schlüssel, Zeit der letzten Meldung | wird gelöscht |
| `mgd_kit_upd_ok_...`, `mgd_kit_upd_fail_...`, `mgd_kit_ver_...`, `mgd_kit_cleanup_...`, `mgd_kit_rec_...` | Zeitpunkte, Versionsstand, Zwischenspeicher der Plugin-Liste | wird gelöscht |
| kurzlebige Zwischenspeicher (Transients) | Update-Daten, Hinweise, Konto-Status (10 Minuten), Prüfwort (5 Minuten) | laufen von selbst ab |
| `mgd_kit_config_snaps_mgd_mcp_wordpress` | Sicherungsstände der Einstellungen | bleibt stehen |
| `mgd_tools_accent`, `mgd_tools_colors`, `mgd_tools_license`, `mgd_tools_moved_seen` | gemeinsame Einstellungen aller MGD-Plugins | bleibt stehen |
| Benutzer-Felder `mgd_tools_colors_recent`, `mgd_tools_notice_hidden` | zuletzt benutzte Farben, Zeitpunkt "Hinweis ausgeblendet" | bleibt stehen |
| Ordner `uploads/mgd-kit-catalog` | Kopien der Katalog-Bilder | bleibt stehen (alte Bilder werden nach 14 Tagen aufgeräumt) |

## 5. Cookies und Browser-Speicher

- Website-Besucher: keine durch dieses Plugin.
- Nur im Verwaltungsbereich: `localStorage` mit dem Eintrag `mgd-mode` (helle oder dunkle Ansicht), als Ersatz auch `mgd-color` (Farbwahl).

## 6. Nicht geprüft

- Speicherdauer und Verwendung der Daten auf `theme.michael-gahn.de` und bei GitHub.
- Ob ein Vertrag zur Auftragsverarbeitung nötig ist.
- WordPress MCP Adapter und die verwendeten KI-Dienste.

## 7. Textbaustein für deine Datenschutzerklärung

Nur nötig, wenn ein KI-Programm auf Daten von Personen zugreifen darf (zum Beispiel Namen in Beiträgen).

> **Verwaltung der Website mit KI-Unterstützung**
> Verantwortlich: [Name und Anschrift]
> Zur Pflege unserer Website setzen wir teilweise KI-Werkzeuge ein, die über eine abgesicherte Schnittstelle auf Inhalte zugreifen. Dabei können in den Inhalten enthaltene personenbezogene Daten an den Anbieter des KI-Dienstes übermittelt werden: [Anbieter, Sitz, Garantien bei Übermittlung außerhalb der EU]. Zugriffe werden in einem Protokoll mit Zeitpunkt, Benutzerkennung und Aktion festgehalten.
> Rechtsgrundlage: [bitte prüfen lassen, zum Beispiel Art. 6 Abs. 1 Buchst. f DSGVO].
