<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de los reportes del kardex. Cada reporte usa los suyos.
 */
final readonly class FiltrosReporte
{
    /**
     * @param  string  $desde  Y-m-d; Existencias no lo usa
     * @param  string  $hasta  Y-m-d; en Existencias, la fecha de corte
     * @param  string  $flujo  contable, no_contable o '' para los dos
     * @param  bool  $conCeros  en Existencias, también lo agotado
     */
    public function __construct(
        public string $desde = '',
        public string $hasta = '',
        public ?int $articulo = null,
        public ?int $categoria = null,
        public ?int $bodega = null,
        public string $flujo = '',
        public ?int $tipo = null,
        public ?EstadoDocumento $estado = null,
        public string $texto = '',
        public bool $conCeros = false,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidKardex
     */
    public static function fromInput(Reporte $reporte, array $input): self
    {
        $read = new SearchInput($input);
        $filtros = new self(
            $reporte === Reporte::Existencias ? '' : $read->date('desde'),
            $read->date('hasta'),
            $read->number('articulo') ?: null,
            $read->number('categoria') ?: null,
            $read->number('bodega') ?: null,
            $read->choice('flujo', DatosDocumento::FLUJOS),
            $read->number('tipo') ?: null,
            EstadoDocumento::tryFrom($read->text('estado')),
            $read->text('texto'),
            $read->text('con_ceros') === '1',
        );
        if ($filtros->hasta === '') {
            throw new InvalidKardex($reporte === Reporte::Existencias ? 'Escriba la fecha de corte.' : 'Escriba el periodo.');
        }
        if ($filtros->desde > $filtros->hasta) {
            throw new InvalidKardex('La fecha inicial no puede ser mayor que la final.');
        }
        if ($reporte === Reporte::Kardex && ($filtros->articulo === null || $filtros->bodega === null || $filtros->flujo === '')) {
            throw new InvalidKardex('Escoja el artículo y la bodega.');
        }

        return $filtros;
    }

    /**
     * En palabras, para el Excel y el PDF.
     */
    public function label(CatalogoRepository $catalogos): string
    {
        $nombre = static function (Catalogo $catalogo, ?int $id) use ($catalogos): string {
            $row = $id === null ? null : $catalogos->find($catalogo, $id);

            return $row === null ? '' : trim(($row['codigo'] ?? '').' - '.$row['nombre'], ' -');
        };

        return FilterLabel::of([
            'Artículo' => $nombre(Catalogo::Articulos, $this->articulo), 'Categoría' => $nombre(Catalogo::Categorias, $this->categoria), 'Bodega' => $nombre(Catalogo::Bodegas, $this->bodega),
            'Flujo' => $this->flujo === '' ? '' : DatosDocumento::FLUJOS[$this->flujo], 'Tipo' => $nombre(Catalogo::Tipos, $this->tipo), 'Estado' => $this->estado?->label(), 'Buscar' => $this->texto,
        ], $this->desde, $this->hasta);
    }
}
