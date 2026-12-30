<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

/**
 * El presupuesto inicial de inversión de un plan de desarrollo y una
 * vigencia, por unidad ejecutora y dependencia (InversionInicialQuery::reporte()),
 * para el PDF y el Excel.
 */
final readonly class ReporteInversionInicial
{
    /** El tipo de cada fila de filas(). */
    public const string UNIDAD = 'unidad';

    public const string DEPENDENCIA = 'dependencia';

    public const string NIVEL = 'nivel';

    public const string RUBRO = 'rubro';

    public const string TITULO = 'Captura inicial del presupuesto de inversión';

    public const string TIPOS = '2.3 - Inversión';

    /** Cómo se escribe el código de cada nivel, en tramos (ver formato()). */
    private const array TRAMOS = ['programa' => [2, 2], 'producto' => [2, 2, 3], 'indicador' => [2, 2, 3, 2]];

    /**
     * @param  list<string>  $vigenciasGasto  "1 - Vigencia actual"
     * @param  list<array{codigo: string, nombre: string, total: float, dependencias: list<array{
     *     codigo: string, nombre: string, total: float, sectores: array<string, array<string, mixed>>
     * }>}>  $secciones  cada nodo: nivel, codigo, nombre, valor, hijos
     */
    public function __construct(
        public string $pdt,
        public string $vigencia,
        public string $seccion,
        public array $vigenciasGasto,
        public array $secciones,
    ) {
    }

    public function nombreArchivo(string $extension): string
    {
        return 'presupuesto_inicial_inversion.'.$extension;
    }

    public function total(): float
    {
        return array_sum(array_column($this->secciones, 'total'));
    }

    public function vacio(): bool
    {
        return $this->secciones === [];
    }

    /**
     * Las filas del listado en orden: cada unidad ejecutora y dependencia
     * con su total, y el árbol sector > programa > subprograma > producto >
     * indicador con sus rubros.
     *
     * @return list<array{tipo: string, rubro: string, nombre: string, valor: float}>
     */
    public function filas(): array
    {
        $filas = [];
        foreach ($this->secciones as $seccion) {
            $filas[] = ['tipo' => self::UNIDAD, 'rubro' => 'Sección '.$seccion['codigo'], 'nombre' => $seccion['nombre'], 'valor' => $seccion['total']];
            foreach ($seccion['dependencias'] as $dependencia) {
                $filas[] = ['tipo' => self::DEPENDENCIA, 'rubro' => 'Dependencia '.$dependencia['codigo'], 'nombre' => $dependencia['nombre'], 'valor' => $dependencia['total']];
                $this->agregarNodos($filas, $dependencia['sectores']);
            }
        }

        return $filas;
    }

    /**
     * Un código en tramos unidos por punto: 4301005 con [2, 2, 3] es 43.01.005.
     *
     * @param  list<int>  $tramos
     */
    public static function formato(string $codigo, array $tramos): string
    {
        $partes = [];
        $posicion = 0;
        foreach ($tramos as $largo) {
            $partes[] = substr($codigo, $posicion, $largo);
            $posicion += $largo;
        }

        return implode('.', $partes);
    }

    /**
     * @param  list<array{tipo: string, rubro: string, nombre: string, valor: float}>  $filas
     * @param  array<array-key, array<string, mixed>>  $nodos
     */
    private function agregarNodos(array &$filas, array $nodos): void
    {
        foreach ($nodos as $nodo) {
            if ($nodo['nivel'] === 'rubro') {
                $filas[] = ['tipo' => self::RUBRO, 'rubro' => (string) $nodo['codigo'], 'nombre' => (string) $nodo['nombre'], 'valor' => (float) $nodo['valor']];

                continue;
            }
            $codigo = isset(self::TRAMOS[$nodo['nivel']]) ? self::formato((string) $nodo['codigo'], self::TRAMOS[$nodo['nivel']]) : (string) $nodo['codigo'];
            // Lo guardado por producto no trae el tramo del indicador.
            $filas[] = ['tipo' => self::NIVEL, 'rubro' => rtrim($codigo, '.'), 'nombre' => ucfirst((string) $nodo['nivel']).': '.$nodo['nombre'], 'valor' => (float) $nodo['valor']];
            $this->agregarNodos($filas, $nodo['hijos']);
        }
    }
}
