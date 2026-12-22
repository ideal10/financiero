<?php

declare(strict_types=1);

namespace Modules\Mipg\TiposTarea;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Mipg\AtencionCiudadano\PlazoRespuesta;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;
use mysqli;

/**
 * Writes the types of internal task (`plantiporadicacion`, radotar TA).
 * Their codes follow those of the types of filing, which share the table
 * and are never changed from here.
 */
final class TipoTareaRecorder
{
    private readonly EscrituraParametro $writer;

    public function __construct(private readonly mysqli $connection)
    {
        $this->writer = new EscrituraParametro($connection, 'plantiporadicacion', 'codigo', 'Tipos de Tareas', 'El tipo de tarea');
    }

    /**
     * @return string the new code
     */
    public function create(TipoTareaForm $form, AuditContext $audit): string
    {
        return $this->writer->transaction(function () use ($form, $audit): string {
            $code = (string) $this->writer->nextCode();
            Query::execute(
                $this->connection,
                "INSERT INTO plantiporadicacion (nombre, descripcion, dias, tdias, slectura, adjunto, clasificacion, estado, codigo, radotar, fechalimite, horalimite)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'TA', '0000-00-00', '00:00:00')",
                [...self::values($form), $code],
            );
            $this->writer->audit($audit, AuditAction::Create, $code, new AuditDetail(['Código' => $code, ...$this->fields($code)]));

            return $code;
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function update(string $code, TipoTareaForm $form, AuditContext $audit): void
    {
        $this->writer->transaction(function () use ($code, $form, $audit): void {
            $before = $this->fields($code);
            Query::execute(
                $this->connection,
                "UPDATE plantiporadicacion SET nombre = ?, descripcion = ?, dias = ?, tdias = ?, slectura = ?, adjunto = ?, clasificacion = ?, estado = ?
                 WHERE codigo = ? AND radotar = 'TA'",
                [...self::values($form), $code],
            );
            $this->writer->audit($audit, AuditAction::Edit, $code, AuditDetail::changes(['Código' => $code], $before, $this->fields($code)));
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function changeStatus(string $code, bool $active, AuditContext $audit): void
    {
        $this->writer->changeStatus($code, $active, fn (array $row): array => ['Nombre' => (string) self::taskType($row)['nombre']], $audit);
    }

    /**
     * nombre, descripcion, dias, tdias, slectura, adjunto, clasificacion and
     * estado. `slectura` says whether an answer is asked for, in spite of
     * its name.
     *
     * @return list<string|int>
     */
    private static function values(TipoTareaForm $form): array
    {
        return [
            $form->name, $form->description, $form->days, $form->dayType, EscrituraParametro::status($form->needsAnswer),
            EscrituraParametro::status($form->needsFile), $form->classification, EscrituraParametro::status($form->active),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function fields(string $code): array
    {
        $row = self::taskType($this->writer->locked($code));

        return AuditSnapshot::fields([
            ...$row,
            'plazo' => PlazoRespuesta::label((int) $row['dias'], (string) $row['tdias']),
            'slectura' => $row['slectura'] === 'S' ? 'Sí' : 'No',
            'adjunto' => $row['adjunto'] === 'S' ? 'Sí' : 'No',
            'clasificacion' => RadicacionCatalog::CLASSIFICATIONS[(string) $row['clasificacion']] ?? '',
            'estado' => EscrituraParametro::statusLabel((string) $row['estado']),
        ], [
            'nombre' => 'Nombre', 'descripcion' => 'Descripción', 'slectura' => 'Pide respuesta', 'plazo' => 'Plazo',
            'adjunto' => 'Pide archivo', 'clasificacion' => 'Clase de PQRSDF', 'estado' => 'Estado',
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     *
     * @throws InvalidParametroMipg when it is a type of filing
     */
    private static function taskType(array $row): array
    {
        return $row['radotar'] === TipoTareaRepository::KIND ? $row : throw new InvalidParametroMipg("El tipo de tarea {$row['codigo']} no existe.");
    }
}
