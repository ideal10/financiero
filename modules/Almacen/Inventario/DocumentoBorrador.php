<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

/**
 * Un documento por registrar, como lo llenó alguien.
 */
final readonly class DocumentoBorrador
{
    /** El ancho de `inventario_documentos.descripcion` y de `soporte`. */
    public const int LARGO_DESCRIPCION = 400;

    public const int LARGO_SOPORTE = 100;

    /** El ancho de `inventario_lineas.referencia`. */
    public const int LARGO_REFERENCIA = 100;

    /**
     * @param  string  $fecha  Y-m-d
     * @param  list<LineaBorrador>  $lineas
     * @param  int|null  $rp  el registro presupuestal de una compra, con su vigencia
     */
    public function __construct(
        public TipoMovimiento $tipo,
        public Control $control,
        public string $fecha,
        public int $bodegaId,
        public string $descripcion,
        public array $lineas,
        public ?int $bodegaDestinoId = null,
        public string $tercero = '',
        public ?int $dependencia = null,
        public string $soporte = '',
        public ?int $rp = null,
        public ?int $rpVigencia = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  tipo, control, fecha, bodega, destino, tercero, dependencia, soporte, rp, rp_vigencia, descripcion y lineas (JSON: articulo, cantidad, costo, referencia, capa, centro, cuenta)
     *
     * @throws InvalidInventario con el primer campo que falla
     */
    public static function fromInput(array $input, Lado $lado): self
    {
        $texto = self::lector($input);
        $tipo = TipoMovimiento::tryFrom($texto('tipo'));
        if ($tipo === null || ! in_array($tipo, $lado->tiposManuales(), true)) {
            throw new InvalidInventario('Escoja el tipo de documento.');
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto('fecha'), $partes) !== 1 || ! checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
            throw new InvalidInventario('Escriba la fecha.');
        }

        $filas = json_decode($texto('lineas'), true);
        $lineas = [];
        foreach (is_array($filas) ? array_values($filas) : [] as $indice => $fila) {
            $lineas[] = self::linea(is_array($fila) ? $fila : [], $tipo, $indice + 1);
        }

        $conRp = $tipo === TipoMovimiento::Compra && $texto('rp') !== '';

        return new self(
            $tipo,
            Control::tryFrom($texto('control')) ?? throw new InvalidInventario('Escoja si es contable o de control administrativo.'),
            $texto('fecha'),
            (int) $texto('bodega'),
            $texto('descripcion'),
            $lineas,
            $tipo === TipoMovimiento::Traslado ? ((int) $texto('destino') ?: null) : null,
            $tipo->pideTercero() ? $texto('tercero') : '',
            $tipo->pideDependencia() ? ((int) $texto('dependencia') ?: null) : null,
            $texto('soporte'),
            $conRp ? (int) $texto('rp') : null,
            $conRp ? (int) $texto('rp_vigencia') : null,
        );
    }

    /**
     * @param  array<string, mixed>  $fila
     */
    private static function linea(array $fila, TipoMovimiento $tipo, int $numero): LineaBorrador
    {
        $texto = self::lector($fila);
        $cantidad = Decimales::leer($texto('cantidad'), Decimales::CANTIDAD)
            ?? throw new InvalidInventario("Línea {$numero}: la cantidad admite hasta cuatro decimales.");
        $costo = null;
        if ($tipo->isEntrada()) {
            $costo = Decimales::leer($texto('costo'), Decimales::VALOR) ?? throw new InvalidInventario("Línea {$numero}: escriba el valor total, con hasta dos decimales.");
        }

        return new LineaBorrador((int) $texto('articulo'), $cantidad, $costo, $texto('referencia'), (int) $texto('capa') ?: null, $texto('centro'), $texto('cuenta'));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return callable(string): string
     */
    private static function lector(array $input): callable
    {
        return static fn (string $campo): string => is_scalar($input[$campo] ?? null) ? trim((string) $input[$campo]) : '';
    }
}
