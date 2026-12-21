<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use DateTimeImmutable;

/**
 * Los atributos CUIPO de una cuenta de ingresos y una fuente en la
 * dependencia (`ccpet_destinoespecifico`): si es de destinación específica y
 * la norma que la da, el detalle sectorial, la política pública y el tercero
 * oficial (CUIN). Son de la cuenta, la fuente y la dependencia, no de la
 * vigencia ni de la situación de fondos: los lee el reporte CUIPO de
 * ingresos.
 */
final readonly class AtributosIngreso
{
    /** La fecha de norma vacía, como la guardaba la legacy y la espera el reporte CUIPO. */
    public const string FECHA_VACIA = '0000-00-00';

    /**
     * La política pública por defecto de la legacy: no está en
     * `ccpet_politicapublica` (allí "No aplica" es 1000) y es la de casi
     * todas las filas guardadas, así que se acepta como "sin definir".
     */
    public const string SIN_POLITICA = '1';

    public function __construct(
        public bool $destinacionEspecifica = false,
        public string $tipoNorma = '',
        public string $numeroNorma = '',
        public string $fechaNorma = '',
        public string $detalleSectorial = '0',
        public string $politicaPublica = self::SIN_POLITICA,
        public int $idEntidad = 0,
    ) {
    }

    /**
     * @param  object{destinacion_especifica: string, tiponorma: string, numeronorma: string, fechanorma: ?string, detalle_sectorial: string, politica_publica: string, id_entidad: int|string}  $row
     */
    public static function fromRow(object $row): self
    {
        $fecha = (string) ($row->fechanorma ?? '');

        return new self(
            (string) $row->destinacion_especifica === 'S',
            (string) $row->tiponorma,
            (string) $row->numeronorma,
            $fecha === self::FECHA_VACIA ? '' : $fecha,
            (string) $row->detalle_sectorial === '' ? '0' : (string) $row->detalle_sectorial,
            (string) $row->politica_publica === '' ? self::SIN_POLITICA : (string) $row->politica_publica,
            (int) $row->id_entidad,
        );
    }

    /**
     * Los atributos como los envía la pantalla. Sin destinación específica
     * la norma queda vacía.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, list<string>>  $errores  donde se agregan los mensajes por campo
     */
    public static function fromInput(array $input, array &$errores): self
    {
        $text = fn (string $key, int $length): string => mb_substr(trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : ''), 0, $length);
        $destinacion = $text('destinacion_especifica', 1) === 'S';
        $tipoNorma = $destinacion ? $text('tipo_norma', 10) : '';
        $numeroNorma = $destinacion ? $text('numero_norma', 500) : '';
        $fechaNorma = $destinacion ? $text('fecha_norma', 10) : '';
        $idEntidad = $text('id_entidad', 11);

        if ($destinacion) {
            if ($tipoNorma === '' || $tipoNorma === '0') {
                $errores['tipo_norma'] = ['Seleccione el tipo de norma de la destinación específica.'];
            }
            if ($numeroNorma === '') {
                $errores['numero_norma'] = ['Escriba el número de la norma.'];
            }
            $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaNorma);
            if ($fecha === false || $fecha->format('Y-m-d') !== $fechaNorma) {
                $errores['fecha_norma'] = ['Escriba la fecha de la norma.'];
            }
        }
        $detalleSectorial = $text('detalle_sectorial', 2);
        if ($detalleSectorial === '') {
            $errores['detalle_sectorial'] = ['Seleccione el detalle sectorial.'];
        }
        $politicaPublica = $text('politica_publica', 4);
        if ($politicaPublica === '') {
            $errores['politica_publica'] = ['Seleccione la política pública.'];
        }
        if ($idEntidad !== '' && preg_match('/^\d+$/', $idEntidad) !== 1) {
            $errores['id_entidad'] = ['El tercero oficial no es válido.'];
        }

        return new self($destinacion, $tipoNorma, $numeroNorma, $fechaNorma, $detalleSectorial, $politicaPublica, (int) $idEntidad);
    }

    /**
     * La fila de `ccpet_destinoespecifico` sin la cuenta, la fuente ni la sección.
     *
     * @return array{destinacion_especifica: string, tiponorma: string, numeronorma: string, fechanorma: string, detalle_sectorial: string, politica_publica: string, id_entidad: int}
     */
    public function toRow(): array
    {
        return [
            'destinacion_especifica' => $this->destinacionEspecifica ? 'S' : 'N',
            'tiponorma' => $this->tipoNorma,
            'numeronorma' => $this->numeroNorma,
            'fechanorma' => $this->fechaNorma === '' ? self::FECHA_VACIA : $this->fechaNorma,
            'detalle_sectorial' => $this->detalleSectorial,
            'politica_publica' => $this->politicaPublica,
            'id_entidad' => $this->idEntidad,
        ];
    }

    /**
     * @return array{destinacion_especifica: string, tipo_norma: string, numero_norma: string, fecha_norma: string, detalle_sectorial: string, politica_publica: string, id_entidad: int}
     */
    public function toArray(): array
    {
        return [
            'destinacion_especifica' => $this->destinacionEspecifica ? 'S' : 'N',
            'tipo_norma' => $this->tipoNorma,
            'numero_norma' => $this->numeroNorma,
            'fecha_norma' => $this->fechaNorma,
            'detalle_sectorial' => $this->detalleSectorial,
            'politica_publica' => $this->politicaPublica,
            'id_entidad' => $this->idEntidad,
        ];
    }
}
