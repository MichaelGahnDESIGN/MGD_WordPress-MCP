# Testprotokoll · 2.6.0 Connect, Control & Skills

Datum 25.12.2026. Grundlage: Repository main (bd075314d3120003a0f4edad65d749c6de9a49d2),
Version 2.5.8; historisches v0.6.0 bereits vergeben. Versionsziel 2.6.0.

## Lokal nachgewiesen

| Test | Ergebnis |
|---|---|
| PHP-Syntax (8.4.28, gesamter Plugin-Kern einschließlich Kit) | bestanden |
| Bestehende Tests (Client-Konfiguration, Wizard, Katalog, Konfiguration, Farben) | bestanden |
| WordPress 7.1, SQLite Integration 3.2.1, Adapter 0.7.4 | aktiviert |
| Setup falsch formatiert, abgelaufen und Replay | abgewiesen |
| Zwei Einlöseversuche, genau einer erfolgreich | bestanden (lokaler PHP-Server; kein echter paralleler Datenbank-Schreibkonflikt nachgewiesen) |
| Verwaltetes Application Password gegen /wp/v2/users/me | abgewiesen |
| initialize, notifications/initialized, tools/list inkl. Version/Session | bestanden |
| Tool Discovery sichtbar, gesperrte Tools verborgen | bestanden mit Adapter 0.7.4 |
| Skills lesen, Pfad-Traversal-ID verweigern | bestanden |
| Globale und lokale Profile (alle vier), Tool-Deny | bestanden |
| Freigabe ohne Admin-Bestätigung, falsche Argumente, anderer Zugang, Replay | verweigert |
| Freigegebenen Entwurf erstellen und Papierkorb | bestanden |
| Administration benötigt menschliche Bestätigung; Vollzugriff unter globaler Obergrenze | bestanden |
| Verbindung pausieren, fortsetzen und widerrufen | bestanden |
| Subscriber trotz freigegebenem Vollzugriff ohne Schreib-Capability | verweigert |
| Kit Update-Angebot 2.5.8 → 2.6.0 mit Testmanifest, ungültige SHA | Testmanifest geprüft; kein Live-Download |
| Divi-Routen-Erkennung | simulierte REST-Routen, kein echtes Divi-Plugin |

Der Test verwendet einen lokalen HTTP-Server, der das HTTPS-Flag des
Anwendungsservers simuliert. Er prüft die tatsächliche WordPress-/MCP-Runtime
mit REST-Requests, nicht einen Fake-MCP-Adapter. Es ist **kein** Nachweis für TLS,
öffentliche Erreichbarkeit, Hosting-WAF oder echte Codex-/Claude-Konfiguration.
Der Adapter und SQLite-Plugin sind nur Testabhängigkeiten und werden nicht
ausgeliefert. Der Client verwendet im Test ausschließlich erzeugte Testkennwörter.

## Wiederholen

In einer isolierten Umgebung mit PHP 8.4, SQLite-Erweiterungen, Python 3, curl
und unzip:
```bash
export MGD_TEST_WP="$(mktemp -d)"
bash tests/integration/install.sh
php -S 127.0.0.1:8765 tests/integration/router.php &
python3 tests/integration/http-test.py
```

Der Workflow führt Syntax-, Regressionstests und Integrationstest vor der
Release-Erstellung aus. Kein Release aufgrund eines bloßen Tags behaupten:
Workflow-Status und existierende Release-Assets kontrollieren.

## GitHub CI

- [PR-CI 51777944726](https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP/actions/runs/51777944726): PHP 8.1, 8.3, 8.4 und Integration bestanden.
- [Main-CI 51778064666](https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP/actions/runs/51778064666): bestanden.

## Release und Native Wiki (verifiziert)

- [GitHub Release v2.6.0](https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP/releases/tag/v2.6.0) veröffentlicht, weder Draft noch Pre-Release.
- [Release-Workflow 51778099496](https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP/actions/runs/51778099496): abgeschlossen, success.
- Tag verweist auf 47fb6778df2985b65118ccc574d689db6c9864c3.
- Asset `mgd-wordpress-mcp.zip`: 526049 Bytes, ZIP-Integrität und SHA-256 bestätigt, Plugin-Header und Stable tag 2.6.0, lokale Skills vorhanden.
- SHA-256: `0ec8a8e974fa3f1056b9715f4897ed287f3ace6dc8dc540e42676723be46c725`.
- [Wiki-Synchronisierung 51778236980](https://github.com/MichaelGahnDESIGN/MGD_WordPress-MCP/actions/runs/51778236980): success; natives Wiki per Git verifiziert, 18 Seiten.
- Aktualisierung des produktiven Update-Feeds ist **getrennt**: erneute Prüfung am 25.12.2026 ergab HTTP 200 und Version 2.5.8. Die passende [öffentliche Manifest-Datei](update-manifest-v2.6.0.json) aus dem verifizierten Download liegt bereit. Live-Bereitstellung muss im separaten MichaThemeV5-Pro-Projekt gemäß dessen Freigaberegel erfolgen. Bis dahin manuelle Installation über Release-ZIP möglich.

## Noch offen vor Produktivfreigabe

- Live-Clients Codex und Claude Code, echte TLS-/Proxy-/WAF-Konfiguration.
- Native Divi MCP Verbindung und neue Divi-Integration, WPForms, SEO, UpdraftPlus,
  tatsächliche Plugin-/Theme-Wartung. Keine Änderungen an produktiven Websites.
- MySQL/MariaDB und echtes paralleles Redemption-Racing, Multisite (Setup deaktiviert),
  verschiedene WordPress-Rollen, Security-Plugins und Auth-Filter anderer Plugins.
- Browser-UI, Accessibility, externe Netzwerkanfragen bestehender MGD-Baukasten.
- WordPress Update-Discovery von 2.5.8 auf 2.6.0 über den bestehenden
  Update-Metadatenfeed auf theme.michael-gahn.de. ZIP und SHA-256 werden weiterhin
  auf GitHub bereitgestellt; der Feed muss auf das neue Asset zeigen. Der erste Abruf in dieser Umgebung ergab HTTP 503; die erneute erfolgreiche Abfrage zeigte 2.5.8.
