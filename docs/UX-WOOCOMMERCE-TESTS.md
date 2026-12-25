# Testprotokoll 2.6.1 (25.12.2026)

Getestet wurde eine neue isolierte WordPress-Installation (WordPress 7.1, PHP 8.4.28, offizieller MCP Adapter 0.7.4, SQLite 3.2.1, WooCommerce 11.2.2). Kein Zugriff auf einen bestehenden externen Kunden- oder Testshop. Testdaten: ein veröffentlichtes WooCommerce-Testprodukt mit Preis 19,90 sowie temporäre WordPress-Entwürfe. Keine Bestellungen, Zahlungsdaten oder Kundendaten.

## Lokale Ergebnisse
- PHP-Syntax aller Plugin-Dateien und fünf bestehende Regressionstests: bestanden.
- WooCommerce aktiviert und reale Integration über MCP erkannt; verwaltete Anwendungskennwörter auf WooCommerce REST abgelehnt; Testprodukt unverändert.
- Echter MCP-Handshake, einmalige Schlüssel, Replay, abgelaufene Schlüssel, Zugangsscope, vier Profile, Tool-Policy, Parameterbindung und Einmaligkeit von Approvals, Entwurf/Papierkorb, Pause/Fortsetzen/Widerruf: bestanden.
- Echte authentifizierte WP-Admin-HTTP-Formulare: Standardseite, lokale CSS/JS, Setup-Prompt, ungültige Nonce abgelehnt, Schlüssel storniert, Verbindung und Tool-Rechte dargestellt, WooCommerce-Produktliste erreichbar: bestanden.
- Für den Admin-Test wurden zusätzlich die direkten ausgehenden PHP-Netzwerktransporte abgeschaltet; kein produktiver Lizenz- oder Installationsmeldedienst soll hierbei kontaktiert werden. Der Update-Manifest-Test arbeitet mit einem lokalen Fixture.
- Browser-Rendering, Clipboard-Interaktion und visuelle mobile Prüfung: nicht vollständig ausgeführt (Chromium-Binärdatei fehlt lokal). Keine Behauptung einer visuellen Browser-Abnahme.
- Native Divi-Verbindung und konkrete Desktop-MCP-Clients: weiterhin gesondert zu prüfen.
- Vorhandener externer WooCommerce-Testshop: URL/Zugang nicht vorhanden. Isolierter Test ersetzt diese spezifische Abnahme nicht.
- Produktiver Update-Feed und tatsächliches Update von einer älteren Installation: separat zu prüfen; der letzte verifizierte Feed zeigte 2.5.8.

GitHub Actions wiederholt PHP-Checks, Integration und Admin-HTTP-Test vor dem Release. Nur nach erfolgreichen Pflichtprüfungen wird die ZIP veröffentlicht.
