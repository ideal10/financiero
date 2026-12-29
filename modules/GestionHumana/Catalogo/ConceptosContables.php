<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Catalogo;

use Illuminate\Database\Connection;

/**
 * Los conceptos contables que puede tener un pago o un aporte de nómina, uno por
 * tipo de gasto. De cada uno sale su cuenta presupuestal.
 */
final readonly class ConceptosContables
{
    /** campo => [módulo y tipo en `conceptoscontables`, nombre] */
    public const array TIPOS = [
        'funcionamiento' => ['2', 'F', 'Funcionamiento'],
        'temp_funcionamiento' => ['2', 'FT', 'Temporal funcionamiento'],
        'inversion' => ['2', 'IN', 'Inversión'],
        'temp_inversion' => ['2', 'IT', 'Inversión temporal'],
        'comercio' => ['2', 'CP', 'Gastos de comercialización'],
        'temp_comercio' => ['2', 'CT', 'Temporal gastos de comercialización'],
        'servicios' => ['3', 'F2', 'Viáticos'],
    ];

    /** Lo que las pantallas anteriores guardaban cuando no se escogía ninguno. */
    private const array VACIOS = ['', '0', '-1'];

    public function __construct(private Connection $db)
    {
    }

    /** El código guardado, o vacío si es una de las formas de decir "ninguno". */
    public static function normalizar(mixed $codigo): string
    {
        $codigo = is_scalar($codigo) ? trim((string) $codigo) : '';

        return in_array($codigo, self::VACIOS, true) ? '' : $codigo;
    }

    /**
     * @return array<string, list<array{codigo: string, nombre: string}>>  por campo de TIPOS
     */
    public function porTipo(): array
    {
        return array_map(fn (array $tipo): array => $this->db->table('conceptoscontables')
            ->where('modulo', $tipo[0])->where('tipo', $tipo[1])->orderBy('codigo')->get(['codigo', 'nombre'])
            ->map(static fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => trim((string) $fila->nombre)])->all(), self::TIPOS);
    }

    public function existe(string $campo, string $codigo): bool
    {
        [$modulo, $tipo] = self::TIPOS[$campo];

        return $this->db->table('conceptoscontables')->where('modulo', $modulo)->where('tipo', $tipo)->where('codigo', $codigo)->exists();
    }
}
