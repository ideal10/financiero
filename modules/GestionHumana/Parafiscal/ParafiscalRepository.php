<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Parafiscal;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los aportes y descuentos de ley de la nómina.
 */
final readonly class ParafiscalRepository
{
    public const string TABLA = 'humparafiscalesccpet';

    public const string DETALLE = 'humparafiscalesccpet_det';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Los que cumplen los filtros, por código.
     *
     * @param  string  $texto  parte del código o del nombre
     * @param  string  $estado  S, N o vacío para todos
     * @return list<array<string, int|string>>
     */
    public function buscar(string $texto = '', string $estado = ''): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';

        return $this->db->table(self::TABLA)
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['codigo', 'nombre'], 'like', $contiene))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('estado', $estado))
            ->orderByRaw('CAST(codigo AS UNSIGNED)')->get()
            ->map(static function (object $fila): array {
                $parafiscal = Parafiscal::fromRow($fila, []);

                return [
                    'id' => (int) $fila->codigo, 'codigo' => (string) $fila->codigo, 'nombre' => $parafiscal->nombre,
                    'tipo' => Parafiscal::TIPOS[$parafiscal->tipo] ?? $parafiscal->tipo, 'porcentaje' => $parafiscal->porcentaje, 'estado' => (string) $fila->estado,
                ];
            })->all();
    }

    public function encontrar(string $codigo): ?Parafiscal
    {
        $fila = $this->db->table(self::TABLA)->where('codigo', $codigo)->first();

        return $fila === null ? null : Parafiscal::fromRow($fila, $this->db->table(self::DETALLE)->where('codigo', $codigo)->orderBy('id_det')->get());
    }

    /**
     * Todos, con su estado: el formulario ofrece los activos y conserva el que ya estaba.
     *
     * @return list<array{codigo: string, nombre: string, activo: bool}>
     */
    public function opciones(): array
    {
        return array_map(static fn (array $fila): array => ['codigo' => (string) $fila['codigo'], 'nombre' => (string) $fila['nombre'], 'activo' => $fila['estado'] === 'S'], $this->buscar());
    }
}
