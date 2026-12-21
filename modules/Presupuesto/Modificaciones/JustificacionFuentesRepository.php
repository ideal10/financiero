<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use Illuminate\Database\Connection;

/**
 * El motivo por el que una modificación se guardó con fuentes descuadradas
 * (NuevaModificacion::$justificacionFuentes), uno por acto y tipo de
 * modificación en ccpet_modificacion_justificacion de la base propia, para
 * mostrarlo en Ver, en el PDF y en el Excel del certificado. Se reemplaza
 * en cada guardado y se borra cuando las fuentes vuelven a cuadrar.
 */
final readonly class JustificacionFuentesRepository
{
    private const string TABLA = 'ccpet_modificacion_justificacion';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Guarda el motivo del acto y tipo, o lo borra si viene vacío. Corre
     * dentro de la transacción del guardado de la modificación.
     */
    public function guardar(int $actoId, TipoModificacion $tipo, string $justificacion, int $usuarioId, string $fecha): void
    {
        $llave = ['id_acuerdo' => $actoId, 'tipo' => $tipo->value];
        if ($justificacion === '') {
            $this->db->table(self::TABLA)->where($llave)->delete();

            return;
        }
        $this->db->table(self::TABLA)->updateOrInsert($llave, ['justificacion' => $justificacion, 'usuario_id' => $usuarioId, 'fecha' => $fecha]);
    }

    /**
     * El motivo guardado, o '' si la modificación se guardó con las fuentes
     * cuadradas (o antes de que existiera esta opción).
     */
    public function buscar(int $actoId, TipoModificacion $tipo): string
    {
        return (string) ($this->db->table(self::TABLA)->where(['id_acuerdo' => $actoId, 'tipo' => $tipo->value])->value('justificacion') ?? '');
    }
}
