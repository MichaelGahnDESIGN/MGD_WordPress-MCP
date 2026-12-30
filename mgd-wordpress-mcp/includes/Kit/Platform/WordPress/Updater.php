<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Platform\WordPress;

use Mgd\WordPressMcp\Kit\Install\InstallClient;
use Mgd\WordPressMcp\Kit\License\{FreeIntegrity, MarkedZip};
use Mgd\WordPressMcp\Kit\Support\{FolderBackup, FolderReset, Text};
use Mgd\WordPressMcp\Kit\Update\UpdateInfo;

// WP/Woo Updater nach Muster WP-Login: Update-JSON über den Install-Client. Angebot in WP nur bei eingeschalteten automatischen Updates + Konto + Originaldateien
// ZIP von der Plattform (früher GitHub-Release), Größe + SHA-256 vor der Installation prüfen, kein Auto-Update ohne Admin
final class Updater
{
    public const CACHE_OK = 43200; // 12 Std, passt zum WP-Update-Cron
    public const CACHE_FAIL = 1800;  // Server weg > 30 Min still sein
    public const MAX_HOPS = 3;
    // Plattform zuerst, github.com leitet auf die Asset-Hosts weiter, mehr ist nicht erlaubt
    public const HOSTS = ['theme.michael-gahn.de', 'github.com', 'objects.githubusercontent.com', 'release-assets.githubusercontent.com'];
    public const DETAILS_URL = 'https://theme.michael-gahn.de/plugins';
    public const ERR = 'mgd_kit_update';
    public const NEEDS_LICENSE = 'Lizenz nötig: Für dieses Update braucht der Shop eine gültige Lizenz. Prüfe deine Lizenz, ob „Automatische Updates“ eingeschaltet sind und ob der Shop mit deinem Konto verbunden ist. Es wurde nichts installiert.';

    // "Auf Originalzustand zurücksetzen" (Kit 1.33): Download mit X-MGD-Reset, nur für diesen einen Lauf
    /** @var array<string,string>|null */
    private ?array $mark = null;
    private bool $resetting = false;
    public const RESET_NO_ORIGINAL = 'Das Original konnte nicht geholt werden. Bitte prüfe, ob theme.michael-gahn.de erreichbar ist. Bei Pro- und privaten Produkten müssen außerdem „Automatische Updates“ eingeschaltet und diese Seite mit deinem Konto verbunden sein. Es wurde nichts geändert.';
    public const RESET_NO_BACKUP = 'Die Sicherung der alten Dateien war nicht möglich (Speicherplatz, Rechte oder mehr als 100 MB). Deshalb wurde nichts geändert.';
    public const RESET_NO_FILES = 'WordPress darf die Plugin-Dateien hier nicht selbst ersetzen (Dateirechte oder FTP-Zugang nötig). Es wurde nichts geändert.';
    public const RESET_FAILED = 'Das Ersetzen hat nicht geklappt. Die alten Dateien wurden aus der Sicherung zurückgespielt.';
    public const RESET_GIT = 'Dieser Ordner ist ein Git-Checkout (Entwickler). Bitte setze ihn mit Git zurück. Es wurde nichts geändert.';
    public const RESET_THEME = ' Das Theme %s konnte nicht ersetzt werden und ist noch auf dem alten Stand (oft fehlen Schreibrechte in wp-content/themes).';
    public const RESET_THEME_OK = ' Das Theme %s ist auch wieder im Originalzustand.';
    public const RESET_OK = 'Fertig: %s ist wieder im Originalzustand (Version %s). Deine Einstellungen und Uploads sind unverändert. Die alten Dateien liegen als Sicherung in deinem Uploads-Ordner, du kannst sie über „Sicherung zurückspielen“ zurückholen.';

    private readonly string $slug;
    private readonly string $cacheKey;
    private readonly string $okKey;
    private readonly string $failKey;
    /** @var array<string,string> WP-Icons 1x/2x/svg */
    private array $icons = [];

