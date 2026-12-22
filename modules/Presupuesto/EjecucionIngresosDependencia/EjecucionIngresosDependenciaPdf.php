<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF de la ejecución de ingresos por dependencia, en hojas horizontales,
 * con las columnas de la pantalla y el orden del Excel general. La legacy no
 * tenía PDF.
 */
final readonly class EjecucionIngresosDependenciaPdf
{
    /** En el PDF los nombres largos se recortan (el Excel los lleva enteros). */
    private const int LARGO_NOMBRE = 130;

    public function __construct(
        private Issuer $issuer,
        private EjecucionIngresosDependencia $ejecucion,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $total = static fn (string $nombre, ValoresPeriodo $valores): array => ['cells' => ['', $nombre, ...self::valores($valores)], 'kind' => 'subtotal'];
        $filas = [$total('Total general', $this->ejecucion->total())];
        foreach ($this->ejecucion->bases as $base) {
            $filas[] = ['cells' => ["Sección: {$base->codigo} - {$base->nombre}"], 'kind' => 'group'];
            $filas[] = $total('Total ingresos', $base->total());
            foreach ($base->dependencias as $dependencia) {
                $filas[] = ['cells' => ["Dependencia: {$dependencia->codigo} - {$dependencia->nombre}"], 'kind' => 'group'];
                $filas[] = $total('Total ingresos', $dependencia->total());
                foreach ($dependencia->filas as $fila) {
                    $filas[] = [
                        'cells' => [$fila->codigo, mb_strimwidth($fila->nombre, 0, self::LARGO_NOMBRE, '…'), ...self::valores($fila->valores)],
                        'kind' => $fila->esRubro() ? '' : 'bold',
                    ];
                }
            }
        }
        $descripcion = $this->ejecucion->descripcionFiltros();
        $fecha = $descripcion['Fecha'];
        unset($descripcion['Fecha']);
        $filtros = [];
        foreach ($descripcion as $nombre => $valor) {
            $filtros[] = "{$nombre}: {$valor}";
        }
        // La casilla del encabezado es angosta: los filtros van a todo el ancho, sobre el total general.
        array_unshift($filas, ['cells' => [implode(' · ', $filtros)], 'kind' => 'group']);
        $amount = ['width' => 23.0, 'align' => 'R'];

        return new ListingPdf(
            $this->issuer,
            EjecucionIngresosDependencia::TITULO,
            [
                'Fechas' => $fecha,
                'Secciones sin leer' => $this->ejecucion->sinLeer === [] ? 'Ninguna' : implode(', ', $this->ejecucion->sinLeer),
            ],
            [
                ['label' => 'Rubro', 'width' => 46.0],
                ['label' => 'Descripción'],
                ['label' => 'Inicial'] + $amount,
                ['label' => 'Adición'] + $amount,
                ['label' => 'Reducción'] + $amount,
                ['label' => 'Definitivo'] + $amount,
                ['label' => 'Recaudo'] + $amount,
                ['label' => 'Saldo por recaudar'] + $amount,
                ['label' => '% Ejec.', 'width' => 11.0, 'align' => 'R'],
            ],
            $filas,
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 6.0,
        );
    }

    /**
     * @return list<string>
     */
    private static function valores(ValoresPeriodo $valores): array
    {
        $p = $valores->pantalla();

        return [
            ...array_map(static fn (float $valor): string => number_format($valor, 2), [$p['inicial'], $p['adicion'], $p['reduccion'], $p['definitivo'], $p['recaudo'], $p['saldo']]),
            number_format($p['porcentaje'], 0).' %',
        ];
    }
}
