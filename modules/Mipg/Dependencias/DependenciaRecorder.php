<?php

declare(strict_types=1);

namespace Modules\Mipg\Dependencias;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use App\LegacyText;
use App\Query;
use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;
use mysqli;

/**
 * Writes the dependencies of the entity (`planacareas`). The name is cleaned
 * as mipg-dependencias_crear.php did (without accents, each word
 * capitalized) and cannot repeat. Kept: a dependency may belong to itself.
 */
final class DependenciaRecorder
{
    private readonly EscrituraParametro $writer;

    public function __construct(private readonly mysqli $connection)
    {
        $this->writer = new EscrituraParametro($connection, 'planacareas', 'codarea', 'Dependencias Entidad', 'La dependencia');
    }

    /**
     * @param  int  $parent  the dependency it belongs to; 0 for none
     * @return string the new code
     *
     * @throws InvalidParametroMipg
     */
    public function create(string $name, int $parent, AuditContext $audit): string
    {
        $name = self::cleanName($name);

        return $this->writer->transaction(function () use ($name, $parent, $audit): string {
            $code = (string) $this->writer->nextCode();
            $this->assertUnique($name, $code);
            $this->assertParent($parent);
            Query::execute($this->connection, "INSERT INTO planacareas (codarea, nombrearea, codpadrearea, estado) VALUES (?, ?, ?, 'S')", [$code, $name, $parent]);
            $this->writer->audit($audit, AuditAction::Create, $code, new AuditDetail(['Código' => $code, ...$this->fields($code), 'Estado' => 'Activo']));

            return $code;
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function update(string $code, string $name, int $parent, AuditContext $audit): void
    {
        $name = self::cleanName($name);

        $this->writer->transaction(function () use ($code, $name, $parent, $audit): void {
            $current = $this->writer->locked($code);
            $before = $this->fields($code);
            $this->assertUnique($name, $code);
            $this->assertParent($parent, (int) $current['codpadrearea']);
            Query::execute($this->connection, 'UPDATE planacareas SET nombrearea = ?, codpadrearea = ? WHERE codarea = ?', [$name, $parent, $code]);
            $this->writer->audit($audit, AuditAction::Edit, $code, AuditDetail::changes(['Código' => $code], $before, $this->fields($code)));
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function changeStatus(string $code, bool $active, AuditContext $audit): void
    {
        $this->writer->changeStatus($code, $active, fn (array $row): array => ['Nombre' => (string) $row['nombrearea']], $audit);
    }

    private function assertUnique(string $name, string $code): void
    {
        if ($this->writer->one('SELECT codarea FROM planacareas WHERE nombrearea = ? AND codarea <> ? LIMIT 1', [$name, $code]) !== null) {
            throw new InvalidParametroMipg('Ya existe una dependencia con ese nombre.');
        }
    }

    /**
     * @param  int  $current  the one it belongs to now: it may stay even if it is inactive
     */
    private function assertParent(int $parent, int $current = 0): void
    {
        if ($parent === 0) {
            return;
        }
        $status = $this->writer->one('SELECT estado FROM planacareas WHERE codarea = ?', [$parent])['estado'] ?? null;
        if ($status === null || ($status !== 'S' && $parent !== $current)) {
            throw new InvalidParametroMipg('La dependencia a la que pertenece no existe o está inactiva.');
        }
    }

    private static function cleanName(string $name): string
    {
        $name = ucwords(LegacyText::withoutAccents(LegacyText::clean($name)));
        EscrituraParametro::assertName($name);

        return $name;
    }

    /**
     * What the audit shows of the dependency, label => value.
     *
     * @return array<string, string>
     */
    private function fields(string $code): array
    {
        $row = $this->writer->locked($code);
        $parent = $this->writer->one('SELECT nombrearea FROM planacareas WHERE codarea = ?', [(string) $row['codpadrearea']]);
        $row['padre'] = $parent === null ? 'NINGUNO' : (string) $parent['nombrearea'];

        return AuditSnapshot::fields($row, ['nombrearea' => 'Nombre', 'padre' => 'Pertenece a']);
    }
}
