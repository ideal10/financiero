<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\RetiroRepository;
use Modules\GestionHumana\Vacacion\Modalidad;
use Modules\GestionHumana\Vacacion\Vacacion;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Unas vacaciones o una incapacidad guardadas, para Ver. */
final readonly class NovedadReader
{
    public function __construct(private Connection $db, private ClaseNovedad $clase)
    {
    }

    public function existe(int $id): bool
    {
        return $this->db->table($this->clase->tabla())->where($this->clase->llave(), $id)->exists();
    }

    /** @param  bool  $bloquear  hasta que termine la transacción, para cambiarla */
    public function guardada(int $id, bool $bloquear = false): ?NovedadGuardada
    {
        $fila = $this->db->table($this->clase->tabla())->where($this->clase->llave(), $id)->when($bloquear, static fn ($query) => $query->lockForUpdate())->first();

        return $fila === null ? null : NovedadGuardada::fromRow($this->clase, $fila, $this->db->table($this->clase->tablaDetalle())->where($this->clase->llave(), $id)->orderBy('id_det')->get());
    }

    /**
     * @return array<string, mixed>|null  lo que abre la pantalla. `nominas`, por mes, dice en cuál se descontó; `fijo`, si alguno ya está liquidado
     */
    public function leer(int $id): ?array
    {
        $novedad = $this->guardada($id);
        if ($novedad === null) {
            return null;
        }
        $tercero = $this->db->table('terceros')->where('cedulanit', $novedad->documento)->first(TerceroRecord::NAME_COLUMNS);
        $nominas = new NominasNovedad($this->db);
        $esSuyo = $nominas->esSuyo($novedad);
        $terminado = $esSuyo && $this->db->table('hum_contratos')->where('id', $novedad->contrato)->value('estado') === 'TERMINADO';
        $meses = $nominas->de($novedad);

        return [
            'id' => $novedad->id,
            'fecha' => $novedad->fecha,
            'estado' => $novedad->estado,
            'contrato' => ['code' => (string) $novedad->contrato, 'name' => $tercero === null ? '' : TerceroRecord::name($tercero), 'documento' => $novedad->documento],
            'retirado' => $terminado,
            'retiro' => $terminado ? (new RetiroRepository($this->db))->fecha($novedad->contrato) : null,
            'desde' => $novedad->desde,
            'hasta' => $novedad->hasta,
            'tipo' => $novedad->tipo,
            ...$novedad->textos,
            'salud' => $novedad->salud,
            'riesgos' => $novedad->riesgos,
            'parafiscales' => $novedad->parafiscales,
            'salario' => $novedad->salario,
            'lineas' => array_map(static fn (LineaNovedad $linea): array => $linea->fila(), $novedad->lineas),
            'pago' => $this->clase === ClaseNovedad::Vacacion ? (new Vacacion(new DateTimeImmutable($novedad->desde), new DateTimeImmutable($novedad->hasta), Modalidad::from($novedad->tipo)))->pago() : '',
            'nominas' => array_map(static fn (MesDescontado $mes): array => $mes->fila(), $meses),
            'contratoAjeno' => ! $esSuyo,
            'fijo' => $novedad->tomados($meses) !== [],
        ];
    }

    /** @return array{anterior: int|null, siguiente: int|null} */
    public function vecinos(int $id): array
    {
        $tabla = $this->db->table($this->clase->tabla());
        $anterior = (clone $tabla)->where($this->clase->llave(), '<', $id)->max($this->clase->llave());
        $siguiente = (clone $tabla)->where($this->clase->llave(), '>', $id)->min($this->clase->llave());

        return ['anterior' => $anterior === null ? null : (int) $anterior, 'siguiente' => $siguiente === null ? null : (int) $siguiente];
    }
}
