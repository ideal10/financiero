<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametrizacion;

/**
 * Los filtros de Buscar en las pantallas de parametrización (Recaudo Impuestos,
 * Retenciones Pagos, Cuentas Bancarias…): el texto, en cualquier parte del código o del nombre,
 * sin importar mayúsculas ni tildes; la situación; el tipo de anomalía; y los
 * propios de cada pantalla, que son el valor exacto de un dato de la fila. La
 * pantalla los aplica al escribir (listado_parametrizacion.js) y el Excel
 * los repite aquí.
 */
final readonly class FiltroListado
{
    /**
     * @param  array<string, string>  $propios  dato de la fila => el valor que debe tener
     */
    public function __construct(public string $texto = '', public ?Situacion $situacion = null, public string $anomalia = '', public array $propios = [])
    {
    }

    /**
     * @param  array<string, mixed>  $input  texto, situacion (los valores de Situacion o vacío), anomalia (un tipo) y los propios
     * @param  list<string>  $propios  los datos por los que filtra la pantalla, además de los comunes
     */
    public static function fromInput(array $input, array $propios = []): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? mb_substr(trim((string) $input[$key]), 0, 200) : '';

        $propios = array_filter(array_combine($propios, array_map($text, $propios)), static fn (string $value): bool => $value !== '');

        return new self($text('texto'), Situacion::tryFrom($text('situacion')), $text('anomalia'), $propios);
    }

    /**
     * @param  string  $name  donde se busca el texto, además del código
     * @param  list<Anomalia>  $anomalias
     * @param  array<string, mixed>  $row  los datos de la fila, para los filtros propios
     */
    public function matches(string $code, string $name, bool $isActive, array $anomalias, array $row = []): bool
    {
        foreach ($this->propios as $field => $value) {
            if ((string) ($row[$field] ?? '') !== $value) {
                return false;
            }
        }
        if ($this->situacion !== null && Situacion::de($isActive, $anomalias) !== $this->situacion) {
            return false;
        }
        if ($this->anomalia !== '' && ! in_array($this->anomalia, array_map(static fn (Anomalia $anomalia): string => $anomalia->tipo, $anomalias), true)) {
            return false;
        }

        return $this->texto === '' || str_contains(self::plano($code.' '.$name), self::plano($this->texto));
    }

    /**
     * @param  array<string, string>  $propios  rótulo => valor de los filtros propios, como se leen en la pantalla
     */
    public function label(array $propios = []): string
    {
        $parts = array_filter([
            $this->texto === '' ? '' : 'Texto: '.$this->texto,
            $this->situacion === null ? '' : 'Situación: '.$this->situacion->label(),
            $this->anomalia === '' ? '' : 'Anomalía: '.$this->anomalia,
            ...array_map(static fn (string $label, string $value): string => $value === '' ? '' : "{$label}: {$value}", array_keys($propios), $propios),
        ]);

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    private static function plano(string $text): string
    {
        return strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }
}
