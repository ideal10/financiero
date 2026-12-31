<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use Modules\Contratacion\RegistroContrato\TipoContrato;

/**
 * Una fila del reporte: un contrato con sus adiciones y sus RP, en la fecha de
 * corte.
 */
final readonly class ContratoReportado
{
    /** Las adiciones no pueden pasar de esta parte del valor inicial. */
    private const float LIMITE_ADICION = 0.5;

    /**
     * @param  list<RegistroLeido>  $adiciones
     * @param  list<RegistroLeido>  $repetidos
     * @param  list<RpContrato>  $rps
     */
    public function __construct(
        public RegistroLeido $principal,
        public array $adiciones,
        public array $repetidos,
        public array $rps,
        public string $corte,
        public bool $numeroRepetido = false,
    ) {
    }

    public function valorAdiciones(): float
    {
        return round(array_sum(array_map(static fn (RegistroLeido $adicion): float => $adicion->valor, $this->adiciones)), 2);
    }

    public function valorTotal(): float
    {
        return round($this->principal->valor + $this->valorAdiciones(), 2);
    }

    public function compromiso(): float
    {
        return $this->sumarRp('compromiso');
    }

    public function obligacion(): float
    {
        return $this->sumarRp('obligacion');
    }

    public function pago(): float
    {
        return $this->sumarRp('pago');
    }

    /** Lo comprometido que falta por ejecutar. */
    public function saldo(): float
    {
        return round($this->compromiso() - $this->obligacion(), 2);
    }

    /** Lo ejecutado que falta por pagar. */
    public function porPagar(): float
    {
        return round($this->obligacion() - $this->pago(), 2);
    }

    /** La parte ejecutada del compromiso, de 0 a 100; null sin compromiso. */
    public function porcentajeEjecutado(): ?float
    {
        return $this->compromiso() > 0 ? round($this->obligacion() / $this->compromiso() * 100, 1) : null;
    }

    /** La parte del plazo que ha corrido, de 0 a 100; null si las fechas no sirven. */
    public function porcentajePlazo(): ?float
    {
        $inicio = strtotime($this->principal->inicio);
        $final = strtotime($this->terminacion());
        if ($inicio === false || $final === false || $final < $inicio) {
            return null;
        }
        $dia = 86400;

        return round(max(0.0, min(1.0, ((int) strtotime($this->corte) - $inicio + $dia) / ($final - $inicio + $dia))) * 100, 1);
    }

    /** La terminación con las prórrogas: la última de sus registros. */
    public function terminacion(): string
    {
        return max(array_map(static fn (RegistroLeido $registro): string => $registro->terminacion, [$this->principal, ...$this->adiciones]));
    }

    /** El supervisor del contrato o, si no tiene, el de su última adición. */
    public function supervisor(): RegistroLeido
    {
        foreach ([$this->principal, ...array_reverse($this->adiciones)] as $registro) {
            if ($registro->supervisor !== '') {
                return $registro;
            }
        }

        return $this->principal;
    }

    public function estado(): EstadoContrato
    {
        return EstadoContrato::en($this->corte, $this->rps !== [], $this->principal->inicio, $this->terminacion(), $this->saldo());
    }

    /**
     * @return list<AlertaContrato>
     */
    public function alertas(): array
    {
        $registros = [$this->principal, ...$this->adiciones];
        $esContrato = $this->principal->esContrato();
        $primerRp = $this->rps === [] ? '' : min(array_map(static fn (RpContrato $rp): string => $rp->fecha, $this->rps));
        $algun = static fn (callable $cumple): bool => array_filter($registros, $cumple) !== [];
        $condiciones = [
            [AlertaContrato::ValorDistinto, $this->rps !== [] && abs($this->valorTotal() - $this->compromiso()) > 1],
            [AlertaContrato::InicioAntesDelRp, $esContrato && $primerRp !== '' && $this->principal->inicio !== '' && $this->principal->inicio < $primerRp],
            [AlertaContrato::AdicionMayor, $esContrato && $this->valorAdiciones() - $this->principal->valor * self::LIMITE_ADICION > 1],
            [AlertaContrato::AdicionSinMarcar, array_filter($this->adiciones, static fn (RegistroLeido $adicion): bool => ! $adicion->esAdicion) !== []],
            [AlertaContrato::AdicionSinPrincipal, AgrupadorContratos::esAdicion($this->principal)],
            [AlertaContrato::RegistroRepetido, $this->repetidos !== []],
            [AlertaContrato::NumeroRepetido, $this->numeroRepetido],
            [AlertaContrato::ContratistaDistinto, $esContrato && array_filter($this->rps, fn (RpContrato $rp): bool => $rp->documento !== $this->principal->documento) !== []],
            [AlertaContrato::FechasInvertidas, $esContrato && $algun(static fn (RegistroLeido $registro): bool => $registro->terminacion !== '' && $registro->terminacion < $registro->inicio)],
            [AlertaContrato::OtraVigencia, $esContrato && substr($this->terminacion(), 0, 4) > $this->principal->vigencia],
            [AlertaContrato::SinSupervisor, $esContrato && $this->supervisor()->supervisor === ''],
            [AlertaContrato::SinSecop, $esContrato && ! $this->principal->esReserva && $this->principal->secop === ''],
        ];

        return array_values(array_map(static fn (array $condicion): AlertaContrato => $condicion[0], array_filter($condiciones, static fn (array $condicion): bool => $condicion[1])));
    }

    /** El número del contrato o, en un acto, el consecutivo de su registro. */
    public function numero(): string
    {
        return $this->principal->contrato !== '' ? $this->principal->contrato : 'Registro '.$this->principal->codigo;
    }

    public function tipo(): string
    {
        return TipoContrato::labelOf($this->principal->tipo) ?: ($this->principal->esContrato() ? 'Sin tipo' : 'Acto administrativo');
    }

    /**
     * @return array<string, true>
     */
    public function dependencias(): array
    {
        return array_replace([], ...array_map(static fn (RpContrato $rp): array => $rp->dependencias, $this->rps));
    }

    /**
     * Lo de cada fuente de financiación en todos sus RP, por código. Una que
     * se reversó del todo no sale.
     *
     * @return array<string, array{compromiso: float, obligacion: float, pago: float}>
     */
    public function fuentes(): array
    {
        $fuentes = [];
        foreach ($this->rps as $rp) {
            foreach ($rp->fuentes as $codigo => $valores) {
                foreach ($valores as $campo => $valor) {
                    $fuentes[$codigo][$campo] = round(($fuentes[$codigo][$campo] ?? 0.0) + $valor, 2);
                }
            }
        }

        return array_filter($fuentes, static fn (array $valores): bool => array_filter($valores, static fn (float $valor): bool => $valor !== 0.0) !== []);
    }

    /**
     * Las cifras, en el orden de la pantalla, el PDF y el Excel.
     *
     * @return array{valor: float, adiciones: float, total: float, compromiso: float, obligacion: float, saldo: float, pago: float, por_pagar: float}
     */
    public function cifras(): array
    {
        return [
            'valor' => $this->principal->valor,
            'adiciones' => $this->valorAdiciones(),
            'total' => $this->valorTotal(),
            'compromiso' => $this->compromiso(),
            'obligacion' => $this->obligacion(),
            'saldo' => $this->saldo(),
            'pago' => $this->pago(),
            'por_pagar' => $this->porPagar(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $registro = fn (RegistroLeido $otro, string $clase): array => [
            'id' => $otro->id,
            'codigo' => $otro->codigo,
            'clase' => $clase,
            'contrato' => $otro->contrato,
            'cdp' => $otro->cdp,
            'vigencia' => $otro->vigencia,
            'fecha' => self::mostrar($otro->fecha),
            'inicio' => self::mostrar($otro->inicio),
            'terminacion' => self::mostrar($otro->terminacion),
            'plazo' => $otro->plazo(),
            'objeto' => $otro->objeto,
            'valor' => $otro->valor,
        ];

        return [
            'id' => $this->principal->id,
            'numero' => $this->numero(),
            'vigencia' => $this->principal->vigencia,
            'tipo' => $this->tipo(),
            'modalidad' => $this->principal->nombreModalidad,
            'secop' => $this->principal->secop,
            'documento' => $this->principal->documento,
            'contratista' => $this->principal->contratista,
            'supervisor' => $this->supervisor()->supervisor,
            'nombre_supervisor' => $this->supervisor()->nombreSupervisor,
            'objeto' => $this->principal->objeto,
            'inicio' => self::mostrar($this->principal->inicio),
            'terminacion' => self::mostrar($this->terminacion()),
            'terminacion_inicial' => self::mostrar($this->principal->terminacion),
            'plazo' => $this->principal->plazo(),
            'estado' => $this->estado()->value,
            'alertas' => array_map(static fn (AlertaContrato $alerta): string => $alerta->value, $this->alertas()),
            'ejecutado' => $this->porcentajeEjecutado(),
            'plazo_corrido' => $this->porcentajePlazo(),
            ...$this->cifras(),
            'registros' => [
                $registro($this->principal, 'Contrato'),
                ...array_map(static fn (RegistroLeido $otro): array => $registro($otro, $otro->esAdicion ? 'Adición' : 'Adición sin marcar'), $this->adiciones),
                ...array_map(static fn (RegistroLeido $otro): array => $registro($otro, 'Repetido, no suma'), $this->repetidos),
            ],
            'rps' => array_map(static fn (RpContrato $rp): array => $rp->toArray(), $this->rps),
        ];
    }

    /** aaaa-mm-dd como dd/mm/aaaa. */
    public static function mostrar(string $fecha): string
    {
        return implode('/', array_reverse(explode('-', $fecha)));
    }

    private function sumarRp(string $campo): float
    {
        return round(array_sum(array_map(static fn (RpContrato $rp): float => $rp->{$campo}, $this->rps)), 2);
    }
}
