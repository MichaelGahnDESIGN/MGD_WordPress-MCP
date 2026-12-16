<?php
/** config/optionen.json: Katalog gültig, Standardwerte = Plugin-Standard, Export/Import-Rundreise, kein Geheimnis, Manipulation, Rollback. */
declare(strict_types=1);

define('ABSPATH', __DIR__);
function get_option($k, $d = false) { return $GLOBALS['opt'][$k] ?? $d; }
function wp_parse_args($a, $d) { return array_merge($d, $a); }

$root = dirname(__DIR__) . '/mgd-wordpress-mcp/';
require $root . 'includes/class-mgd-wordpress-mcp.php';
spl_autoload_register(static function (string $c) use ($root): void {
    $p = 'Mgd\\WordPressMcp\\Kit\\';
    if (str_starts_with($c, $p)) {
        $f = $root . 'includes/Kit/' . str_replace('\\', '/', substr($c, strlen($p))) . '.php';
        if (is_file($f)) {
            require $f;
        }
    }
});
function check(bool $ok, string $name): void
{
    if (!$ok) {
        fwrite(STDERR, 'FAIL ' . $name . "\n");
        exit(1);
    }
}

use Mgd\WordPressMcp\Kit\Config\{Blocklist, ConfigFile, ConfigService, ConfigStore, OptionCatalog};

$cat = OptionCatalog::fromJson((string) file_get_contents($root . 'config/optionen.json'));
check($cat !== null, 'Katalog gültig');
check($cat->product === 'mgd-mcp-wordpress', 'Produkt passt zu Setup::tools');
foreach ($cat->ids() as $id) {
    check(!Blocklist::id($id), 'Sperrliste: ' . $id);
}
$defaults = MGD_WordPress_MCP::defaults();
check($cat->exportable() === ['max_upload_mb'], 'nur das Upload Limit exportierbar');
check($defaults['max_upload_mb'] === $cat->option('max_upload_mb')['default'], 'Standard gleich');

final class Mem implements ConfigStore
{
    public array $v = [];
    public array $s = [];
    public function values(): array { return $this->v; }
    public function save(array $values): bool { $this->v = $values; return true; }
    public function snapshots(): array { return $this->s; }
    public function saveSnapshots(array $snapshots): bool { $this->s = $snapshots; return true; }
}
$clean = static fn (array $w): ?array => MGD_WordPress_MCP::import_clean($w);
$offen = ['permission_profile' => 'full_access', 'writes_enabled' => true, 'maintenance_enabled' => true, 'divi_writes_enabled' => true, 'media_imports_enabled' => true, 'audit_enabled' => false];

// Export hier (alles offen), nur das Limit geht raus
$st = new Mem();
$st->v = array_merge($defaults, $offen, ['max_upload_mb' => 16]);
$r = (new ConfigService($cat, $st, null, $clean))->export('wordpress', '2.5.7');
check($r['skipped'] === [], 'nix übersprungen');
check($r['file']['options'] === ['max_upload_mb' => 16], 'nur Upload Limit im Export');
$json = ConfigFile::toJson($r['file']);
check(!str_contains($json, 'full_access') && !str_contains($json, 'writes_enabled'), 'keine Freigaben in der Datei');

// Import auf zugesperrtem System
$GLOBALS['opt'][MGD_WordPress_MCP::OPTION_SETTINGS] = $defaults;
$st2 = new Mem();
$st2->v = $defaults;
$svc2 = new ConfigService($cat, $st2, null, $clean);
$p = $svc2->previewFile($json, 'wordpress');
check($p['ok'], 'Datei-Vorschau ok');
$f = ConfigFile::parse($json)['file'];
$a = $svc2->apply($f['options'], $p['revision'], array_column($p['changes'], 'id'));
check($a['ok'], 'Import ok');
check($st2->v === array_merge($defaults, ['max_upload_mb' => 16]), 'nur das Limit geändert, Freigaben zu');
// veränderte Datei + gesperrte Schalter
check(!$svc2->previewFile(str_replace('16', '32', $json), 'wordpress')['ok'], 'veränderte Datei abgelehnt');
foreach ($offen as $k => $v) {
    check(!$svc2->preview([$k => $v], '')['ok'], 'Patch abgelehnt: ' . $k);
}
// Rollback
check($svc2->rollback($a['snapshot'])['ok'] && $st2->v === $defaults, 'Rollback');
// selbst ein direkter Aufruf ändert keine Freigabe
check(MGD_WordPress_MCP::import_clean(array_merge($offen, ['max_upload_mb' => 999])) === array_merge($defaults, ['max_upload_mb' => 64]), 'Freigaben bleiben zu');
// leerer Import Wert lässt alles wie es ist, Audit bleibt an
check(MGD_WordPress_MCP::import_clean([]) === $defaults, 'Audit bleibt an');
echo "ok\n";
