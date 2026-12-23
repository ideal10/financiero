<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametrizacion;

/**
 * Los filtros de Buscar en Recaudo Impuestos, Venta de bienes y servicios y
 * Retenciones Pagos: el texto, en cualquier parte del código o del nombre,
 * sin importar mayúsculas ni tildes; la situación; y el tipo de anomalía. La
 * pantalla los aplica al escribir (listado_parametrizacion.js) y el Excel
 * los repite aquí.
 */
final readonly class FiltroListado
{
    public function __construct(public string $texto = '', public ?Situacion $situacion = null, public string $anomalia = '')
    {
    }

    /**
     * @param  array<string, mixed>  $input  texto, situacion (los valores de Situacion o vacío), anomalia (un tipo)
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? mb_substr(trim((string) $input[$key]), 0, 200) : '';

        return new self($text('texto'), Situacion::tryFrom($text('situacion')), $text('anomalia'));
    }

    /**
     * @param  list<Anomalia>  $anomalias
     */
    public function matches(string $code, string $name, bool $isActive, array $anomalias): bool
    {
        if ($this->situacion !== null && Situacion::de($isActive, $anomalias) !== $this->situacion) {
            return false;
        }
        if ($this->anomalia !== '' && ! in_array($this->anomalia, array_map(static fn (Anomalia $anomalia): string => $anomalia->tipo, $anomalias), true)) {
            return false;
        }

        return $this->texto === '' || str_contains(self::plano($code.' '.$name), self::plano($this->texto));
    }

    public function label(): string
    {
        $parts = array_filter([
            $this->texto === '' ? '' : 'Texto: '.$this->texto,
            $this->situacion === null ? '' : 'Situación: '.$this->situacion->label(),
            $this->anomalia === '' ? '' : 'Anomalía: '.$this->anomalia,
        ]);

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    private static function plano(string $text): string
    {
        return strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }
}
