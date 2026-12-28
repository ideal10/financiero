<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * Los recursos de un proyecto como los envía el formulario del banco. El
 * servidor calcula el valor vigente con las partes; no usa el que llega. Que
 * la meta y la fuente existan lo revisa BancoProyectosRecorder.
 */
final class NuevosRecursos
{
    public const array MEDIOS_PAGO = ['CSF', 'SSF'];

    /**
     * @param  array<array-key, mixed>  $filas  indicador, meta, fuente, medio_pago, vigencia y RecursosBanco::COLUMNAS
     * @return array<string, array<string, mixed>>  por RecursosBanco::llave(), cada uno con sus partes y su `valor` vigente
     *
     * @throws InvalidProyecto
     */
    public static function fromInput(array $filas): array
    {
        $recursos = [];
        foreach ($filas as $fila) {
            if (! is_array($fila)) {
                throw new InvalidProyecto('Los datos enviados no tienen un formato válido.', 'recursos');
            }
            $texto = static fn (string $campo): string => is_scalar($fila[$campo] ?? null) ? trim((string) $fila[$campo]) : '';
            $recurso = [];
            foreach (['indicador', 'meta', 'fuente', 'medio_pago', 'vigencia'] as $campo) {
                $recurso[$campo] = $texto($campo);
            }
            $nombre = self::describir($recurso);
            if (in_array('', $recurso, true) || ! in_array($recurso['medio_pago'], self::MEDIOS_PAGO, true) || preg_match('/^\d{4}$/', $recurso['vigencia']) !== 1) {
                throw new InvalidProyecto("Está incompleta {$nombre}: necesita año, fuente y medio de pago.", 'recursos');
            }
            $valores = new ValoresEjecucion();
            foreach (RecursosBanco::COLUMNAS as $columna) {
                $valor = str_replace(',', '', $texto($columna));
                if ($valor !== '' && (! is_numeric($valor) || ! is_finite((float) $valor) || (float) $valor < 0)) {
                    throw new InvalidProyecto("Revise los valores de {$nombre}: no pueden ser negativos.", 'recursos');
                }
                $valores = $valores->con($columna, (float) $valor);
            }
            if ($valores->definitivo() < 0) {
                throw new InvalidProyecto("En {$nombre}, las reducciones y los contracréditos suman más que lo que tiene.", 'recursos');
            }
            $llave = RecursosBanco::llave($recurso);
            if (isset($recursos[$llave])) {
                throw new InvalidProyecto("Está repetida {$nombre}. Deje una sola fila con el valor completo.", 'recursos');
            }
            $recursos[$llave] = [...$recurso, ...RecursosBanco::partes($valores), 'valor' => $valores->definitivo()];
        }

        return $recursos;
    }

    /**
     * Para un mensaje: "la fuente 1.2.4 (CSF) de la meta 24.1 en 2026".
     *
     * @param  array<string, mixed>  $recurso
     */
    public static function describir(array $recurso): string
    {
        return "la fuente {$recurso['fuente']} ({$recurso['medio_pago']}) de la meta ".trim((string) $recurso['meta'])." en {$recurso['vigencia']}";
    }
}
