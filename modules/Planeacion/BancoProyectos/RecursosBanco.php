<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use Illuminate\Database\Connection;
use Modules\Planeacion\Documentos\Renglon;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoRepository;
use Modules\Planeacion\ModificacionProyecto\NuevaModificacionProyecto;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;

/**
 * De qué se compone el valor de cada recurso del banco: el inicial, las
 * adiciones, las reducciones y los traslados (crédito si recibe,
 * contracrédito si entrega). `valor` es siempre el vigente, el resultado de
 * los cinco: es el que leen la solicitud y los reportes.
 *
 * Las modificaciones al proyecto lo mueven al guardarse, sin esperar a que el
 * acto se finalice, igual que el disponible para solicitar.
 */
final readonly class RecursosBanco
{
    public const array COLUMNAS = ['inicial', 'adicion', 'reduccion', 'credito', 'contracredito'];

    private const string TABLA = 'plan_banco_proyectos_det';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Lleva al banco los rubros de una modificación. Se llama dentro de la
     * transacción que los guarda.
     *
     * @param  list<LineaModificacion>  $lineas
     * @param  int  $signo  1 para aplicarlos, -1 para quitar los que tenía
     * @return int  los que no se aplicaron porque su recurso no está en el banco
     */
    public function aplicar(TipoModificacion $tipo, array $lineas, string $vigencia, int $signo = 1): int
    {
        $faltan = 0;
        foreach ($lineas as $linea) {
            $fila = self::recursoDe($linea, $this->filas($linea->bpin, $linea->dependencia, $vigencia));
            if ($fila === null) {
                $faltan++;

                continue;
            }
            $this->guardar((int) $fila->id, self::valores($fila)->con(self::columna($tipo, $linea->tipo), $signo * $linea->valor));
        }

        return $faltan;
    }

    public function guardar(int $recurso, ValoresEjecucion $valores): void
    {
        $this->db->table(self::TABLA)->where('id', $recurso)->update([...self::partes($valores), 'valor' => $valores->definitivo()]);
    }

    /**
     * Los rubros de las modificaciones sin anular que mueven los recursos de un proyecto.
     *
     * @return list<array{tipo: int, acto: int, nombre: string, columna: string, valor: float, llave: string, indicador: string, meta: string, fuente: string, medio_pago: string, vigencia: string}>
     */
    public function modificaciones(int $proyecto): array
    {
        $banco = $this->db->table('plan_banco_proyectos')->where('id', $proyecto)->first(['bpin', 'dependencia']);
        if ($banco === null) {
            return [];
        }
        $repository = new ModificacionProyectoRepository($this->db);
        $modificaciones = [];
        foreach (TipoModificacion::cases() as $tipo) {
            $actos = $this->db->table('plan_acuerdos as a')->where('a.estado', '!=', ActoModificable::ANULADO)
                ->whereIn('a.id_acuerdo', $this->db->table($tipo->tablaPlaneacion())->where('bpim', $banco->bpin)->where('seccion_presupuestal', $banco->dependencia)->select('id_acuerdo'))
                ->orderBy('a.id_acuerdo')->get(['a.id_acuerdo', 'a.consecutivo', 'a.vigencia']);
            foreach ($actos as $acto) {
                $filas = $this->filas((string) $banco->bpin, (string) $banco->dependencia, (string) $acto->vigencia);
                foreach ($repository->lineas($tipo, (int) $acto->id_acuerdo) as $linea) {
                    $fila = $linea->bpin === (string) $banco->bpin && $linea->dependencia === (string) $banco->dependencia ? self::recursoDe($linea, $filas) : null;
                    if ($fila === null || (int) $fila->banco_proyecto_id !== $proyecto) {
                        continue;
                    }
                    $modificaciones[] = [
                        'tipo' => $tipo->value,
                        'acto' => (int) $acto->id_acuerdo,
                        'nombre' => "Acto {$acto->consecutivo} de {$acto->vigencia}",
                        'columna' => self::columna($tipo, $linea->tipo),
                        'valor' => $linea->valor,
                        'llave' => self::llave((array) $fila),
                        'indicador' => trim((string) $fila->indicador),
                        'meta' => trim((string) $fila->meta),
                        'fuente' => trim((string) $fila->fuente),
                        'medio_pago' => (string) $fila->medio_pago,
                        'vigencia' => (string) $fila->vigencia,
                    ];
                }
            }
        }

        return $modificaciones;
    }

    /**
     * Cambia si cambian los recursos del proyecto: la pantalla la devuelve al
     * guardar, para no borrar una modificación hecha mientras se editaba.
     */
    public function huella(int $proyecto): string
    {
        $recursos = $this->db->table(self::TABLA)->where('banco_proyecto_id', $proyecto)->get()
            ->map(static fn (\stdClass $fila): string => self::llave((array) $fila).'|'.implode('|', array_map(static fn (float $valor): string => number_format($valor, 2, '.', ''), self::partes(self::valores($fila)))))
            ->sort()->implode("\n");

        return hash('sha256', $recursos);
    }

    /**
     * Si lo editado se puede guardar encima de lo que hay.
     *
     * @param  list<array<string, mixed>>  $recursos  los de NuevosRecursos::fromInput()
     *
     * @throws InvalidProyecto
     */
    public function revisar(int $proyecto, string $bpin, string $dependencia, array $recursos, string $huella): void
    {
        if (! hash_equals($this->huella($proyecto), $huella)) {
            throw new InvalidProyecto('Los valores del proyecto cambiaron mientras lo editaba, por una modificación o por otro usuario. Vuelva a abrirlo y repita sus cambios.');
        }
        $modificaciones = $this->modificaciones($proyecto);
        if ($modificaciones === []) {
            return;
        }
        $actual = $this->db->table('plan_banco_proyectos')->where('id', $proyecto)->first(['bpin', 'dependencia']);
        if (trim((string) $actual?->bpin) !== trim($bpin) || trim((string) $actual?->dependencia) !== trim($dependencia)) {
            throw new InvalidProyecto("No se puede cambiar el BPIN ni la dependencia: el {$modificaciones[0]['nombre']} modifica este proyecto.");
        }
        $quedan = array_map(static fn (array $recurso): string => self::llave(['meta' => $recurso['codigo_meta'], 'fuente' => $recurso['codigo']] + $recurso), $recursos);
        foreach ($modificaciones as $modificacion) {
            if (! in_array($modificacion['llave'], $quedan, true)) {
                throw new InvalidProyecto("No se puede quitar ni cambiar la fuente {$modificacion['fuente']} ({$modificacion['medio_pago']}) de la meta {$modificacion['meta']} en {$modificacion['vigencia']}: la modifica el {$modificacion['nombre']}. Quítela primero en Modificación al proyecto.");
            }
        }
    }

    public static function valores(\stdClass $fila): ValoresEjecucion
    {
        return new ValoresEjecucion((float) $fila->inicial, (float) $fila->adicion, (float) $fila->reduccion, (float) $fila->credito, (float) $fila->contracredito);
    }

    /**
     * @return array<string, float>  por COLUMNAS
     */
    public static function partes(ValoresEjecucion $valores): array
    {
        return array_intersect_key($valores->toArray(), array_flip(self::COLUMNAS));
    }

    public static function columna(TipoModificacion $tipo, string $lado): string
    {
        return match ($tipo) {
            TipoModificacion::Adicion => 'adicion',
            TipoModificacion::Reduccion => 'reduccion',
            TipoModificacion::Traslado => $lado === LineaModificacion::CONTRACREDITO ? 'contracredito' : 'credito',
        };
    }

    /**
     * El recurso de un rubro. Los rubros que la pantalla anterior guardó sin
     * meta van al recurso de su fuente, si hay uno solo.
     *
     * @param  list<\stdClass>  $filas
     */
    public static function recursoDe(LineaModificacion $linea, array $filas): ?\stdClass
    {
        if ($linea->vigenciaGasto !== NuevaModificacionProyecto::VIGENCIA_GASTO) {
            return null;
        }
        $rubro = Renglon::llaveRubro($linea->indicador, $linea->meta, $linea->fuente, $linea->medioPago);
        $sinMeta = $rubro === Renglon::sinMeta($rubro);
        $suyas = array_values(array_filter($filas, static function (\stdClass $fila) use ($rubro, $sinMeta): bool {
            $otro = Renglon::llaveRubro((string) $fila->indicador, (string) $fila->meta, (string) $fila->fuente, (string) $fila->medio_pago);

            return ($sinMeta ? Renglon::sinMeta($otro) : $otro) === $rubro;
        }));

        return $sinMeta && count($suyas) > 1 ? null : $suyas[0] ?? null;
    }

    /**
     * Los recursos de un BPIN y dependencia en los proyectos sin anular.
     *
     * @return list<\stdClass>
     */
    private function filas(string $bpin, string $dependencia, string $vigencia): array
    {
        return array_values($this->db->table(self::TABLA.' as d')->join('plan_banco_proyectos as b', 'b.id', '=', 'd.banco_proyecto_id')
            ->where('b.bpin', $bpin)->where('b.dependencia', $dependencia)->where('b.estado', 'S')->where('d.vigencia', $vigencia)
            ->orderBy('d.id')->lockForUpdate()->get(['d.*'])->all());
    }

    /**
     * @param  array<string, mixed>  $recurso
     */
    private static function llave(array $recurso): string
    {
        return $recurso['vigencia'].'|'.Renglon::llaveRubro((string) $recurso['indicador'], (string) $recurso['meta'], (string) $recurso['fuente'], (string) $recurso['medio_pago']);
    }
}
