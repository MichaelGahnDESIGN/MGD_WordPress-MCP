<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Account;

// Texte Konto-Karte, gleich für WP, Shopware, JTL (von WP ToolsTexts übernommen)
final class AccountTexts
{
    public const TITLE = 'Konto';
    public const CONNECTED = 'Verbunden als';
    public const OPEN_TEXT = 'Diese Website ist noch nicht mit einem Konto auf theme.michael-gahn.de verbunden. Verbunden siehst du dort alle deine Websites an einem Ort.';
    public const CONNECT = 'Konto verbinden';
    public const REGISTER = 'Konto anlegen';
    public const OPEN = 'Konto öffnen';
    public const DISCONNECT = 'Trennen';
    public const DISCONNECTED = 'Die Website ist vom Konto getrennt.';
    public const HINT = 'Es öffnet sich ein neuer Tab. Dort meldest du dich an und bestätigst die Verbindung.';
    public const NEED_REPORT = 'Zum Verbinden muss „Installation melden“ eingeschaltet sein und die Website sich einmal gemeldet haben. Schalte es ein, danach steht hier der Knopf. Wie weit deine Meldung ist, siehst du bei der Free-Lizenz.';
    public const NEED_KEY = 'Die Meldung ist an, aber diese Website hat noch keinen Schlüssel bekommen. Das klappt meistens bei der nächsten Meldung (höchstens einmal am Tag). Danach steht hier der Knopf. Wie weit deine Meldung ist, siehst du bei der Free-Lizenz.';
    public const OFFLINE = 'theme.michael-gahn.de ist gerade nicht erreichbar. Bitte später noch einmal versuchen.';
    public const FAIL = 'Das Verbinden hat nicht geklappt. Bitte in ein paar Minuten noch einmal versuchen.';
    public const VERIFY_FAIL = 'Die Domain konnte nicht bestätigt werden. Ist die Website öffentlich per https erreichbar? Ein Wartungsmodus oder ein Passwortschutz kann den Abruf blockieren.';
    // Shopware/JTL: Code fertig, Knopf öffnet den Tab selbst (kein Popup-Blocker)
    public const READY = 'Fast fertig. Klicke auf „Im Konto bestätigen“. Der Link gilt 10 Minuten.';
    public const CONFIRM = 'Im Konto bestätigen';
    // Schritt 2 gut sichtbar (Kit 1.23.1)
    public const STEP2 = 'Schritt 2: Im Konto bestätigen. Der Code gilt 10 Minuten.';
    public const STEP2_HINT = 'Klicke auf den roten Knopf. Es öffnet sich ein neuer Tab, dort bestätigst du die Verbindung.';
    // Status-Schild auf der Karte (Kit 1.21)
    public const PILL_CONNECTED = 'Verbunden';
    public const PILL_OPEN = 'Nicht verbunden';
    public const PILL_NONE = 'Melden ist aus';
    public const PILL_WAIT = 'Wartet auf Schlüssel';
    public const PILL_OFF = 'Nicht erreichbar';
    public const LEAD_CONNECTED = 'Diese Website ist mit deinem Konto verbunden. Updates und Lizenzen siehst du dort an einem Ort.';
    public const WAIT = 'Neuer Tab ist offen. Bestätige dort die Verbindung. Wenn du hierher zurückkommst, aktualisiert sich diese Seite von selbst.';
}
