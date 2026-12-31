<?php

declare(strict_types=1);

namespace Modules\Presupuesto\RevisionRecaudo;

/**
 * La revisión de un periodo: el resumen de cada origen, con todos sus
 * documentos, y los documentos que piden los filtros.
 */
final readonly class RevisionRecaudo
{
    public const string TITULO = 'Revisión recaudo vs presupuesto';

    /** @var list<RecaudoRevisado> */
    public array $filas;

    /**
     * @param  list<RecaudoRevisado>  $recaudos  todos los del periodo
     * @param  list<string>  $noLeidos  los orígenes que no se pudieron leer
     */
    public function __construct(public FiltrosRevision $filtros, private array $recaudos, public array $noLeidos = [])
    {
        $this->filas = array_values(array_filter($recaudos, $filtros->incluye(...)));
    }

    /**
     * Una fila por origen con documentos, en el orden de OrigenRecaudo.
     *
     * @return list<array{clave: string, origen: string, documentos: int, por_revisar: int, tesoreria: float, no_lleva: float, presupuesto: float, diferencia: float}>
     */
    public function resumen(): array
    {
        $porOrigen = [];
        foreach ($this->recaudos as $recaudo) {
            $porOrigen[$recaudo->origen][] = $recaudo;
        }
        $resumen = [];
        foreach (OrigenRecaudo::nombres() as $clave => $nombre) {
            if (isset($porOrigen[$clave])) {
                $resumen[] = ['clave' => $clave, 'origen' => $nombre, ...self::totales($porOrigen[$clave])];
            }
        }

        return $resumen;
    }

    /**
     * @param  list<RecaudoRevisado>|null  $recaudos  null, todos los del periodo
     * @return array{documentos: int, por_revisar: int, tesoreria: float, no_lleva: float, presupuesto: float, diferencia: float}
     */
    public function total(?array $recaudos = null): array
    {
        return self::totales($recaudos ?? $this->recaudos);
    }

    public function nombreArchivo(): string
    {
        return "revision-recaudo-presupuesto-{$this->filtros->fechaInicial}-{$this->filtros->fechaFinal}.xlsx";
    }

    /**
     * @param  list<RecaudoRevisado>  $recaudos
     * @return array{documentos: int, por_revisar: int, tesoreria: float, no_lleva: float, presupuesto: float, diferencia: float}
     */
    private static function totales(array $recaudos): array
    {
        $suma = static fn (callable $valor): float => round(array_sum(array_map($valor, $recaudos)), 2);

        return [
            'documentos' => count($recaudos),
            'por_revisar' => count(array_filter($recaudos, static fn (RecaudoRevisado $r): bool => $r->estado()->porRevisar())),
            'tesoreria' => $suma(static fn (RecaudoRevisado $r): float => $r->tesoreria),
            'no_lleva' => $suma(static fn (RecaudoRevisado $r): float => $r->noLleva()),
            'presupuesto' => $suma(static fn (RecaudoRevisado $r): float => $r->presupuesto),
            'diferencia' => $suma(static fn (RecaudoRevisado $r): float => $r->diferencia()),
        ];
    }
}
