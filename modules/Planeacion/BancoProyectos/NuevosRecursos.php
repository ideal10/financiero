<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * Los recursos de un proyecto como los envía el formulario del banco. El
 * servidor calcula el valor vigente con las partes; no usa el que llega.
 */
final class NuevosRecursos
{
    /**
     * @param  array<array-key, mixed>  $rubros
     * @return list<array<string, mixed>>  cada uno con sus partes (RecursosBanco::COLUMNAS) y su `valor` vigente
     *
     * @throws InvalidProyecto
     */
    public static function fromInput(array $rubros): array
    {
        $recursos = [];
        foreach ($rubros as $rubro) {
            if (! is_array($rubro)) {
                throw new InvalidProyecto('Los datos enviados no tienen un formato válido.');
            }
            $texto = static fn (string $campo): string => is_scalar($rubro[$campo] ?? null) ? (string) $rubro[$campo] : '';
            $nombre = "la fuente {$texto('codigo')} ({$texto('medio_pago')}) de la meta ".trim($texto('codigo_meta')).' en '.$texto('vigencia');
            $valores = new ValoresEjecucion();
            foreach (RecursosBanco::COLUMNAS as $columna) {
                $valor = str_replace(',', '', trim($texto($columna)));
                if ($valor !== '' && (! is_numeric($valor) || (float) $valor < 0)) {
                    throw new InvalidProyecto("Revise los valores de {$nombre}: no pueden ser negativos.");
                }
                $valores = $valores->con($columna, (float) $valor);
            }
            if ($valores->definitivo() < 0) {
                throw new InvalidProyecto("En {$nombre}, las reducciones y los contracréditos suman más que lo que tiene.");
            }
            $recursos[] = [
                'indicador' => $texto('indicador'), 'codigo_meta' => $texto('codigo_meta'), 'codigo' => $texto('codigo'),
                'medio_pago' => $texto('medio_pago'), 'vigencia' => $texto('vigencia'),
                ...RecursosBanco::partes($valores), 'valor' => $valores->definitivo(),
            ];
        }

        return $recursos;
    }
}
