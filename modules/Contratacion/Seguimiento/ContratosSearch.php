<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use App\Search\FilterLabel;
use App\Search\SearchInput;
use Modules\Contratacion\ReporteContratos\FiltrosReporteContratos;
use Modules\Contratacion\ReporteContratos\RegistroLeido;
use Modules\Contratacion\ReporteContratos\RpContrato;

/**
 * Los filtros de Contratos, con las reglas del Buscar estándar: el número
 * exacto ignora los demás; el texto, el CDP y el RP buscan en todas las fechas.
 */
final readonly class ContratosSearch
{
    /**
     * @param  array<string, string>  $listas  tipo, modalidad, supervisor y dependencia: el código escogido
     */
    public function __construct(
        public ?int $numero = null,
        public string $texto = '',
        public ?string $valor = null,
        public ?int $cdp = null,
        public ?int $rp = null,
        public string $desde = '',
        public string $hasta = '',
        public string $clase = FiltrosReporteContratos::CONTRATOS,
        public string $situacion = '',
        public string $alerta = '',
        public array $listas = [],
        public int $pagina = 1,
        public ?int $porPagina = SearchInput::PER_PAGE,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $entrada
     */
    public static function fromInput(array $entrada): self
    {
        $input = new SearchInput($entrada);

        return new self(
            $input->number('numero'),
            $input->text('texto'),
            $input->amount('valor'),
            $input->number('cdp'),
            $input->number('rp'),
            $input->date('fecha_inicial'),
            $input->date('fecha_final'),
            $input->choice('clase', FiltrosReporteContratos::CLASES) ?: FiltrosReporteContratos::CONTRATOS,
            $input->choice('estado', array_fill_keys(array_column(SituacionContrato::cases(), 'value'), '')),
            $input->text('alerta'),
            ['tipo' => $input->text('tipo'), 'modalidad' => $input->text('modalidad'), 'supervisor' => $input->text('supervisor'), 'dependencia' => $input->text('dependencia')],
            $input->page(),
            $input->perPage(),
        );
    }

    /**
     * Los que admite, sin mirar la situación: así se cuentan los de cada una.
     *
     * @param  list<ContratoSeguido>  $contratos
     * @return list<ContratoSeguido>
     */
    public function filtrar(array $contratos): array
    {
        return array_values(array_filter($contratos, $this->admite(...)));
    }

    /**
     * @param  list<ContratoSeguido>  $contratos  los de filtrar()
     * @return list<ContratoSeguido>
     */
    public function deSituacion(array $contratos): array
    {
        return $this->situacion === '' || $this->numero !== null
            ? $contratos
            : array_values(array_filter($contratos, fn (ContratoSeguido $seguido): bool => $seguido->situacion()->value === $this->situacion));
    }

    /** Los mismos, de cualquier fecha. */
    public function sinFechas(): self
    {
        return clone($this, ['desde' => '', 'hasta' => '']);
    }

    /**
     * Los filtros como se leen, para el Excel y el PDF.
     *
     * @param  array<string, array<string, string>>  $nombres  por lista y código
     */
    public function descripcion(array $nombres): string
    {
        if ($this->numero !== null) {
            return "Contrato {$this->numero}";
        }
        $filtros = [
            'Clase' => FiltrosReporteContratos::CLASES[$this->clase],
            'Búsqueda' => $this->texto,
            'Valor' => FilterLabel::amount($this->valor),
            'CDP' => $this->cdp,
            'RP' => $this->rp,
            'Situación' => SituacionContrato::tryFrom($this->situacion)?->nombre(),
            'Alerta' => $this->alerta,
        ];
        foreach (array_filter($this->listas) as $lista => $codigo) {
            $filtros[ucfirst($lista)] = $nombres[$lista][$codigo] ?? $codigo;
        }

        return $this->ignoraFechas() ? FilterLabel::of($filtros) : FilterLabel::of($filtros, $this->desde, $this->hasta);
    }

    private function admite(ContratoSeguido $seguido): bool
    {
        $contrato = $seguido->contrato;
        $registros = [$contrato->principal, ...$contrato->adiciones, ...$contrato->repetidos];
        if ($this->numero !== null) {
            return array_any($registros, fn (RegistroLeido $registro): bool => $registro->numero() === (string) $this->numero);
        }
        $filtros = new FiltrosReporteContratos(
            $this->ignoraFechas() || $this->desde === '' ? '0000-00-00' : $this->desde,
            $this->ignoraFechas() || $this->hasta === '' ? '9999-12-31' : $this->hasta,
            $this->texto,
            $this->clase,
            array_map(static fn (string $codigo): array => $codigo === '' ? [] : [$codigo], $this->listas),
        );

        return $filtros->admite($contrato)
            && ($this->valor === null || abs($contrato->valorTotal() - (float) $this->valor) < 0.01 || abs($contrato->principal->valor - (float) $this->valor) < 0.01)
            && ($this->cdp === null || array_any($registros, fn (RegistroLeido $registro): bool => (int) $registro->cdp === $this->cdp))
            && ($this->rp === null || array_any($contrato->rps, fn (RpContrato $rp): bool => (int) $rp->numero === $this->rp))
            && ($this->alerta === '' || in_array($this->alerta, array_column($seguido->alertas(), 'nombre'), true));
    }

    private function ignoraFechas(): bool
    {
        return $this->texto !== '' || $this->cdp !== null || $this->rp !== null;
    }
}
