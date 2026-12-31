<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use Modules\Planeacion\InformeSgp\ParticipacionSgp;
use Modules\Planeacion\InformeSgp\RecursoSgp;

/** Un contrato que se paga, todo o en parte, con el SGP. */
final readonly class ContratoSgp
{
    /**
     * @param  non-empty-list<FuenteContrato>  $fuentes  todas las del SGP
     * @param  list<FuenteContrato>  $elegidas  las que admiten los filtros: de ellas son las cifras
     */
    private function __construct(public ContratoReportado $contrato, public array $fuentes, public array $elegidas)
    {
    }

    /**
     * null si ninguna de sus fuentes es del SGP. Sin RP no se conoce la fuente.
     *
     * @param  array<string, string>  $nombres  los de las fuentes, por código
     */
    public static function de(ContratoReportado $contrato, FiltrosReporteContratos $filtros, array $nombres): ?self
    {
        $fuentes = [];
        foreach ($contrato->fuentes() as $codigo => $valores) {
            $codigo = (string) $codigo;
            $participacion = ParticipacionSgp::deFuente($codigo);
            if ($participacion !== null) {
                $fuentes[] = new FuenteContrato($codigo, trim((string) ($nombres[$codigo] ?? '')), $participacion, RecursoSgp::deFuente($codigo), $valores['compromiso'], $valores['obligacion'], $valores['pago']);
            }
        }
        if ($fuentes === []) {
            return null;
        }
        usort($fuentes, static fn (FuenteContrato $una, FuenteContrato $otra): int => strnatcmp($una->codigo, $otra->codigo));

        return new self($contrato, $fuentes, array_values(array_filter($fuentes, static fn (FuenteContrato $fuente): bool => $filtros->contiene('participacion', [$fuente->participacion->value]) && $filtros->contiene('recurso', [$fuente->recurso->value]))));
    }

    /**
     * @return array{compromiso: float, obligacion: float, saldo: float, pago: float, por_pagar: float}
     */
    public function cifras(): array
    {
        return FuenteContrato::sumar($this->elegidas);
    }

    /** Qué parte del compromiso del contrato es de las fuentes elegidas, de 0 a 100; null sin compromiso. */
    public function parte(): ?float
    {
        return $this->contrato->compromiso() > 0 ? round($this->cifras()['compromiso'] / $this->contrato->compromiso() * 100, 1) : null;
    }

    /**
     * Miran todas sus fuentes, no solo las elegidas.
     *
     * @return list<AlertaSgp>
     */
    public function alertas(): array
    {
        $participaciones = array_unique(array_map(static fn (FuenteContrato $fuente): string => $fuente->participacion->value, $this->fuentes));
        $total = FuenteContrato::sumar($this->fuentes);

        return array_values(array_filter(AlertaSgp::cases(), fn (AlertaSgp $alerta): bool => match ($alerta) {
            AlertaSgp::VariasParticipaciones => count($participaciones) > 1,
            AlertaSgp::OtrasFuentes => count($this->contrato->fuentes()) > count($this->fuentes),
            AlertaSgp::SaldoAlTerminar => $this->contrato->estado() === EstadoContrato::TerminadoConSaldo && $total['saldo'] > 0,
        }));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->contrato->principal->id,
            'numero' => $this->contrato->numero(),
            'contratista' => $this->contrato->principal->contratista,
            'documento' => $this->contrato->principal->documento,
            'objeto' => $this->contrato->principal->objeto,
            'estado' => $this->contrato->estado()->value,
            'alertas' => array_map(static fn (AlertaSgp $alerta): string => $alerta->value, $this->alertas()),
            'contrato' => $this->contrato->compromiso(),
            'parte' => $this->parte(),
            ...$this->cifras(),
            'fuentes' => array_map(static fn (FuenteContrato $fuente): array => $fuente->toArray(), $this->elegidas),
        ];
    }
}
