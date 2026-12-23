<?php

declare(strict_types=1);

namespace Modules\Planeacion\InscripcionProyecto;

use DateTimeImmutable;
use Modules\Planeacion\Documentos\CodigoCcpet;

/**
 * Una inscripción de proyecto como se imprime. No está en Firmas pdf: se
 * firma a mano.
 */
final readonly class InscripcionProyecto
{
    private const array ESTADOS = ['viabilizado', 'priorizado', 'desactualizado', 'actualizado', 'no viabilizado'];

    /**
     * @param  list<list<string>>  $recursos  las filas de la tabla de indicadores, sin el valor
     * @param  list<float>  $valores  el valor de cada fila
     */
    public function __construct(
        public string $numero,
        public DateTimeImmutable $fecha,
        public bool $anulada,
        public string $bpin,
        public string $proyecto,
        public string $plan,
        public string $lineas,
        public string $sector,
        public string $programa,
        public string $seccion,
        public string $dependencia,
        public string $responsable,
        public string $presentadoPor,
        public float $valor,
        public bool $inscrito,
        public string $estadoProyecto,
        public string $registro,
        public string $actualizacion,
        public array $recursos,
        public array $valores,
    ) {
    }

    /**
     * @param  array<string, mixed>  $fila  lo que devuelve InscripcionProyectoModel::selectDatos()
     */
    public static function fromRow(array $fila): self
    {
        $texto = static fn (string $campo): string => (string) ($fila[$campo] ?? '');
        $rubros = array_values($fila['rubros'] ?? []);

        return new self(
            $texto('id_certificado'),
            new DateTimeImmutable($texto('fecha')),
            $texto('estado_inscripcion') === 'N',
            $texto('bpin'),
            $texto('objeto'),
            $texto('nombre_plan'),
            $texto('lineas_nombre'),
            $texto('sector').' - '.$texto('nombre_sector'),
            CodigoCcpet::conPuntos($texto('programa')).' - '.$texto('nombre_programa'),
            $texto('seccion').' - '.$texto('nombre_seccion'),
            $texto('dependencia').' - '.$texto('nombre_dependencia'),
            $texto('responsable'),
            $texto('nombre_dependencia') !== '' ? $texto('nombre_dependencia') : $texto('responsable'),
            (float) ($fila['valor_proyecto'] ?? 0),
            (bool) ($fila['inscrito'] ?? false),
            $texto('estado_proyecto'),
            $texto('fecha_registro'),
            $texto('fecha_actualizacion'),
            array_map(static fn (array $rubro): array => [
                CodigoCcpet::conPuntos((string) $rubro['codigo_producto']).' '.$rubro['nombre_producto'],
                CodigoCcpet::conPuntos((string) $rubro['codigo_indicador']).' '.$rubro['nombre_indicador'],
                $rubro['codigo_meta'].' '.$rubro['nombre_meta'],
                $rubro['codigo'].' '.$rubro['nombre'],
                (string) $rubro['medio_pago'],
                (string) ($rubro['actividades'] ?? ''),
            ], $rubros),
            array_map(static fn (array $rubro): float => (float) $rubro['valor'], $rubros),
        );
    }

    public function declaracion(string $entidad): string
    {
        return 'El (La) suscrito(a) '.str_repeat('_', 52).", en calidad de secretario de despacho y/o profesional del banco de programa de proyectos de {$this->responsable} del Municipio {$entidad}\n\n"
            ."El proyecto denominado: {$this->proyecto}, con código BPIN No. {$this->bpin}, presentado por {$this->presentadoPor}, el cual se encuentra debidamente registrado en el banco de programas y proyectos del municipio, "
            .'cumpliendo los requisitos de identificación, diagnóstico, formulación y estructura exigidos por la normativa vigente.';
    }

    /**
     * Si está inscrito y en qué estado va el proyecto; uno fuera de la lista se
     * agrega al final.
     *
     * @return array<string, bool>  nombre => marcado
     */
    public function estados(): array
    {
        $estados = ['inscrito' => $this->inscrito];
        foreach (self::ESTADOS as $estado) {
            $estados[$estado] = $estado === $this->estadoProyecto;
        }
        if ($this->estadoProyecto !== '') {
            $estados[$this->estadoProyecto] = true;
        }

        return $estados;
    }
}
