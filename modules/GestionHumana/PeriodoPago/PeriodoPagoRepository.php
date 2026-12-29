<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PeriodoPago;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los periodos de pago.
 */
final readonly class PeriodoPagoRepository
{
    public const string TABLA = 'humperiodos';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $texto  parte del nombre o de los días
     * @param  string  $estado  S, N o vacío para todos
     * @return list<array{id: int, nombre: string, dias: string, estado: string}>
     */
    public function buscar(string $texto = '', string $estado = ''): array
    {
        return $this->db->table(self::TABLA)
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['nombre', 'dias'], 'like', '%'.addcslashes($texto, '\\%_').'%'))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('estado', $estado))
            ->orderBy('id_periodo')->get()
            ->map(static fn (object $fila): array => ['id' => (int) $fila->id_periodo] + PeriodoPago::fromRow($fila)->toArray())->all();
    }

    public function encontrar(int $id): ?PeriodoPago
    {
        $fila = $this->db->table(self::TABLA)->where('id_periodo', $id)->first();

        return $fila === null ? null : PeriodoPago::fromRow($fila);
    }

    /**
     * @return array{anterior: int, siguiente: int}  0 si no hay
     */
    public function vecinos(int $id): array
    {
        return [
            'anterior' => (int) $this->db->table(self::TABLA)->where('id_periodo', '<', $id)->max('id_periodo'),
            'siguiente' => (int) $this->db->table(self::TABLA)->where('id_periodo', '>', $id)->min('id_periodo'),
        ];
    }

    /** Los contratos vigentes que lo tienen, para mostrarlo y para no dejar inactivarlo; vacío si ninguno. */
    public function uso(int $id): string
    {
        $contratos = $this->db->table('hum_contratos')->where('periodo', $id)->where('estado', '<>', 'TERMINADO')->count();

        return $contratos === 0 ? '' : $contratos.($contratos === 1 ? ' contrato vigente' : ' contratos vigentes');
    }
}
