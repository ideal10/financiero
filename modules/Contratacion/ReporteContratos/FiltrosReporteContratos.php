<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use DateTimeImmutable;

/**
 * Los filtros del reporte de contratos. Una lista vacía no filtra. La fecha
 * final es además la de corte: lo ejecutado, el estado y las adiciones son
 * los de ese día.
 */
final readonly class FiltrosReporteContratos
{
    public const string CONTRATOS = 'contratos';

    public const string ACTOS = 'actos';

    public const string TODOS = 'todos';

    public const array CLASES = [self::CONTRATOS => 'Contratos', self::ACTOS => 'Actos', self::TODOS => 'Todos'];

    /** Los nombres de las listas en el formulario y en los archivos. */
    public const array LISTAS = [
        'tipo' => 'Tipo',
        'modalidad' => 'Modalidad',
        'estado' => 'Estado',
        'alerta' => 'Alerta',
        'supervisor' => 'Supervisor',
        'dependencia' => 'Dependencia',
    ];

    /** Las de la sección SGP: no filtran los demás datos. */
    public const array LISTAS_SGP = [
        'participacion' => 'Participación',
        'recurso' => 'Recurso',
        'alerta_sgp' => 'Revisión SGP',
    ];

    /**
     * @param  array<string, list<string>>  $listas  por las claves de LISTAS y LISTAS_SGP
     */
    public function __construct(
        public string $fechaInicial,
        public string $fechaFinal,
        public string $texto = '',
        public string $clase = self::CONTRATOS,
        public array $listas = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada  la URL o el formulario
     *
     * @throws InvalidReporteContratos
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $clave): string => is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
        $errores = [];
        foreach (['fecha_inicial' => 'inicial', 'fecha_final' => 'final'] as $clave => $nombre) {
            if (! self::esFecha($texto($clave))) {
                $errores[$clave][] = "La fecha {$nombre} no es válida.";
            }
        }
        if ($errores === [] && $texto('fecha_final') < $texto('fecha_inicial')) {
            $errores['fecha_final'][] = 'La fecha final es anterior a la inicial.';
        }
        if ($errores !== []) {
            throw new InvalidReporteContratos('Revise los filtros.', $errores);
        }

        $listas = [];
        foreach (array_keys(self::LISTAS + self::LISTAS_SGP) as $clave) {
            $valores = array_map(static fn (mixed $valor): string => is_scalar($valor) ? trim((string) $valor) : '', (array) ($entrada[$clave] ?? []));
            $listas[$clave] = array_values(array_unique(array_filter($valores, static fn (string $valor): bool => $valor !== '')));
        }

        return new self(
            $texto('fecha_inicial'),
            $texto('fecha_final'),
            $texto('texto'),
            isset(self::CLASES[$texto('clase')]) ? $texto('clase') : self::CONTRATOS,
            $listas,
        );
    }

    /**
     * @param  list<string>  $salvo  las listas que no se miran, para contar cuántos hay en cada opción de ellas
     */
    public function admite(ContratoReportado $contrato, array $salvo = []): bool
    {
        $registro = $contrato->principal;
        if ($registro->fecha < $this->fechaInicial || $registro->fecha > $this->fechaFinal) {
            return false;
        }
        if ($this->clase !== self::TODOS && $registro->esContrato() !== ($this->clase === self::CONTRATOS)) {
            return false;
        }

        return $this->contiene('tipo', [(string) $registro->tipo])
            && $this->contiene('modalidad', [$registro->modalidad])
            && (in_array('estado', $salvo, true) || $this->contiene('estado', [$contrato->estado()->value]))
            && (in_array('alerta', $salvo, true) || $this->contiene('alerta', array_map(static fn (AlertaContrato $alerta): string => $alerta->value, $contrato->alertas())))
            && $this->contiene('supervisor', [$contrato->supervisor()->supervisor])
            && $this->contiene('dependencia', array_map(strval(...), array_keys($contrato->dependencias())))
            && $this->coincide($contrato);
    }

    public function rango(): string
    {
        return 'Del '.ContratoReportado::mostrar($this->fechaInicial).' al '.ContratoReportado::mostrar($this->fechaFinal);
    }

    /**
     * Los filtros elegidos, para el encabezado del Excel.
     *
     * @param  array<string, array<string, string>>  $nombres  por lista y código
     * @param  array<string, string>  $listas  las que se dicen, con su título
     */
    public function descripcion(array $nombres = [], array $listas = self::LISTAS): string
    {
        $partes = [self::CLASES[$this->clase]];
        if ($this->texto !== '') {
            $partes[] = 'Búsqueda: '.$this->texto;
        }
        foreach ($listas as $clave => $titulo) {
            if (($this->listas[$clave] ?? []) !== []) {
                $partes[] = $titulo.': '.implode(', ', array_map(static fn (string $codigo): string => $nombres[$clave][$codigo] ?? $codigo, $this->listas[$clave]));
            }
        }

        return implode(' · ', $partes);
    }

    /**
     * Los filtros con los nombres del formulario, para la URL de los archivos.
     *
     * @return array<string, string|list<string>>
     */
    public function toQuery(): array
    {
        return ['fecha_inicial' => $this->fechaInicial, 'fecha_final' => $this->fechaFinal, 'texto' => $this->texto, 'clase' => $this->clase, ...$this->listas];
    }

    /**
     * @param  list<string>  $valores
     */
    public function contiene(string $lista, array $valores): bool
    {
        $elegidos = $this->listas[$lista] ?? [];

        return $elegidos === [] || array_intersect($elegidos, $valores) !== [];
    }

    /**
     * Cada palabra se busca, sin tildes ni mayúsculas, en el número, el
     * contratista, el objeto, el SECOP, los CDP y los RP. Un número del
     * registro entra con sus ceros o sin ellos.
     */
    private function coincide(ContratoReportado $contrato): bool
    {
        if ($this->texto === '') {
            return true;
        }
        $partes = [];
        foreach ([$contrato->principal, ...$contrato->adiciones, ...$contrato->repetidos] as $registro) {
            array_push($partes, $registro->contrato, $registro->numero(), $registro->documento, $registro->contratista, $registro->objeto, $registro->secop, 'CDP '.$registro->cdp);
        }
        foreach ($contrato->rps as $rp) {
            $partes[] = 'RP '.$rp->numero;
        }
        $donde = self::simple(implode(' ', $partes));
        foreach (preg_split('/\s+/', self::simple($this->texto)) ?: [] as $palabra) {
            if (! str_contains($donde, $palabra)) {
                return false;
            }
        }

        return true;
    }

    private static function simple(string $texto): string
    {
        return strtr(mb_strtolower(trim($texto), 'UTF-8'), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }

    private static function esFecha(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }
}
