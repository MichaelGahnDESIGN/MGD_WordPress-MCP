# Connect, Control & Skills (2.6.0)

## Verbindung in drei Schritten

Voraussetzungen: WordPress ab 6.9, PHP ab 8.1, gültiges HTTPS und offizieller
WordPress MCP Adapter ab 0.7.4, verfügbare Application Passwords. Die
Schnelleinrichtung unterstützt vorerst keine Multisite-Netzwerke.

1. MGD Tools → WordPress MCP → KI verbinden öffnen. Einem Agenten einen Namen
   geben; für ein Kundenprojekt möglichst ein separates Konto mit minimalen
   WordPress-Rechten verwenden.
2. Setup-Prompt erstellen und in den gewählten autorisierten MCP-Agenten kopieren.
   Er enthält einen einmaligen vertraulichen Schlüssel, der nach 30 Minuten verfällt.
3. Der Agent tauscht den Schlüssel einmal gegen ein eigenes Application Password,
   führt initialize, notifications/initialized und tools/list aus und speichert
   erst nach erfolgreicher Discovery seine Konfiguration. Je nach Client kann
   ein Neustart erforderlich sein.

Die Anzeige „Tool Discovery empfangen“ bedeutet, dass der Server einen
erfolgreichen tools/list-Aufruf gesehen hat, nicht dass ein bestimmter Client
dauerhaft verbunden ist. Wenn der Client keine sichere Secret-Ablage unterstützt,
die manuelle Einrichtung verwenden. Nie das normale WordPress-Passwort teilen.

## Verbindungen verwalten

Neue Verbindungen beginnen mit Nur lesen. Wähle anschließend im aufgeklappten
Verbindungseintrag das maximale Profil:

| Profil | Zugriff |
|---|---|
| Nur lesen | freigegebene Lesewerkzeuge |
| Inhalte bearbeiten | zusätzlich Inhalte, Medien und Divi nach globalen Schaltern |
| Administration | zusätzlich Wartung; kritische Tools nur nach menschlicher Freigabe |
| Vollzugriff | keine obligatorische Einzelfreigabe für kritische Tools, sofern nicht pro Tool aktiviert; feste Bestätigungsfelder bleiben |

Das globale Profil begrenzt das verbindungsspezifische Profil. Die entsprechenden
Schalter und WordPress-Rechte können den Zugriff weiter einschränken.
„Erben“ kann keine Rechte hinzufügen, „Sperren“ verweigert das Tool,
„Einzeln bestätigen“ verlangt eine Freigabe bei jedem Aufruf. Ein gesperrtes
Tool wird bei unterstütztem Adapter aus Discovery entfernt und bei direktem
Aufruf unabhängig davon verweigert.

Pausieren unterbricht neue Zugriffe; Fortsetzen erlaubt sie wieder. Widerrufen
löscht das Kern-Anwendungskennwort. Ein bereits laufender Request wird nicht
rückwirkend abgebrochen. WordPress kann ein Passwort zusätzlich direkt im
Benutzerprofil widerrufen.

Manuell erstellte Application Passwords bleiben kompatibel, besitzen jedoch
keinen MGD-Verbindungseintrag und sind nicht auf den MGD-Endpunkt beschränkt.
Für die neue Route-Beschränkung neue Zugänge erstellen und alte im WP-Profil
widerrufen. Den Schutz nicht durch Deaktivieren oder Dateilöschung umgehen.
Bei regulärer Deaktivierung und Deinstallation werden MGD-Kennwörter widerrufen,
vor manueller Entfernung zuerst die Kennwörter im Benutzerprofil löschen.

## Approvals

