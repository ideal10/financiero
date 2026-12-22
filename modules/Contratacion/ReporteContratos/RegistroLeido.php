<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

/**
 * Una fila de `ccp_registro_contrato`: un contrato, una adición o un acto
 * administrativo. Las fechas van como aaaa-mm-dd, vacías si no hay.
 */
final readonly class RegistroLeido
{
    private const int TIPO_CONTRATO = 1;

    public function __construct(
        public int $id,
        public string $vigencia,
        public string $codigo,
        public string $contrato,
        public string $fecha,
        public string $cdp,
        public string $documento,
        public string $contratista,
        public string $objeto,
        public float $valor,
        public string $inicio,
        public string $terminacion,
        public string $meses = '0',
        public int $dias = 0,
        public int $tipo = 0,
        public int $tipoDocumento = self::TIPO_CONTRATO,
        public bool $esAdicion = false,
        public bool $esReserva = false,
        public string $supervisor = '',
        public string $nombreSupervisor = '',
        public string $secop = '',
        public string $modalidad = '',
        public string $nombreModalidad = '',
        public int $principal = 0,
    ) {
    }

    /**
     * Un contrato lleva número o dice serlo; lo demás son resoluciones y
     * otros actos.
     */
    public function esContrato(): bool
    {
        return $this->tipoDocumento === self::TIPO_CONTRATO || $this->contrato !== '';
    }

    /**
     * El número sin ceros a la izquierda ("045" y "45" son el mismo). De
     * "ADICION 045" o "adición al contrato 003", el del contrato.
     */
    public function numero(): string
    {
        $texto = mb_strtoupper(trim($this->contrato), 'UTF-8');
        if (str_contains($texto, 'ADICI') && preg_match('/(\d+)\D*$/', $texto, $partes) === 1) {
            $texto = $partes[1];
        }

        return ctype_digit($texto) ? (string) (int) $texto : $texto;
    }

    /**
     * Si su número o el comienzo de su objeto dicen que es una adición: así se
     * registraron muchas sin marcarlas.
     */
    public function diceAdicion(): bool
    {
        return mb_stripos($this->contrato, 'adici') !== false || mb_stripos(ltrim($this->objeto, " \"'“”"), 'adici') === 0;
    }

    /** El plazo como se lee: "4 meses 15 días". */
    public function plazo(): string
    {
        $meses = is_numeric($this->meses) ? (float) $this->meses : 0.0;
        $partes = [];
        if ($meses > 0) {
            $partes[] = str_replace('.', ',', (string) $meses).($meses === 1.0 ? ' mes' : ' meses');
        }
        if ($this->dias > 0) {
            $partes[] = $this->dias.($this->dias === 1 ? ' día' : ' días');
        }

        return implode(' ', $partes);
    }
}
