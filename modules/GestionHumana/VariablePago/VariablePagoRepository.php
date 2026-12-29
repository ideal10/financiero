<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariablePago;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee las variables de pago de la nómina.
 */
final readonly class VariablePagoRepository
{
    public const string TABLA = 'ccpethumvariables';

    public const string PROVISIONES = 'ccpethumvariables_pro';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Las que cumplen los filtros, por código.
     *
     * @param  string  $texto  parte del código o del nombre
     * @param  string  $estado  S, N o vacío para todas
     * @return list<array<string, mixed>>
     */
    public function buscar(string $texto = '', string $estado = ''): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';

        return $this->db->table(self::TABLA)
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['codigo', 'nombre'], 'like', $contiene))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('estado', $estado))
            ->orderByRaw('CAST(codigo AS UNSIGNED)')->get()
            ->map(static function (object $fila): array {
                $variable = VariablePago::fromRow($fila, []);

                return ['id' => (int) $fila->codigo, 'codigo' => (string) $fila->codigo, 'nombre' => $variable->nombre, ...$variable->marcas, 'estado' => (string) $fila->estado];
            })->all();
    }

    public function encontrar(string $codigo): ?VariablePago
    {
        $fila = $this->db->table(self::TABLA)->where('codigo', $codigo)->first();

        return $fila === null ? null : VariablePago::fromRow($fila, $this->db->table(self::PROVISIONES)->where('codigo1', $codigo)->pluck('codigo2')->map(strval(...))->all());
    }

    /**
     * Todas, con su estado: el formulario ofrece las activas y conserva la que ya estaba.
     *
     * @return list<array{codigo: string, nombre: string, activo: bool}>
     */
    public function opciones(): array
    {
        return array_map(static fn (array $fila): array => ['codigo' => $fila['codigo'], 'nombre' => $fila['nombre'], 'activo' => $fila['estado'] === 'S'], $this->buscar());
    }
}
