<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use Illuminate\Database\Connection;

/**
 * La última revisión que Presupuesto hizo de los rubros de Planeación, una
 * por acto y tipo de modificación en `ccpet_modificacion_planeacion`.
 */
final readonly class RevisionPlaneacionRepository
{
    private const string TABLA = 'ccpet_modificacion_planeacion';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Null si nunca se guardó (los enlaces anteriores a esta opción) o si es
     * de otro acto de Planeación.
     */
    public function buscar(int $actoId, TipoModificacion $tipo, int $actoPlaneacion): ?RevisionPlaneacion
    {
        $fila = $this->db->table(self::TABLA)->where(['id_acuerdo' => $actoId, 'tipo' => $tipo->value, 'plan_acuerdo_id' => $actoPlaneacion])->first();

        return $fila === null ? null : RevisionPlaneacion::fromJson((string) $fila->rubros, (string) $fila->fecha);
    }

    /** Corre dentro de la transacción del guardado de la modificación. */
    public function guardar(int $actoId, TipoModificacion $tipo, int $actoPlaneacion, RevisionPlaneacion $revision, int $usuarioId, string $fecha): void
    {
        $this->db->table(self::TABLA)->updateOrInsert(
            ['id_acuerdo' => $actoId, 'tipo' => $tipo->value],
            ['plan_acuerdo_id' => $actoPlaneacion, 'rubros' => $revision->toJson(), 'usuario_id' => $usuarioId, 'fecha' => $fecha],
        );
    }

    public function borrar(int $actoId, TipoModificacion $tipo): void
    {
        $this->db->table(self::TABLA)->where(['id_acuerdo' => $actoId, 'tipo' => $tipo->value])->delete();
    }
}
