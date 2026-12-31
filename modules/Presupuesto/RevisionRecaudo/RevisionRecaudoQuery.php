<?php

declare(strict_types=1);

namespace Modules\Presupuesto\RevisionRecaudo;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Modules\Presupuesto\AuxiliarPresupuestal\TercerosAuxiliar;
use Modules\Tesoreria\DeclaracionRetenciones\DocumentoOrigen;

/**
 * Lee los recaudos activos de tesorería de un periodo y lo que cada uno suma en
 * el presupuesto de ingresos.
 *
 * Parte de tesorería: un documento que no llegó al presupuesto también sale. Lo
 * del presupuesto se suma como en la ejecución de ingresos: sin las líneas sin
 * cuenta y solo las de la vigencia del periodo.
 *
 * Una tabla que la entidad no tiene no se revisa. Un origen que no se pudo leer
 * se dice, para que no parezca que está bien.
 */
final readonly class RevisionRecaudoQuery
{
    public function __construct(private Connection $db)
    {
    }

    public function revision(FiltrosRevision $filtros): RevisionRecaudo
    {
        $tablas = [];
        foreach ($this->db->select('SHOW TABLES') as $fila) {
            $tablas[(string) array_values((array) $fila)[0]] = true;
        }
        $conceptos = new ConceptosSinRubro($this->db);

        $documentos = [];
        $noLeidos = [];
        foreach (OrigenRecaudo::CABECERAS as $cabecera => $origen) {
            $lecturas = array_values(array_filter(OrigenRecaudo::lecturas($cabecera), static fn (array $lectura): bool => isset($tablas[$lectura['linea']])));
            if (! isset($tablas[$cabecera]) || $lecturas === []) {
                continue;
            }
            try {
                $documentos[$cabecera] = $this->documentos($filtros, $origen, $lecturas, $conceptos, $tablas);
            } catch (QueryException $error) {
                error_log(RevisionRecaudo::TITULO.": no se pudo leer {$cabecera}: ".$error->getMessage());
                $noLeidos[] = $origen['nombre'];
            }
        }
        if (isset($tablas[OrigenRecaudo::POR_CLASIFICAR])) {
            $documentos[OrigenRecaudo::POR_CLASIFICAR] = $this->porClasificar($filtros);
        }

        return new RevisionRecaudo($filtros, $this->revisar($documentos), $noLeidos);
    }

    /**
     * @param  array{nombre: string, valor: string, conceptos?: string, condicion?: string}  $origen
     * @param  non-empty-list<array<string, mixed>>  $lecturas  filas de AuxiliarIngresosQuery::RECAUDOS
     * @param  array<string, true>  $tablas
     * @return list<array<string, mixed>>
     */
    private function documentos(FiltrosRevision $filtros, array $origen, array $lecturas, ConceptosSinRubro $conceptos, array $tablas): array
    {
        $lectura = $lecturas[0];
        // El número del documento en su cabecera: el lado izquierdo de la unión con sus líneas.
        $numero = trim(explode('=', $lectura['union'], 2)[0]);
        $uniones = array_filter($lectura['uniones'] ?? [], static fn (string $union): bool => isset($tablas[explode(' ', $union, 2)[0]]));
        $faltanUniones = count($uniones) < count($lectura['uniones'] ?? []);
        $tercero = $faltanUniones ? "''" : $lectura['tercero_texto'] ?? $lectura['tercero'] ?? "''";
        $objeto = $faltanUniones ? "''" : $lectura['objeto'] ?? "''";

        $query = $this->db->table($lectura['cabecera'].' as C')->whereBetween($lectura['fecha'], [$filtros->fechaInicial, $filtros->fechaFinal]);
        foreach ($faltanUniones ? [] : $uniones as $union) {
            [$tabla, $condicion] = explode(' ON ', $union, 2);
            $query->leftJoin($this->db->raw($tabla), static fn ($join) => $join->whereRaw($condicion));
        }
        foreach ($lectura['condiciones'] as $condicion) {
            // Las de las líneas (`D`) y la de la vigencia son del presupuesto.
            if (! str_contains($condicion, 'D.') && ! str_contains($condicion, ':vigencias')) {
                $query->whereRaw($condicion);
            }
        }
        if (isset($origen['condicion'])) {
            $query->whereRaw($origen['condicion']);
        }
        $filas = $query->groupBy($this->db->raw($numero))->orderByRaw("MIN({$lectura['fecha']}), {$numero}")
            ->selectRaw("{$numero} AS numero, MIN({$lectura['fecha']}) AS fecha, MIN({$tercero}) AS tercero, MIN({$objeto}) AS objeto, MIN({$origen['valor']}) AS valor")
            ->get()->all();

        $presupuesto = [];
        foreach ($lecturas as $una) {
            foreach ($this->presupuesto($filtros, $una, $numero)->get() as $fila) {
                $presupuesto[(string) $fila->numero][] = $fila;
            }
        }
        $filas = array_values(array_filter($filas, static fn (object $fila): bool => abs((float) $fila->valor) > 0 || isset($presupuesto[(string) $fila->numero])));
        $sinRubro = isset($origen['conceptos']) ? $conceptos->de($origen['conceptos'], array_map(static fn (object $fila): string => (string) $fila->numero, $filas)) : [];

        return array_map(static function (object $fila) use ($lectura, $presupuesto, $sinRubro): array {
            $id = (string) $fila->numero;

            return [
                'numero' => $id,
                'fecha' => (string) $fila->fecha,
                'tercero' => trim((string) $fila->tercero),
                'es_nombre' => isset($lectura['tercero_texto']),
                'objeto' => trim((string) $fila->objeto),
                'tesoreria' => round((float) $fila->valor, 2),
                'presupuesto' => round(array_sum(array_map(static fn (object $p): float => (float) $p->valor, $presupuesto[$id] ?? [])), 2),
                'otra_vigencia' => round(array_sum(array_map(static fn (object $p): float => (float) $p->otra_vigencia, $presupuesto[$id] ?? [])), 2),
                'sin_rubro' => $sinRubro[$id] ?? ['terceros' => 0.0, 'propios' => 0.0, 'conceptos' => []],
                'enlace' => isset($lectura['enlace']) ? str_replace('{id}', rawurlencode($id), $lectura['enlace']) : '',
            ];
        }, $filas);
    }

    /**
     * Lo que cada documento suma en el presupuesto, con las condiciones de la
     * ejecución de ingresos.
     *
     * @param  array<string, mixed>  $lectura
     */
    private function presupuesto(FiltrosRevision $filtros, array $lectura, string $numero): Builder
    {
        $vigencias = $filtros->vigencias();
        $marcas = implode(', ', array_fill(0, count($vigencias), '?'));
        $enVigencia = $lectura['vigencia'] ? "D.vigencia IN ({$marcas})" : '1 = 1';
        $cuenta = $lectura['cuenta'] ?? 'D.cuenta';
        $query = $this->db->table($lectura['linea'].' as D')
            ->join($lectura['cabecera'].' as C', static fn ($join) => $join->whereRaw($lectura['union']))
            ->whereBetween($lectura['fecha'], [$filtros->fechaInicial, $filtros->fechaFinal])
            ->whereRaw("COALESCE({$cuenta}, '') <> ''");
        foreach ($lectura['condiciones'] as $condicion) {
            if (! str_contains($condicion, ':vigencias')) {
                $query->whereRaw($condicion);
            }
        }

        return $query->groupBy($this->db->raw($numero))->selectRaw(
            "{$numero} AS numero, SUM(IF({$enVigencia}, D.valor, 0)) AS valor, SUM(IF({$enVigencia}, 0, D.valor)) AS otra_vigencia",
            $lectura['vigencia'] ? [...$vigencias, ...$vigencias] : [],
        );
    }

    /**
     * Lo consignado que sigue sin identificar. Al identificarlo se hace su
     * recaudo, que se revisa con los demás.
     *
     * @return list<array<string, mixed>>
     */
    private function porClasificar(FiltrosRevision $filtros): array
    {
        return $this->db->table(OrigenRecaudo::POR_CLASIFICAR)->where('estado', 'S')->whereBetween('fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->orderBy('fecha')->orderBy('id_recaudo')->get(['id_recaudo', 'fecha', 'tercero', 'concepto', 'valortotal'])
            ->map(static fn (object $fila): array => [
                'numero' => (string) $fila->id_recaudo,
                'fecha' => (string) $fila->fecha,
                'tercero' => trim((string) $fila->tercero),
                'es_nombre' => false,
                'objeto' => trim((string) $fila->concepto),
                'tesoreria' => round((float) $fila->valortotal, 2),
                'presupuesto' => 0.0,
                'otra_vigencia' => 0.0,
                'sin_rubro' => ['terceros' => 0.0, 'propios' => 0.0, 'conceptos' => []],
                'enlace' => ltrim(DocumentoOrigen::RecaudoPorClasificar->path((int) $fila->id_recaudo), '/'),
            ])->all();
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $documentos  por origen
     * @return list<RecaudoRevisado>
     */
    private function revisar(array $documentos): array
    {
        $terceros = [];
        foreach (array_merge(...array_values($documentos)) as $documento) {
            if (! $documento['es_nombre']) {
                $terceros[] = $documento['tercero'];
            }
        }
        $nombres = (new TercerosAuxiliar($this->db))->nombres($terceros);

        $revisados = [];
        foreach ($documentos as $origen => $filas) {
            foreach ($filas as $fila) {
                $revisados[] = new RecaudoRevisado(
                    $origen,
                    $fila['numero'],
                    $fila['fecha'],
                    $fila['es_nombre'] ? $fila['tercero'] : ($nombres[$fila['tercero']] ?? ''),
                    $fila['objeto'],
                    $fila['tesoreria'],
                    $fila['presupuesto'],
                    $fila['sin_rubro']['terceros'],
                    $fila['sin_rubro']['propios'],
                    $fila['sin_rubro']['conceptos'],
                    $fila['otra_vigencia'],
                    $fila['enlace'],
                    $origen === OrigenRecaudo::POR_CLASIFICAR,
                );
            }
        }

        return $revisados;
    }
}
