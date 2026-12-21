<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * Un rubro del detalle de una modificación: en qué sección de la red se
 * guarda, sus clasificadores, de qué lado va (ingreso o gasto en adiciones y
 * reducciones, crédito o contracrédito en traslados) y su valor. Los nombres
 * son solo para mostrar; los arma CatalogoRubros.
 */
final readonly class LineaModificacion
{
    public const string INGRESO = 'I';

    public const string GASTO = 'G';

    public const string CREDITO = 'C';

    public const string CONTRACREDITO = 'R';

    /** Los tipos de línea válidos para cada modificación. */
    public const array TIPOS = [
        TipoModificacion::Adicion->value => [self::INGRESO, self::GASTO],
        TipoModificacion::Reduccion->value => [self::INGRESO, self::GASTO],
        TipoModificacion::Traslado->value => [self::CREDITO, self::CONTRACREDITO],
    ];

    /**
     * @param  array<string, string>  $nombres  rubro, nombre_rubro, nombre_cuenta, nombre_fuente, nombre_seccion,
     *                                          nombre_dependencia, nombre_vigencia, nombre_bpin, nombre_indicador, nombre_meta
     */
    public function __construct(
        public string $seccion,
        public string $tipo,
        public string $tipoGasto,
        public string $dependencia,
        public string $vigenciaGasto,
        public string $medioPago,
        public string $cuenta,
        public string $fuente,
        public string $bpin,
        public string $indicador,
        public string $meta,
        public float $valor,
        public array $nombres = [],
    ) {
    }

    /**
     * Una línea como la envía la pantalla (`detalle[n][...]`). No valida:
     * eso lo hace NuevaModificacion.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');
        $value = str_replace(',', '', $text('valor'));

        return new self(
            $text('seccion'),
            strtoupper($text('tipo')),
            $text('tipo_gasto'),
            $text('dependencia'),
            $text('vigencia_gasto'),
            strtoupper($text('medio_pago')),
            $text('cuenta'),
            $text('fuente'),
            $text('bpin'),
            $text('indicador'),
            $text('meta'),
            is_numeric($value) ? round((float) $value, 2) : -1.0,
        );
    }

    /** Si va del lado del ingreso o del crédito. */
    public function esCredito(): bool
    {
        return $this->tipo === self::INGRESO || $this->tipo === self::CREDITO;
    }

    public function credito(): float
    {
        return $this->esCredito() ? $this->valor : 0.0;
    }

    public function contracredito(): float
    {
        return $this->esCredito() ? 0.0 : $this->valor;
    }

    /** Si es un rubro de inversión (proyecto BPIN con indicador). */
    public function esInversion(): bool
    {
        return $this->bpin !== '' && $this->indicador !== '';
    }

    /**
     * Identifica el rubro dentro de una modificación: dos líneas con la misma
     * llave son el mismo rubro.
     */
    public function llave(): string
    {
        return implode('|', [$this->seccion, $this->tipo, $this->llaveRubro()]);
    }

    /**
     * Los clasificadores con los que la pantalla legacy comparaba una línea
     * de Planeación con las del acto: sin sección ni tipo.
     */
    public function llaveRubro(): string
    {
        return implode('|', [$this->dependencia, $this->vigenciaGasto, $this->medioPago, $this->fuente, $this->bpin, $this->indicador, $this->meta, $this->cuenta]);
    }

    public function conValor(float $valor): self
    {
        return new self(
            $this->seccion,
            $this->tipo,
            $this->tipoGasto,
            $this->dependencia,
            $this->vigenciaGasto,
            $this->medioPago,
            $this->cuenta,
            $this->fuente,
            $this->bpin,
            $this->indicador,
            $this->meta,
            $valor,
            $this->nombres,
        );
    }

    /**
     * @param  array<string, string>  $nombres
     */
    public function conNombres(array $nombres): self
    {
        return new self(
            $this->seccion,
            $this->tipo,
            $this->tipoGasto,
            $this->dependencia,
            $this->vigenciaGasto,
            $this->medioPago,
            $this->cuenta,
            $this->fuente,
            $this->bpin,
            $this->indicador,
            $this->meta,
            $this->valor,
            $nombres,
        );
    }

    public function nombre(string $clave): string
    {
        return $this->nombres[$clave] ?? '';
    }

    /**
     * La línea como la usa la vista.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'seccion' => $this->seccion,
            'tipo' => $this->tipo,
            'tipo_gasto' => $this->tipoGasto,
            'dependencia' => $this->dependencia,
            'vigencia_gasto' => $this->vigenciaGasto,
            'medio_pago' => $this->medioPago,
            'cuenta' => $this->cuenta,
            'fuente' => $this->fuente,
            'bpin' => $this->bpin,
            'indicador' => $this->indicador,
            'meta' => $this->meta,
            'valor' => $this->valor,
            ...$this->nombres,
        ];
    }
}
