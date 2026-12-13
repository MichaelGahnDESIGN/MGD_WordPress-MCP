<?php

declare(strict_types=1);

namespace Mgd\WordPressMcp\Kit\Config;

// Schnittstelle für Import und (später) einen KI-Assistenten. Der liefert nur einen Patch (Option-ID => Wert),
// einen eigenen Schreibweg gibt es nicht. Im Kit ist KEINE KI-Anbindung, keine API, keine Kosten
interface ConfigAdapter
{
    /** @return array{revision:string,values:array<string,mixed>} */
    public function readCurrent(): array;

    /**
     * Prüfen und Diff bauen, schreibt nichts
     * @param array<string,mixed> $patch
     * @return array{ok:bool,revision:string,changes:list<array<string,mixed>>,errors:list<array<string,string>>,locked:list<string>}
     */
    public function preview(array $patch, string $revision): array;

    /**
     * Anwenden, alles oder nichts. Vorher Snapshot
     * @param array<string,mixed> $patch
     * @param list<string> $approvedFields nur diese Optionen werden geschrieben
     * @return array{ok:bool,snapshot:?string,applied:list<string>,error:?string}
     */
    public function apply(array $patch, string $expectedRevision, array $approvedFields): array;

    /** @return array{ok:bool,error:?string} */
    public function rollback(string $snapshotId): array;
}
