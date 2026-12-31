<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use Modules\Planeacion\InformeSgp\ParticipacionSgp;
use Modules\Planeacion\InformeSgp\RecursoSgp;

/**
 * La sección SGP del reporte: de los contratos que muestra, los que se pagan
 * con el Sistema General de Participaciones y cuánto pone cada fuente. Una
 * fuente es del SGP por la misma regla del Reporte SGP de Planeación.
 */
final readonly class ReporteContratosSgp
{
    public const string TITULO = 'Contratos con recursos del SGP';

    /** Los títulos de FuenteContrato::cifras(), en su orden. */
    public const array CIFRAS = [
        'compromiso' => 'Comprometido',
        'obligacion' => 'Ejecutado',
        'saldo' => 'Por ejecutar',
        'pago' => 'Pagado',
        'por_pagar' => 'Por pagar',
    ];

    /** @var list<ContratoSgp> */
    public array $contratos;

    /** @var list<ContratoSgp> todos, sin mirar los filtros de la sección */
    private array $todos;

    /** @var list<ContratoSgp> los que admiten la participación y el recurso, con cualquier alerta */
    private array $admitidos;

    /**
     * @param  array<string, string>  $fuentes  sus nombres, por código
     */
    public function __construct(public ReporteContratos $reporte, array $fuentes = [])
    {
        $filtros = $reporte->filtros;
        $this->todos = array_values(array_filter(array_map(static fn (ContratoReportado $contrato): ?ContratoSgp => ContratoSgp::de($contrato, $filtros, $fuentes), $reporte->contratos)));
        $this->admitidos = array_values(array_filter($this->todos, static fn (ContratoSgp $contrato): bool => $contrato->elegidas !== []));
        $this->contratos = array_values(array_filter($this->admitidos, static fn (ContratoSgp $contrato): bool => $filtros->contiene('alerta_sgp', array_map(static fn (AlertaSgp $alerta): string => $alerta->value, $contrato->alertas()))));
    }

    /**
     * Las opciones de sus filtros, por lista: código => nombre.
     *
     * @return array<string, array<string, string>>
     */
    public static function opciones(): array
    {
        return ['participacion' => ParticipacionSgp::nombres(), 'recurso' => RecursoSgp::nombres()];
    }

    /**
     * @return array{compromiso: float, obligacion: float, saldo: float, pago: float, por_pagar: float}
     */
    public function totales(): array
    {
        return FuenteContrato::sumar(array_merge(...array_map(static fn (ContratoSgp $contrato): array => $contrato->elegidas, $this->contratos)));
    }

    /** Los contratos del reporte sin RP: no se sabe con qué fuente se pagan. */
    public function sinRp(): int
    {
        return count(array_filter($this->reporte->contratos, static fn (ContratoReportado $contrato): bool => $contrato->rps === []));
    }

    /**
     * Cuántos contratos hay con cada alerta, sin mirar la que se eligió.
     *
     * @return list<array{nombre: string, cantidad: int, explicacion: string}>
     */
    public function conteos(): array
    {
        $cuantos = static fn (AlertaSgp $alerta, array $contratos): int => count(array_filter($contratos, static fn (ContratoSgp $contrato): bool => in_array($alerta, $contrato->alertas(), true)));
        $filas = array_map(fn (AlertaSgp $alerta): array => ['nombre' => $alerta->value, 'cantidad' => $cuantos($alerta, $this->admitidos), 'explicacion' => $alerta->explicacion()], AlertaSgp::cases());

        return array_values(array_filter($filas, static fn (array $fila): bool => $fila['cantidad'] > 0));
    }

    /**
     * Cada participación con sus fuentes, y en cuántos contratos está cada
     * una. Un contrato con dos fuentes se cuenta en las dos: esas cuentas no
     * se suman.
     *
     * @return list<array<string, mixed>>
     */
    public function participaciones(): array
    {
        $porParticipacion = [];
        foreach ($this->contratos as $contrato) {
            foreach ($contrato->elegidas as $fuente) {
                $porParticipacion[$fuente->participacion->value][$fuente->codigo][$contrato->contrato->principal->id] = $fuente;
            }
        }
        $filas = [];
        foreach (ParticipacionSgp::cases() as $participacion) {
            $fuentes = $porParticipacion[$participacion->value] ?? [];
            if ($fuentes === []) {
                continue;
            }
            uksort($fuentes, static fn (string $una, string $otra): int => strnatcmp($una, $otra));
            $filas[] = [
                'codigo' => $participacion->value,
                'nombre' => $participacion->nombre(),
                'contratos' => count(array_replace(...array_values($fuentes))),
                ...FuenteContrato::sumar(array_merge(...array_map(array_values(...), array_values($fuentes)))),
                'fuentes' => array_map(static function (array $suyas): array {
                    $fuente = array_first($suyas);

                    return ['codigo' => $fuente->codigo, 'nombre' => $fuente->nombre, 'recurso' => $fuente->recurso->nombre(), 'contratos' => count($suyas), ...FuenteContrato::sumar(array_values($suyas))];
                }, array_values($fuentes)),
            ];
        }

        return $filas;
    }

    /**
     * Lo que muestra la pantalla. `fuentes` son todas las del SGP de cada
     * contrato, por su id, para la ventana que lo abre.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'contratos' => array_map(static fn (ContratoSgp $contrato): array => $contrato->toArray(), $this->contratos),
            'totales' => $this->totales(),
            'participaciones' => $this->participaciones(),
            'alertas' => $this->conteos(),
            'sin_rp' => $this->sinRp(),
            'fuentes' => (object) array_column(array_map(static fn (ContratoSgp $contrato): array => [$contrato->contrato->principal->id, array_map(static fn (FuenteContrato $fuente): array => $fuente->toArray(), $contrato->fuentes)], $this->todos), 1, 0),
        ];
    }

    public function descripcion(): string
    {
        return $this->reporte->filtros->descripcion($this->reporte->nombres + self::opciones(), FiltrosReporteContratos::LISTAS + FiltrosReporteContratos::LISTAS_SGP);
    }

    public function nombreArchivo(string $extension): string
    {
        return str_replace('reporte-contratos', 'contratos-sgp', $this->reporte->nombreArchivo($extension));
    }
}
