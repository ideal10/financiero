<?php

declare(strict_types=1);

namespace Modules\GestionHumana\SolicitudCdpNomina;

use App\Search\ResultPage;
use Illuminate\Database\Connection;

/** Las solicitudes para Buscar y su Excel. Son pocas por año: se leen todas y los filtros se aplican aquí. */
final readonly class SolicitudFinder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{solicitudes: list<SolicitudEncontrada>, total: int, paginas: int, estados: array<string, array{count: int, amount: float}>}
     *     solicitudes, las de la página
     */
    public function buscar(SolicitudSearch $search): array
    {
        $encontradas = array_filter($this->todas(), $search->encuentra(...));
        $estados = [];
        foreach ($encontradas as $una) {
            $estado = $una->estado->value;
            $estados[$estado]['count'] = ($estados[$estado]['count'] ?? 0) + 1;
            $estados[$estado]['amount'] = ($estados[$estado]['amount'] ?? 0.0) + $una->total;
        }
        $pagina = ResultPage::of(array_filter($encontradas, $search->enEstado(...)), $search->pagina, $search->porPagina);

        return ['solicitudes' => $pagina['rows'], 'total' => $pagina['total'], 'paginas' => $pagina['pages'], 'estados' => $estados];
    }

    /** @return list<SolicitudEncontrada>  la más reciente primero */
    private function todas(): array
    {
        return array_values((new SolicitudReader($this->db))->solicitudes()->orderByDesc('s.consecutivo')->get()->map(static fn (object $fila): SolicitudEncontrada => new SolicitudEncontrada(
            numero: (int) $fila->consecutivo,
            fecha: (string) $fila->fecha,
            mes: SolicitudReader::mes($fila->vigencia_nomina, $fila->mes_nomina),
            descripcion: (string) $fila->descripcion,
            liquidacion: (int) $fila->id_nom,
            cdp: (int) $fila->cdp === 0 ? null : (int) $fila->cdp,
            total: (float) $fila->total,
            estado: EstadoSolicitud::de((string) $fila->estado, (int) $fila->cdp !== 0),
        ))->all());
    }
}