    /** @param string $basename plugin_basename(__FILE__), z. B. mgd-share/mgd-share.php */
    public function __construct(
        private readonly InstallClient $client,
        private readonly string $basename,
        private readonly string $version,
        private readonly string $name = '',
    ) {
        if (preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+\.php$#D', $basename) !== 1 || str_contains($basename, '..')
            || preg_match(UpdateInfo::VERSION_RE, $version) !== 1) {
            throw new \InvalidArgumentException('Plugin-Datei oder Version ungültig.');
        }
        $this->slug = dirname($basename);
        $this->cacheKey = 'mgd_kit_upd_' . str_replace('-', '_', $client->product());
        $this->okKey = 'mgd_kit_upd_ok_' . str_replace('-', '_', $client->product());
        $this->failKey = 'mgd_kit_upd_fail_' . str_replace('-', '_', $client->product());
    }

    public function register(): void
    {
        \add_filter('pre_set_site_transient_update_plugins', [$this, 'inject']);
        \add_filter('plugins_api', [$this, 'details'], 20, 3);
        // ganz spät, damit kein anderer Filter die geprüfte Datei noch tauscht
        \add_filter('upgrader_pre_download', [$this, 'download'], PHP_INT_MAX, 4);
        \add_filter('auto_update_plugin', [$this, 'autoUpdate'], 99, 2);
    }

    public function basename(): string
    {
        return $this->basename;
    }

    public function installedVersion(): string
    {
        return $this->version;
    }

