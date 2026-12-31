<?php

declare(strict_types=1);

namespace Modules\GestionHumana\SolicitudCdpNomina;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Las solicitudes guardadas, como se guardaron. Se leen por su consecutivo, que es lo que ve el
 * usuario y lo que guarda `hum_nom_cdp_rp.solicitud`; el `id` de la tabla solo une sus líneas.
 */
final readonly class SolicitudReader
{
    public const string TABLA = 'ccpet_solicitudnomina_cdp_cab';

    public const string DETALLE = 'ccpet_solicitudnomina_cdp_det';

    /** Lo que ha pasado con cada liquidación: su solicitud, su CDP y sus RP. */
    public const string ENLACE = 'hum_nom_cdp_rp';

    public function __construct(private Connection $db)
    {
    }

    /** Con el CDP que tenga, en `cdp`. */
    public function solicitudes(): Builder
    {
        return $this->db->table(self::TABLA.' as s')->leftJoin('humnomina as n', 'n.id_nom', '=', 's.id_nom')
            ->select('s.*', 'n.mes as mes_nomina', 'n.vigencia as vigencia_nomina', 'n.tipo as tipo_nomina', 'n.descripcion as descripcion_nomina')
            ->selectSub($this->db->table(self::ENLACE.' as l')->selectRaw('MAX(l.cdp)')->whereColumn('l.nomina', 's.id_nom')->whereColumn('l.solicitud', 's.consecutivo')->where('l.estado', 'S'), 'cdp');
    }

    public function existe(int $numero): bool
    {
        return $this->db->table(self::TABLA)->where('consecutivo', $numero)->exists();
    }

    /** @return array{anterior: int|null, siguiente: int|null} */
    public function vecinos(int $numero): array
    {
        $anterior = $this->db->table(self::TABLA)->where('consecutivo', '<', $numero)->max('consecutivo');
        $siguiente = $this->db->table(self::TABLA)->where('consecutivo', '>', $numero)->min('consecutivo');

        return ['anterior' => $anterior === null ? null : (int) $anterior, 'siguiente' => $siguiente === null ? null : (int) $siguiente];
    }

    /** Las liquidaciones activas que no tienen solicitud. */
    public function sinSolicitud(): Builder
    {
        return $this->db->table('humnomina as n')->where('n.estado', 'S')
            ->whereExists(static fn (Builder $query) => $query->selectRaw('1')->from(self::ENLACE.' as l')
                ->whereColumn('l.nomina', 'n.id_nom')->whereColumn('l.vigencia', 'n.vigencia')->where('l.estado', 'S')->where('l.solicitud', 0));
    }

    /** @return list<array{id: int, descripcion: string, mes: string, fecha: string, vigencia: string, planilla: bool}>  la más reciente primero */
    public function disponibles(): array
    {
        return array_values($this->sinSolicitud()->orderByDesc('n.id_nom')->get(['n.id_nom', 'n.descripcion', 'n.mes', 'n.vigencia', 'n.fecha', 'n.tipo'])->map(static fn (object $fila): array => [
            'id' => (int) $fila->id_nom,
            'descripcion' => (string) $fila->descripcion,
            'mes' => self::mes($fila->vigencia, $fila->mes),
            'fecha' => (string) $fila->fecha,
            'vigencia' => (string) $fila->vigencia,
            'planilla' => (int) $fila->tipo === 2,
        ])->all());
    }

    /**
     * @return array{numero: int, fecha: string, vigencia: string, descripcion: string, liquidacion: int, liquidacion_descripcion: string, planilla: bool, mes: string, cdp: int|null, estado: string, total: float, lineas: list<array{codigo: string, nombre: string, valor: float}>}|null
     */
    public function leer(int $numero): ?array
    {
        $fila = $this->solicitudes()->where('s.consecutivo', $numero)->first();
        if ($fila === null) {
            return null;
        }
        $propuesta = new PropuestaSolicitud($this->db);
        $cdp = (int) $fila->cdp;

        return [
            'numero' => $numero,
            'fecha' => (string) $fila->fecha,
            'vigencia' => (string) $fila->vigencia,
            'descripcion' => (string) $fila->descripcion,
            'liquidacion' => (int) $fila->id_nom,
            'liquidacion_descripcion' => (string) $fila->descripcion_nomina,
            'planilla' => (int) $fila->tipo_nomina === 2,
            'mes' => self::mes($fila->vigencia_nomina, $fila->mes_nomina),
            'cdp' => $cdp === 0 ? null : $cdp,
            'estado' => EstadoSolicitud::de((string) $fila->estado, $cdp !== 0)->value,
            'total' => (float) $fila->total,
            'lineas' => array_values($this->db->table(self::DETALLE)->where('solicitud_id', $fila->id)->orderBy('codigo')->orderBy('id')->get()->map(static fn (object $linea): array => [
                'codigo' => (string) $linea->codigo, 'nombre' => $propuesta->nombre((string) $linea->codigo), 'valor' => (float) $linea->valor,
            ])->all()),
        ];
    }

    /** AAAA-MM */
    public static function mes(mixed $vigencia, mixed $mes): string
    {
        return sprintf('%04d-%02d', (int) $vigencia, (int) $mes);
    }
}
