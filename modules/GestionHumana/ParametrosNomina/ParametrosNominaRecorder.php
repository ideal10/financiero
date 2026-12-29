<?php

declare(strict_types=1);

namespace Modules\GestionHumana\ParametrosNomina;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Guarda los parámetros de nómina en su única fila, en una transacción con su
 * auditoría (docs/es/gestion-humana/parametros-nomina.md).
 */
final readonly class ParametrosNominaRecorder
{
    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Parámetros de nómina';

    /** Columnas que ninguna pantalla actual llena; no tienen valor por defecto. */
    private const array SIN_USO = [
        'prima_navidad', 'prima_vacaciones', 'indemni_vacaciones', 'bonifica_direccion', 'int_cesantias', 'aux_cesantias', 'recar_nocturno', 'horaext_diurno',
        'horaext_nocturno', 'horaord_dominical', 'horaext_diurnadom', 'horaext_noctdom', 'incapacidades',
    ];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametroNomina
     */
    public function guardar(ParametrosNomina $nuevos, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($nuevos, $auditoria): bool {
            $fila = $this->db->table(ParametrosNominaRepository::TABLA)->orderBy('id')->lockForUpdate()->first();
            $antes = ParametrosNomina::fromRow($fila);
            // Solo lo que cambió: un parámetro sin escoger conserva la forma en que estaba guardado.
            $cambios = array_diff_assoc($nuevos->toRow(), $antes->toRow());
            if ($fila !== null && $cambios === []) {
                return false;
            }
            $this->validar($nuevos, $antes);

            if ($fila === null) {
                $id = (int) $this->db->table(ParametrosNominaRepository::TABLA)->insertGetId($nuevos->toRow() + array_fill_keys(self::SIN_USO, ''));
                $detalle = new AuditDetail($nuevos->campos());
            } else {
                $id = (int) $fila->id;
                $this->db->table(ParametrosNominaRepository::TABLA)->where('id', $id)->update($cambios);
                $detalle = AuditDetail::changes([], $antes->campos(), $nuevos->campos());
            }
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $fila === null ? AuditAction::Create : AuditAction::Edit, self::FUNCION, (string) $id, $detalle));

            return true;
        });
    }

    /** Lo que ya estaba no se revisa, para que un código antiguo no impida corregir otro. */
    private function validar(ParametrosNomina $nuevos, ParametrosNomina $antes): void
    {
        $repository = new ParametrosNominaRepository($this->db);
        $listas = $repository->listas();
        foreach (array_diff_assoc($nuevos->valores, $antes->valores) as $campo => $codigo) {
            [, $nombre, $lista] = ParametrosNomina::CAMPOS[$campo];
            $activos = array_column(array_filter($listas[$lista], static fn (array $opcion): bool => $opcion['activo']), 'codigo');
            if ($codigo !== '' && ! in_array($codigo, $activos, true)) {
                throw new InvalidParametroNomina("{$nombre}: lo escogido no existe o está inactivo.", $campo);
            }
        }
        if ($nuevos->aprueba !== '' && $nuevos->aprueba !== $antes->aprueba && ! $this->db->table('terceros')->where('cedulanit', $nuevos->aprueba)->where('estado', 'S')->exists()) {
            throw new InvalidParametroNomina('Aprueba la nómina: el tercero no existe o está inactivo.', 'aprueba');
        }
    }
}