    /**
     * Update-Daten mit Cache, null = Server weg, Datei ungültig oder automatische Updates aus/angehalten
     * $manual = Klick auf "Jetzt prüfen": dann auch ohne automatische Updates einmal nachsehen, das Ergebnis wird aber nie zum WP-Angebot
     */
    public function info(bool $fresh = false, bool $manual = false): ?UpdateInfo
    {
        try {
            if ($this->client->blocked() !== null) {
                return $manual ? $this->parse((string) ($this->client->fetchUpdates(true) ?? '')) : null;
            }
            if ($fresh) {
                \delete_site_transient($this->cacheKey);
            }
            $raw = \get_site_transient($this->cacheKey);
            if (!is_string($raw)) {
                $raw = (string) ($this->client->fetchUpdates($manual) ?? '');
                if (!$this->client->autoReady()) {
                    // Konto fehlt: nur anzeigen, nicht als Angebot merken
                    \set_site_transient($this->cacheKey, '', self::CACHE_FAIL);

                    return $manual ? $this->parse($raw) : null;
                }
                $ok = $this->parse($raw) !== null;
                \set_site_transient($this->cacheKey, $ok ? $raw : '', $ok ? self::CACHE_OK : self::CACHE_FAIL);
                // merken wann zuletzt ok / kaputt (MGD Tools zeigt das, Dashboard unterscheidet "noch keine Datei" von Fehler)
                \update_option($ok ? $this->okKey : $this->failKey, (string) time(), false);
            }

            return $this->parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    /** true = früher schon mal gültige Update-Daten bekommen */
    public function hadData(): bool
    {
        try {
            return (string) \get_option($this->okKey, '') !== '';
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Icons für Update-Seite + Plugin-Liste (auch bei "kein Update"), nur http(s)-Adressen
     * @param array<string,string> $icons z. B. ['1x' => .../icon-128x128.png, '2x' => .../icon-256x256.png]
     */
    public function setIcons(array $icons): void
    {
        $this->icons = array_filter(
            array_intersect_key($icons, ['1x' => 1, '2x' => 1, 'svg' => 1, 'default' => 1]),
            static fn (mixed $u): bool => is_string($u) && preg_match('#^https?://[^\s"<>]+$#D', $u) === 1,
        );
    }

    /**
     * für MGD Tools: neueste Version, Update?, letzte Prüfung ok/kaputt, Hinweis
     * paused = Satz, warum es gerade keine automatischen Updates gibt ('' = laufen), manual = Adresse zum Selbst-Herunterladen
     * @return array{latest:?string,newer:bool,ok:int,fail:int,notice:string,paused:string,manual:string}
     */
    public function status(bool $fresh = false): array
    {
        $u = $this->info($fresh, $fresh);
        $paused = $this->paused();
        $n = $u?->notice;

        return [
            'latest' => $u?->version,
            'newer' => $u !== null && $u->isNewerThan($this->version),
            'ok' => (int) \get_option($this->okKey, '0'),
            'fail' => (int) \get_option($this->failKey, '0'),
            'notice' => $n !== null && $n->shouldShow($this->version, gmdate('Y-m-d')) ? $n->text : '',
            'paused' => $paused,
            'manual' => $paused === '' || $u === null ? '' : ($u->platform ? self::DETAILS_URL : $u->downloadUrl),
        ];
    }

    /** '' = automatische Updates laufen, sonst der Grund als Satz */
    public function paused(): string
    {
        return $this->client->autoReady() ? '' : $this->client->status();
    }

    /** Update-Angebot in die WP-Liste */
    public function inject(mixed $transient): mixed
    {
        if (!is_object($transient)) {
            return $transient;
        }
        try {
            $u = $this->info();
            if ($u === null) {
                return $transient;
            }
            $newer = $u->isNewerThan($this->version);
            $item = (object) [
                'id' => self::DETAILS_URL,
                'slug' => $this->slug,
                'plugin' => $this->basename,
                'new_version' => $newer ? $u->version : $this->version,
                'url' => self::DETAILS_URL,
                'package' => $newer ? $u->downloadUrl : '',
                'requires_php' => '8.1',
            ];
            if ($this->icons !== []) {
                $item->icons = $this->icons;
            }
            $resp = is_array($transient->response ?? null) ? $transient->response : [];
            $none = is_array($transient->no_update ?? null) ? $transient->no_update : [];
            // fremde Angebote für unser Plugin (z. B. gleicher Slug auf wordpress.org) fliegen raus
            unset($resp[$this->basename], $none[$this->basename]);
            if ($newer) {
                $resp[$this->basename] = $item;
            } else {
                $none[$this->basename] = $item;
            }
            $transient->response = $resp;
            $transient->no_update = $none;
        } catch (\Throwable) {
        }

        return $transient;
    }

    /** "Details anzeigen". Ohne gültige Update-Daten bleibt $result wie er ist */
    public function details(mixed $result, mixed $action, mixed $args): mixed
    {
        if ($action !== 'plugin_information' || !is_object($args) || ($args->slug ?? '') !== $this->slug) {
            return $result;
        }
        $u = $this->info();
        if ($u === null) {
            return $result;
        }
        $info = new \stdClass();
        $info->name = $this->name !== '' ? $this->name : $this->slug;
        $info->slug = $this->slug;
        $info->version = $u->version;
        $info->homepage = self::DETAILS_URL;
        $info->download_link = $u->downloadUrl;
        $info->requires_php = '8.1';
        $info->sections = ['changelog' => '<h4>' . Text::e($u->version) . '</h4><p>' . Text::e($u->changelog !== '' ? $u->changelog : 'Keine Angaben.') . '</p>'];

        return $info;
    }

    /** ZIP selbst laden + gegen Größe/SHA-256 prüfen, sonst wird nix installiert */
    public function download(mixed $reply, mixed $package, mixed $upgrader = null, mixed $hookExtra = []): mixed
    {
        if (!$this->isOurs($package, $hookExtra) || \is_wp_error($reply)) {
            return $reply;
        }
        try {
            // altes Angebot, inzwischen aus/verändert/kein Konto
            if ($this->client->blocked() !== null) {
                \delete_site_transient('update_plugins');

                return self::error('Update abgebrochen: ' . $this->client->status() . ' Es wurde nichts installiert.');
            }
            // beim Klick frisch holen, nicht dem Cache trauen
            $u = $this->info(true);
            if ($u === null || $package !== $u->downloadUrl) {
                // altes Angebot von WP (Update-Datei hat inzwischen gewechselt) > verwerfen, beim nächsten Laden neu anbieten (Sammelliste 5)
                \delete_site_transient('update_plugins');

                return self::error('Update abgebrochen: Die Prüfdaten von theme.michael-gahn.de fehlen oder passen nicht zum Download.');
            }
            if ($reply !== false) {
                // anderes Plugin hat schon geladen > trotzdem prüfen
                return is_string($reply) && $this->accepts($reply, $u) ? $reply : self::error('Update abgebrochen: Die Prüfsumme des Downloads stimmt nicht. Es wurde nichts installiert.');
            }
            $tmp = $this->fetchZip($u);
            if (\is_wp_error($tmp)) {
                return $tmp;
            }
            if (!$this->accepts($tmp, $u)) {
                \wp_delete_file($tmp);

                return self::error('Update abgebrochen: Die Prüfsumme des Downloads stimmt nicht. Es wurde nichts installiert.');
            }

            return $tmp;
        } catch (\Throwable) {
            return self::error('Update abgebrochen: Unerwarteter Fehler. Es wurde nichts installiert.');
        }
    }

    /** Auto-Update nur, wenn der Admin es für dieses Plugin selbst eingeschaltet hat */
    public function autoUpdate(mixed $update, mixed $item): mixed
    {
        if (!is_object($item) || ($item->plugin ?? '') !== $this->basename) {
            return $update;
        }
        try {
            return in_array($this->basename, (array) \get_site_option('auto_update_plugins', []), true);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function allowedUrl(string $url): bool
    {
        $p = parse_url($url);

        return is_array($p) && ($p['scheme'] ?? '') === 'https' && in_array($p['host'] ?? '', self::HOSTS, true)
            && !isset($p['user']) && !isset($p['pass']) && ($p['port'] ?? 443) === 443;
    }

    /** Normal: Größe + SHA-256 wie in der Update-Datei. Mit Wasserzeichen-ZIP: signierte Bindung Original-Prüfsumme + markiertes ZIP */
    private function accepts(string $path, UpdateInfo $u): bool
    {
        $m = $this->mark;
        $this->mark = null;
        if ($m !== null) {
            return MarkedZip::verify($path, $this->client->product(), $u->version, $u->sha256, $m);
        }

        return self::verify($path, $u);
    }

    public static function verify(string $path, UpdateInfo $u): bool
    {
        return is_file($path) && filesize($path) === $u->size && hash_equals($u->sha256, (string) hash_file('sha256', $path));
    }

    private function parse(string $raw): ?UpdateInfo
    {
        $u = UpdateInfo::parse($raw, $this->client->product());

        // root_dir muss unser Plugin-Ordner sein, sonst landet das ZIP woanders
        return $u !== null && $u->rootDir === $this->slug ? $u : null;
    }

    // nur unser Plugin. Andere MGD-Plugins haben dieselbe GitHub-Adresse, die gehen uns nix an
    private function isOurs(mixed $package, mixed $hookExtra): bool
    {
        if (is_array($hookExtra) && isset($hookExtra['plugin'])) {
            return $hookExtra['plugin'] === $this->basename;
        }
        if (!is_string($package) || $package === '') {
            return false;
        }
        $raw = \get_site_transient($this->cacheKey);
        $u = is_string($raw) ? $this->parse($raw) : null;

        return $u !== null && $package === $u->downloadUrl;
    }

    // Weiterleitungen selbst folgen, jeder Hop muss auf der Host-Liste stehen
    private function fetchZip(UpdateInfo $u): mixed
    {
        $tmp = \wp_tempnam($u->filename);
        if (!$tmp) {
            return self::error('Update abgebrochen: Keine temporäre Datei möglich.');
        }
        $url = $u->downloadUrl;
        if ($u->platform) {
            return $this->fetchPrivate($u, $tmp);
        }
        for ($hop = 0; $hop <= self::MAX_HOPS; ++$hop) {
            if (!is_string($url) || !self::allowedUrl($url)) {
                break;
            }
            $res = \wp_safe_remote_get($url, ['user-agent' => UserAgent::NEUTRAL, 'timeout' => 300, 'redirection' => 0, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => $u->size + 1]);
            if (\is_wp_error($res)) {
                break;
            }
            $code = (int) \wp_remote_retrieve_response_code($res);
            if ($code === 200) {
                return $tmp;
            }
            if (!in_array($code, [301, 302, 303, 307, 308], true)) {
                break;
            }
            $url = \wp_remote_retrieve_header($res, 'location');
        }
        \wp_delete_file($tmp);

        return self::error('Update abgebrochen: Der Download von GitHub hat nicht geklappt oder kam von einer nicht erlaubten Adresse.');
    }

    // eine Anfrage, keine Weiterleitung > Schlüssel geht nirgends anders hin
    private function fetchPrivate(UpdateInfo $u, string $tmp): mixed
    {
        $key = $this->client->downloadKey($u->downloadUrl);
        $code = 401;
        if ($key !== null) {
            $res = \wp_safe_remote_get($u->downloadUrl, ['user-agent' => UserAgent::NEUTRAL, 'timeout' => 300, 'redirection' => 0, 'stream' => true, 'filename' => $tmp,
                'limit_response_size' => $u->size + 65536, 'headers' => ['Authorization' => 'Bearer ' . $key, 'X-MGD-Mark' => '1'] + ($this->resetting ? ['X-MGD-Reset' => '1'] : [])]);
            $code = \is_wp_error($res) ? 0 : (int) \wp_remote_retrieve_response_code($res);
        }
        if ($code === 200) {
            // Wasserzeichen-ZIP (Kit 1.34): Prüfdaten des Dienstes merken, verify() bindet sie an die Original-Prüfsumme
            $this->mark = is_array($res) && \wp_remote_retrieve_header($res, 'x-mgd-mark-sig') !== ''
                ? ['x-mgd-mark-sig' => (string) \wp_remote_retrieve_header($res, 'x-mgd-mark-sig'), 'x-mgd-original-sha256' => (string) \wp_remote_retrieve_header($res, 'x-mgd-original-sha256'), 'x-checksum-sha256' => (string) \wp_remote_retrieve_header($res, 'x-checksum-sha256')]
                : null;

            return $tmp;
        }
        \wp_delete_file($tmp);

        return self::error($code === 401 || $code === 403 ? self::NEEDS_LICENSE : 'Update abgebrochen: Der Download hat nicht geklappt. Bitte später noch einmal versuchen.');
    }

    /**
     * Auf Originalzustand zurücksetzen: Original über den Dienst holen (Konto/Domain, Prüfsumme), Ordner sichern,
     * ersetzen. Nur dieser Plugin-Ordner, nie Einstellungen oder Uploads. Klappt etwas nicht, wird die Sicherung zurückgespielt
     * @return array{ok:bool,msg:string}
     */
    public function resetToOriginal(): array
    {
        $tmp = null;
        try {
            if (!\current_user_can('update_plugins') || !\current_user_can('manage_options')) {
                return ['ok' => false, 'msg' => 'Dafür fehlen dir die Rechte.'];
            }
            $raw = $this->client->fetchOriginal();
            $u = $raw === null ? null : $this->parse($raw);
            if ($u === null) {
                return ['ok' => false, 'msg' => self::RESET_NO_ORIGINAL];
            }
            $this->resetting = true;
            $tmp = $this->fetchZip($u);
            $this->resetting = false;
            if (\is_wp_error($tmp)) {
                return ['ok' => false, 'msg' => $tmp->get_error_message()];
            }
            if (!$this->accepts($tmp, $u) || !PluginBackup::safe($tmp, $this->slug)) {
                \wp_delete_file($tmp);

                return ['ok' => false, 'msg' => 'Reset abgebrochen: Die Prüfsumme des Originals stimmt nicht. Es wurde nichts geändert.'];
            }
            self::adminIncludes();
            if (!\WP_Filesystem()) {
                \wp_delete_file($tmp);

                return ['ok' => false, 'msg' => self::RESET_NO_FILES];
            }
            $dir = rtrim((string) \WP_PLUGIN_DIR, '/') . '/' . $this->slug;
            if (file_exists($dir . '/.git')) {
                \wp_delete_file($tmp);

                return ['ok' => false, 'msg' => self::RESET_GIT];
            }
            // Themes VOR dem Tausch suchen, danach passt die Version vom Plugin evtl. nicht mehr
            $themes = $this->themes($dir);
            $stamp = FolderBackup::stamp();
            $backup = PluginBackup::create($dir, $this->slug, $this->version, $stamp);
            foreach ($themes as $t) {
                $backup = $backup === null || PluginBackup::create($t['dir'], basename($t['dir']), $this->version, $stamp, FolderBackup::THEME) === null ? null : $backup;
            }
            if ($backup === null) {
                \wp_delete_file($tmp);

                return ['ok' => false, 'msg' => self::RESET_NO_BACKUP];
            }
            // jetzt laden, gleich sind die Dateien dazu kurz weg
            class_exists(FolderReset::class);
            class_exists(DailyCron::class);
            class_exists(\Mgd\WordPressMcp\Kit\License\DailyCheck::class);
            class_exists(\Mgd\WordPressMcp\Kit\Install\CallbackStore::class);
            $network = function_exists('is_plugin_active_for_network') && \is_plugin_active_for_network($this->basename);
            $was = \is_plugin_active($this->basename);
            \deactivate_plugins($this->basename, true, $network);
            $up = new \Plugin_Upgrader(new \Automatic_Upgrader_Skin());
            $res = $up->install($tmp, ['overwrite_package' => true, 'clear_update_cache' => true]);
            $good = $res === true && is_file($dir . '/' . basename($this->basename));
            $note = '';
            if (!$good) {
                $this->unzipBackup($backup, $dir);
            } else {
                $note = $this->resetThemes($tmp, $themes);
                DailyCron::forget($this->client->product());
            }
            \wp_delete_file($tmp);
            if ($was) {
                \activate_plugin($this->basename, '', $network, true);
            }
            \delete_site_transient('update_plugins');
            \delete_site_transient($this->cacheKey);

            return $good ? ['ok' => true, 'msg' => sprintf(self::RESET_OK, $this->name !== '' ? $this->name : $this->slug, $u->version) . $note] : ['ok' => false, 'msg' => self::RESET_FAILED];
        } catch (\Throwable) {
            $this->resetting = false;
            if (is_string($tmp)) {
                \wp_delete_file($tmp);
            }

            return ['ok' => false, 'msg' => 'Reset abgebrochen: Unerwarteter Fehler. Bitte prüfe das Plugin, ggf. über „Sicherung zurückspielen“.'];
        }
    }

    /** letzte Sicherung zurückspielen (Rückweg nach dem Zurücksetzen) @return array{ok:bool,msg:string} */
    public function restoreBackup(): array
    {
        try {
            if (!\current_user_can('update_plugins') || !\current_user_can('manage_options')) {
                return ['ok' => false, 'msg' => 'Dafür fehlen dir die Rechte.'];
            }
            $b = PluginBackup::latest($this->slug);
            if ($b === null || !PluginBackup::safe($b['file'], $this->slug)) {
                return ['ok' => false, 'msg' => 'Es gibt keine Sicherung für dieses Plugin.'];
            }
            self::adminIncludes();
            if (!\WP_Filesystem()) {
                return ['ok' => false, 'msg' => self::RESET_NO_FILES];
            }
            // Sicherung kann ein älteres Kit ohne diese Klasse enthalten > vorher laden
            class_exists(FolderReset::class);
            $network = function_exists('is_plugin_active_for_network') && \is_plugin_active_for_network($this->basename);
            $was = \is_plugin_active($this->basename);
            \deactivate_plugins($this->basename, true, $network);
            $ok = $this->unzipBackup($b['file'], rtrim((string) \WP_PLUGIN_DIR, '/') . '/' . $this->slug);
            if ($was) {
                \activate_plugin($this->basename, '', $network, true);
            }
            \delete_site_transient('update_plugins');
            $note = $ok ? $this->restoreThemes($b['stamp']) : '';

            return $ok ? ['ok' => true, 'msg' => 'Die Sicherung wurde zurückgespielt. Die Dateien sind wieder so wie vor dem Zurücksetzen.' . $note] : ['ok' => false, 'msg' => 'Das Zurückspielen hat nicht geklappt. Die Sicherung liegt weiter in deinem Uploads-Ordner.'];
        } catch (\Throwable) {
            return ['ok' => false, 'msg' => 'Das Zurückspielen hat nicht geklappt.'];
        }
    }

    /** Zeit der letzten Sicherung (für den Knopf "Sicherung zurückspielen") */
    public function backupTime(): ?int
    {
        try {
            return PluginBackup::latest($this->slug)['time'] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Installierte Themes, die dieses Plugin mitbringt (gleiche Version, gleiche Regel wie die tägliche Prüfung)
     * @return list<array{dir:string,prefix:string}>
     */
    private function themes(string $dir): array
    {
        $root = function_exists('get_theme_root') ? (string) \get_theme_root() : '';

        return array_values(array_filter(array_slice(FreeIntegrity::targets($dir, $this->version, 'theme', $root, 'style.css'), 1),
            static fn (array $t): bool => !file_exists($t['dir'] . '/.git') && preg_match(FolderBackup::SLUG_RE, basename($t['dir'])) === 1));
    }

    /** Theme-Ordner gegen das Original aus dem geprüften Plugin-ZIP tauschen @param list<array{dir:string,prefix:string}> $themes */
    private function resetThemes(string $zip, array $themes): string
    {
        $note = '';
        foreach ($themes as $t) {
            $ok = FolderReset::swap($zip, $this->slug . '/' . $t['prefix'], $t['dir'], true);
            $note .= sprintf($ok ? self::RESET_THEME_OK : self::RESET_THEME, basename($t['dir']));
        }
        if ($themes !== [] && function_exists('wp_clean_themes_cache')) {
            \wp_clean_themes_cache();
        }

        return $note;
    }

    private function restoreThemes(string $stamp): string
    {
        $note = '';
        $root = function_exists('get_theme_root') ? rtrim((string) \get_theme_root(), '/') : '';
        foreach ($root === '' ? [] : PluginBackup::themes($stamp) as $t) {
            if (!PluginBackup::safe($t['file'], $t['slug']) || !FolderReset::swap($t['file'], $t['slug'] . '/', $root . '/' . $t['slug'])) {
                $note .= sprintf(' Das Theme %s konnte nicht zurückgespielt werden.', $t['slug']);
            }
        }

        return $note;
    }

    private function unzipBackup(string $zip, string $dir): bool
    {
        global $wp_filesystem;
        if (!PluginBackup::safe($zip, $this->slug) || !is_object($wp_filesystem)) {
            return false;
        }
        if (is_dir($dir)) {
            $wp_filesystem->delete($dir, true);
        }

        return !\is_wp_error(\unzip_file($zip, rtrim((string) \WP_PLUGIN_DIR, '/')));
    }

    private static function adminIncludes(): void
    {
        foreach (['file.php', 'plugin.php', 'misc.php', 'class-wp-upgrader.php'] as $f) {
            require_once \ABSPATH . 'wp-admin/includes/' . $f;
        }
    }

    private static function error(string $msg): \WP_Error
    {
        return new \WP_Error(self::ERR, $msg);
    }
}
