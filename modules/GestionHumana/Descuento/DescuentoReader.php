<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\RetiroRepository;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Un descuento guardado, para Ver. */
final readonly class DescuentoReader
{
    public function __construct(private Connection $db)
    {
    }

    public function existe(int $id): bool
    {
        return $this->db->table(DescuentoRecorder::TABLA)->where('id', $id)->exists();
    }

    /**
     * @return array<string, mixed>|null  id, estado, activable, contrato (con su retiro), modo, variable, descripcion, fecha, valor y cuotas (CuotaDescuento::fila())
     */
    public function leer(int $id): ?array
    {
        $fila = $this->db->table(DescuentoRecorder::TABLA)->where('id', $id)->first(['id', 'fecha', 'idfuncionario', 'empleado', 'descripcion', 'modo_pago', 'id_retencion', 'deuda', 'estado']);
        if ($fila === null) {
            return null;
        }
        $contrato = $this->db->table('hum_contratos')->where('id', (int) $fila->idfuncionario)->first(['tercero', 'estado']);
        $documento = (string) ($contrato->tercero ?? $fila->empleado);
        $tercero = $this->db->table('terceros')->where('cedulanit', $documento)->first(TerceroRecord::NAME_COLUMNS);
        $terminado = ($contrato->estado ?? '') === 'TERMINADO';
        $cuotas = (new CuotaRepository($this->db))->de($id);

        return [
            'id' => (int) $fila->id,
            'estado' => (string) $fila->estado,
            'activable' => DescuentoEncontrado::sePuedeActivar((string) $fila->estado, $cuotas),
            'contrato' => ['code' => (string) (int) $fila->idfuncionario, 'name' => $tercero === null ? '' : TerceroRecord::name($tercero), 'documento' => $documento],
            'retirado' => $terminado,
            'retiro' => $terminado ? (new RetiroRepository($this->db))->fecha((int) $fila->idfuncionario) : null,
            'modo' => (string) $fila->modo_pago,
            'variable' => (string) $fila->id_retencion,
            'descripcion' => (string) $fila->descripcion,
            'fecha' => (string) $fila->fecha,
            'valor' => (float) $fila->deuda,
            'cuotas' => array_map(static fn (CuotaDescuento $cuota): array => $cuota->fila(), $cuotas),
        ];
    }

    /** @return array{anterior: int|null, siguiente: int|null} */
    public function vecinos(int $id): array
    {
        $tabla = $this->db->table(DescuentoRecorder::TABLA);
        $anterior = (clone $tabla)->where('id', '<', $id)->max('id');
        $siguiente = (clone $tabla)->where('id', '>', $id)->min('id');

        return ['anterior' => $anterior === null ? null : (int) $anterior, 'siguiente' => $siguiente === null ? null : (int) $siguiente];
    }
}
