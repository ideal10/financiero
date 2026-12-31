<?php

declare(strict_types=1);

namespace Modules\Contratacion\CertificadoContratos;

use App\Pdf\AmountInWords;
use Modules\Contratacion\RegistroContrato\TipoContrato;

/** Un contrato del certificado, con lo pagado de él y su estado el día en que se expide. */
final readonly class ContratoCertificado
{
    private const int ACTO_ADMINISTRATIVO = 2;

    /**
     * @param  string  $inicio  Y-m-d
     * @param  string|null  $terminacion  Y-m-d
     * @param  string  $expedicion  Y-m-d, la fecha del certificado
     * @param  list<string>  $funciones
     */
    public function __construct(
        public int $id,
        public string $vigencia,
        public string $codigo,
        public string $contrato,
        public string $objeto,
        public int $tipoContrato,
        public int $tipoDocumento,
        public float $valor,
        public float $pagado,
        public string $inicio,
        public ?string $terminacion,
        private string $expedicion,
        public array $funciones = [],
    ) {
    }

    /** "2026 - 045 de 2026"; sin número de contrato, el del registro. */
    public function etiqueta(): string
    {
        $numero = $this->contrato !== '' ? $this->contrato : $this->codigo;

        return $this->vigencia !== '' && $numero !== '' ? "{$this->vigencia} - {$numero} de {$this->vigencia}" : $numero;
    }

    public function tipo(): string
    {
        // La etiqueta compartida va sin tilde porque así la imprime la minuta.
        $tipo = str_replace('Prestacion', 'Prestación', TipoContrato::labelOf($this->tipoContrato));

        return $tipo !== '' ? $tipo : ($this->tipoDocumento === self::ACTO_ADMINISTRATIVO ? 'Acto administrativo' : 'No especificado');
    }

    /** Lo pagado sobre el valor del contrato, en porcentaje. */
    public function ejecucion(): float
    {
        return $this->valor > 0 ? round($this->pagado / $this->valor * 100, 2) : 0.0;
    }

    /** Terminó si se pagó todo o si su plazo venció antes de la fecha del certificado. */
    public function finalizado(): bool
    {
        return $this->ejecucion() >= 100.0 || ($this->terminacion !== null && $this->terminacion < $this->expedicion);
    }

    public function estado(): string
    {
        return $this->finalizado() ? 'Finalizado' : 'En ejecución';
    }

    /** "diez millones veinte mil pesos (10,020,000.00)" */
    public function valorEnLetras(): string
    {
        $valor = round(abs($this->valor), 2);
        $centavos = (int) round(($valor - floor($valor)) * 100);

        return AmountInWords::pesos((int) floor($valor))
            .($centavos > 0 ? ' con '.AmountInWords::number($centavos).($centavos === 1 ? ' centavo' : ' centavos') : '')
            .' ('.number_format($valor, 2).')';
    }

    /**
     * @return array{id: int, etiqueta: string, tipo: string, objeto: string, inicio: string, terminacion: string|null, valor: float, ejecucion: float, estado: string, finalizado: bool, funciones: list<string>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'etiqueta' => $this->etiqueta(),
            'tipo' => $this->tipo(),
            'objeto' => $this->objeto,
            'inicio' => $this->inicio,
            'terminacion' => $this->terminacion,
            'valor' => $this->valor,
            'ejecucion' => $this->ejecucion(),
            'estado' => $this->estado(),
            'finalizado' => $this->finalizado(),
            'funciones' => $this->funciones,
        ];
    }
}
