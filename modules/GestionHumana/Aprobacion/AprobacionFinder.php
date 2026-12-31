<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use App\Search\ResultPage;
use Illuminate\Database\Connection;

/** Las aprobaciones para Buscar y su Excel. Se leen todas y los filtros se aplican aquí. */
final readonly class AprobacionFinder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{aprobaciones: list<AprobacionEncontrada>, total: int, paginas: int, estados: array<string, array{count: int, amount: float}>}
     *     aprobaciones, las de la página
     */
    public function buscar(AprobacionSearch $search): array
    {
        $encontradas = array_filter($this->todas(), $search->encuentra(...));
        $estados = [];
        foreach ($encontradas as $una) {
            $estado = $una->estado->value;
            $estados[$estado]['count'] = ($estados[$estado]['count'] ?? 0) + 1;
            $estados[$estado]['amount'] = ($estados[$estado]['amount'] ?? 0.0) + $una->valor;
        }
        $pagina = ResultPage::of(array_filter($encontradas, $search->enEstado(...)), $search->pagina, $search->porPagina);

        return ['aprobaciones' => $pagina['rows'], 'total' => $pagina['total'], 'paginas' => $pagina['pages'], 'estados' => $estados];
    }

    /** @return list<AprobacionEncontrada>  la más reciente primero */
    private function todas(): array
    {
        return array_values((new AprobacionReader($this->db))->aprobaciones()->orderByDesc('a.id_aprob')->get()->map(static fn (object $fila): AprobacionEncontrada => new AprobacionEncontrada(
            numero: (int) $fila->id_aprob,
            fecha: (string) $fila->fecha,
            mes: AprobacionReader::mes($fila),
            descripcion: (string) $fila->liquidacion,
            tercero: (string) $fila->tercero,
            nombre: (string) $fila->nombre,
            liquidacion: (int) $fila->id_nom,
            cdp: (int) $fila->id_cdp,
            rp: (int) $fila->id_rp,
            valor: (float) $fila->valor,
            estado: EstadoAprobacion::de((string) $fila->estado, $fila->egreso !== null),
        ))->all());
    }
}
