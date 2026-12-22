<?php

declare(strict_types=1);

namespace Modules\Mipg\Areas;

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
 * Writes the areas (`admareas`). The name is cleaned as mipg-areas_crear.php
 * did (without accents, each word capitalized) and cannot repeat.
 *
 * The code is compared as the text it is: the legacy screen compared it as a
 * number, so changing the area "1" changed "01" too.
 */
final class AreaRecorder
{
    /** `id_cc` keeps two characters. */
    private const int LAST_CODE = 99;

    private readonly EscrituraParametro $writer;

    public function __construct(private readonly mysqli $connection)
    {
        $this->writer = new EscrituraParametro($connection, 'admareas', 'id_cc', 'Áreas', 'El área');
    }

    /**
     * @return string the new code
     *
     * @throws InvalidParametroMipg
     */
    public function create(string $name, AuditContext $audit): string
    {
        $name = self::cleanName($name);

        return $this->writer->transaction(function () use ($name, $audit): string {
            $code = $this->nextCode();
            $this->assertUnique($name, $code);
            Query::execute($this->connection, "INSERT INTO admareas (id_cc, nombre, estado) VALUES (?, ?, 'S')", [$code, $name]);
            $this->writer->audit($audit, AuditAction::Create, $code, new AuditDetail(['Código' => $code, ...$this->fields($code), 'Estado' => 'Activo']));

            return $code;
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function update(string $code, string $name, AuditContext $audit): void
    {
        $name = self::cleanName($name);

        $this->writer->transaction(function () use ($code, $name, $audit): void {
            $before = $this->fields($code);
            $this->assertUnique($name, $code);
            Query::execute($this->connection, 'UPDATE admareas SET nombre = ? WHERE id_cc = ?', [$name, $code]);
            $this->writer->audit($audit, AuditAction::Edit, $code, AuditDetail::changes(['Código' => $code], $before, $this->fields($code)));
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function changeStatus(string $code, bool $active, AuditContext $audit): void
    {
        $this->writer->changeStatus($code, $active, fn (array $row): array => ['Nombre' => (string) $row['nombre']], $audit);
    }

    /** The highest numeric code plus one, with two digits. */
    private function nextCode(): string
    {
        $next = (int) ($this->writer->one("SELECT COALESCE(MAX(CAST(id_cc AS UNSIGNED)), 0) + 1 AS siguiente FROM admareas WHERE id_cc REGEXP '^[0-9]+$' FOR UPDATE")['siguiente'] ?? 1);
        if ($next > self::LAST_CODE) {
            throw new InvalidParametroMipg('No hay más códigos de área: el último es '.self::LAST_CODE.'.');
        }

        return str_pad((string) $next, 2, '0', STR_PAD_LEFT);
    }

    private function assertUnique(string $name, string $code): void
    {
        if ($this->writer->one('SELECT id_cc FROM admareas WHERE nombre = ? AND id_cc <> ? LIMIT 1', [$name, $code]) !== null) {
            throw new InvalidParametroMipg('Ya existe un área con ese nombre.');
        }
    }

    private static function cleanName(string $name): string
    {
        $name = ucwords(LegacyText::withoutAccents(LegacyText::clean($name)));
        EscrituraParametro::assertName($name);

        return $name;
    }

    /**
     * @return array<string, string>
     */
    private function fields(string $code): array
    {
        return AuditSnapshot::fields($this->writer->locked($code), ['nombre' => 'Nombre']);
    }
}
