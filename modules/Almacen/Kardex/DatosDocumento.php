<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

/**
 * Lo que se llena al crear un documento. Aquí solo se revisa lo que no
 * necesita la base; el resto lo revisa DocumentoRecorder.
 */
final readonly class DatosDocumento
{
    public const array FLUJOS = ['contable' => 'Contable', 'no_contable' => 'No contable'];

    /**
     * @param  string  $tercero  el documento; '' si no tiene
     * @param  string  $soporteFecha  Y-m-d o ''
     * @param  string  $llave  la del formulario
     * @param  list<LineaDocumento>  $lineas
     */
    public function __construct(
        public int $tipo,
        public string $fecha,
        public string $llave,
        public array $lineas,
        public string $flujo = 'contable',
        public string $tercero = '',
        public string $soporte = '',
        public string $soporteFecha = '',
        public string $observacion = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidKardex
     */
    public static function fromInput(array $input): self
    {
        $read = new Input($input);
        $lineas = array_map(LineaDocumento::fromInput(...), $read->rows('lineas'));

        return new self(
            $read->id('tipo') ?? throw new InvalidKardex('Escoja el tipo de documento.'),
            $read->date('fecha') ?: throw new InvalidKardex('Escriba la fecha.'),
            self::llave($read),
            $lineas !== [] ? $lineas : throw new InvalidKardex('Agregue al menos un artículo.'),
            $read->text('flujo') === 'no_contable' ? 'no_contable' : 'contable',
            $read->text('tercero', 50),
            $read->text('soporte', 50),
            $read->date('soporte_fecha'),
            $read->text('observacion'),
        );
    }

    /**
     * @throws InvalidKardex
     */
    public static function llave(Input $read): string
    {
        return preg_match('/^[0-9a-f]{32}$/', $read->text('llave')) === 1 ? $read->text('llave') : throw new InvalidKardex('Abra de nuevo la pantalla e intente otra vez.');
    }
}
