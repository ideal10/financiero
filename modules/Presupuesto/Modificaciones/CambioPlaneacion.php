<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * Un rubro que Planeación cambió y que en la modificación de presupuesto
 * sigue como estaba.
 */
final readonly class CambioPlaneacion
{
    /** Planeación lo agregó y la modificación no lo tiene. */
    public const string NUEVO = 'nuevo';

    /** Tiene otro valor en Planeación. */
    public const string VALOR = 'valor';

    /** Planeación lo quitó y la modificación lo tiene. */
    public const string QUITADO = 'quitado';

    /**
     * @param  LineaModificacion  $linea  como está en Planeación; si lo quitó, como está en la modificación
     * @param  float  $valorActual  el que tiene en la modificación
     * @param  float  $valorPlaneacion  el que tiene ahora en Planeación
     */
    private function __construct(public string $cambio, public LineaModificacion $linea, public float $valorActual, public float $valorPlaneacion)
    {
    }

    /**
     * Lo que Planeación cambió desde la última revisión y todavía no está en
     * las líneas de la modificación. Lo que presupuesto cambió por su cuenta
     * no cuenta: si Planeación sigue igual, no hay aviso.
     *
     * Sin revisión guardada (un enlace anterior a esta opción) no se sabe qué
     * cambió: se comparan las líneas con Planeación, y no se dice qué quitó,
     * porque el rubro pudo ser de presupuesto. Ahí un rubro que ya está en
     * otra sección o del otro lado no cuenta como nuevo, como en
     * ModificacionDetalleQuery::faltantesDePlaneacion().
     *
     * @param  list<LineaModificacion>  $planeacion  las de ahora
     * @param  list<LineaModificacion>  $lineas  las de la modificación
     * @return list<self>
     */
    public static function pendientes(?RevisionPlaneacion $revision, array $planeacion, array $lineas): array
    {
        $enLista = $rubros = [];
        foreach ($lineas as $linea) {
            $enLista[$linea->llave()] = $linea;
            $rubros[$linea->llaveRubro()] = true;
        }
        $ahora = RevisionPlaneacion::de($planeacion)->valores;

        $cambios = $vistas = [];
        foreach ($planeacion as $linea) {
            $llave = $linea->llave();
            $valor = $ahora[$llave];
            $antes = $revision?->valores[$llave] ?? null;
            if (isset($vistas[$llave]) || $antes === $valor) {
                continue;
            }
            $vistas[$llave] = true;
            $actual = $enLista[$llave] ?? null;
            if ($actual !== null) {
                if ($actual->valor !== $valor) {
                    $cambios[] = new self(self::VALOR, $linea->conValor($valor), $actual->valor, $valor);
                }
            } elseif ($antes === null && ($revision !== null || ! isset($rubros[$linea->llaveRubro()]))) {
                $cambios[] = new self(self::NUEVO, $linea->conValor($valor), 0.0, $valor);
            }
        }
        foreach (array_keys($revision->valores ?? []) as $llave) {
            if (! isset($ahora[$llave]) && isset($enLista[$llave])) {
                $cambios[] = new self(self::QUITADO, $enLista[$llave], $enLista[$llave]->valor, 0.0);
            }
        }

        return $cambios;
    }

    /**
     * @return array{cambio: string, linea: array<string, mixed>, valor_actual: float, valor_planeacion: float}
     */
    public function toArray(): array
    {
        return ['cambio' => $this->cambio, 'linea' => $this->linea->toArray(), 'valor_actual' => $this->valorActual, 'valor_planeacion' => $this->valorPlaneacion];
    }
}
