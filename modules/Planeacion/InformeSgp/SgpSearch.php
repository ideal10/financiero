<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

use Modules\Planeacion\MetasPlan\EstadoEjecucion;
use App\Search\SearchInput;
use App\Search\TextMatch;

/**
 * Los filtros del informe. La participación y el recurso valen en los dos
 * modos; los demás son de los proyectos y no reducen el resumen por fuente.
 */
final readonly class SgpSearch
{
    /**
     * @param  string  $corte  Y-m-d, de la vigencia: hasta cuándo se lee la ejecución
     */
    public function __construct(
        public string $vigencia,
        public string $corte,
        public string $participacion = '',
        public string $recurso = '',
        public string $texto = '',
        public string $linea = '',
        public string $sector = '',
        public string $responsable = '',
        public string $estado = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @param  string  $hoy  Y-m-d: de ahí salen la vigencia y el corte si no vienen válidos
     */
    public static function fromInput(array $input, string $hoy): self
    {
        $filtros = new SearchInput($input);
        $vigencia = preg_match('/^20\d{2}$/', $filtros->text('vigencia')) === 1 ? $filtros->text('vigencia') : substr($hoy, 0, 4);
        $corte = $filtros->text('corte');
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $corte, $partes) !== 1 || $partes[1] !== $vigencia || ! checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
            $corte = str_starts_with($hoy, $vigencia) ? $hoy : "{$vigencia}-12-31";
        }

        return new self(
            $vigencia,
            $corte,
            $filtros->choice('participacion', ParticipacionSgp::nombres()),
            $filtros->choice('recurso', RecursoSgp::nombres()),
            $filtros->text('texto'),
            $filtros->text('linea'),
            $filtros->text('sector'),
            $filtros->text('responsable'),
            $filtros->choice('estado', EstadoEjecucion::nombres()),
        );
    }

    public function incluyeFuente(string $fuente): bool
    {
        return ($this->participacion === '' || ParticipacionSgp::deFuente($fuente)?->value === $this->participacion)
            && ($this->recurso === '' || RecursoSgp::deFuente($fuente)->value === $this->recurso);
    }

    /** Si cumple todos los filtros menos el estado. */
    public function incluye(LineaSgp $linea): bool
    {
        return $this->incluyeFuente($linea->fuente)
            && ($this->linea === '' || isset($linea->lineas[$this->linea]))
            && ($this->sector === '' || $linea->sector === $this->sector)
            && ($this->responsable === '' || $linea->responsable === $this->responsable)
            && TextMatch::allWords($this->texto, implode(' ', [$linea->bpin, $linea->proyecto, $linea->meta, $linea->nombreMeta, $linea->indicador, $linea->nombreIndicador, $linea->nombrePrograma, $linea->fuente, $linea->nombreFuente]));
    }
}