Der Agent ruft ein Tool mit den konkreten Argumenten auf. Wenn eine menschliche
Einzelfreigabe notwendig ist, kommt statt der Ausführung eine Anfrage-ID zurück.
Im Backend unter Verbindung → Freigabeanfragen prüft ein Administrator den
Zielvorgang und die Argumentvorschau und bestätigt oder lehnt ab. Nach Bestätigung
sendet der Agent exakt dieselben Argumente und zusätzlich die ID als
`approval_token`. Der Token ist nur fünf Minuten nutzbar, an das konkrete
Kennwort und die Argumente gebunden und kann nicht zweimal benutzt werden.
Das alte Tool request-approval erklärt den Ablauf; es gibt keine automatisch
selbst erteilten Freigaben mehr. Im Audit-Log stehen Ereignisse ohne Tokens.

## Technische Schnittstelle

- Setup: POST `rest_url('mgd-wordpress-mcp/v1/setup')`; Body genau 64
  hexadezimale Zeichen, content-type text/plain. Keine Secrets in URL-Query.
  Der Link enthält den Schlüssel ausschließlich im Fragment.
- Erfolg: HTTP 201 mit `authorization`, `endpoint`, `connection_id`, `profile`.
  Der Headerwert wird einmal zurückgegeben (Cache-Control: no-store).
- Formatfehler: 400; abgelaufen, unbekannt oder verbraucht: 410.
  Keine automatische Wiederholung; einen neuen Schlüssel anfordern.
- MCP: `rest_url('mgd-wordpress-mcp/v1/mcp')` (WordPress kann abhängig von
  Permalink-Einstellungen auch ?rest_route= verwenden). JSON-RPC initialize,
  notifications/initialized, tools/list; ab initialize ausgehandelte
  Protocol-Version und ggf. Session-ID mitgeben. Nur den vereinbarten Endpoint
  verwenden, keine Weiterleitungen von Zugangsdaten.
- Codex HTTP-Konfiguration: der Prompt liefert den Servernamen, die URL und
  env_http_headers mit lokalem Umgebungsvariablennamen für Authorization.
  Nie Secrets in Git oder Projektdateien speichern.

## Skills und Divi

skills-list zeigt den lokalen Katalog; skills-get liefert den Text eines Skills
mit seiner Version und SHA-256. Die Dateien werden mit dem Plugin ausgeliefert:
WordPress, Divi und Wartung. Die Agenten erhalten Arbeitsregeln, es wird keine
Software auf dem lokalen Computer installiert. Der externe MGD Divi 5 Dev Skill
bleibt eine freiwillige Ergänzung.

Ist /divi/mcp als WordPress-REST-Route registriert, zeigt das Plugin den
nativen Divi MCP an und kann ihn im Prompt als zweiten Server empfehlen.
Der Agent muss dafür den eigenen Divi-Setup-Prompt erfragen. Eine erkannte
Route garantiert keine funktionierende Anmeldung oder Divi-Version. Beide
Verbindungen haben getrennte Zugangsdaten und Rechte.

## Datenschutz und Grenzen

Details: [Datenschutz](../DATENSCHUTZ.md), [Testprotokoll](../docs/CONNECT-TESTS.md).
Bei externer Shield-, WAF- oder PIN-Sperre den legitimen Freigabeweg erfragen.
Die neue Verbindung ist keine Garantie gegen kompromittierte WordPress-Admins,
Dateisystemzugriff oder absichtlich entfernter Schutzlogik. Native Divi- und
produktive Client-/Hosting-Tests sind noch offen.


### Seit 2.6.1: Schnelleinrichtung

Die Startseite **KI verbinden** führt direkt zum Setup-Prompt. Verbindungen, Freigabeanfragen und ungenutzte Schlüssel sind getrennt sichtbar. Tool-Rechte sind nach Aufgaben gruppiert; die globale Sicherheitsobergrenze und WordPress-Rechte gelten unverändert. Manuelle Einrichtung und technische Diagnose bleiben verfügbar. Ein bestätigter Tool-Abruf ist keine Live-Verbindungsanzeige. WooCommerce-Erkennung wird im isolierten Testshop geprüft, nicht die Ausführung von Bestellungen oder Zahlungen.
