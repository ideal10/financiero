<?php

declare(strict_types=1);

namespace Modules\GestionHumana\ListaNomina;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;

/**
 * Lee las horas mensuales y los periodos de pago.
 */
final readonly class ListaNominaRepository
{
    public function __construct(private Connection $db, private ListaNomina $lista)
    {
    }

    /**
     * @param  string  $texto  parte del nombre o del número
     * @param  string  $estado  S, N o vacío para todos
     * @return list<array{id: int, nombre: string, numero: string, estado: string}>
     */
    public function buscar(string $texto = '', string $estado = ''): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';
        $columnas = $this->lista->tieneNombre() ? ['nombre', $this->lista->columna()] : [$this->lista->columna()];

        return $this->db->table($this->lista->value)
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny($columnas, 'like', $contiene))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('estado', $estado))
            ->orderBy($this->lista->clave())->get()
            ->map(fn (object $fila): array => ['id' => (int) $fila->{$this->lista->clave()}] + ElementoLista::fromRow($this->lista, $fila)->toArray())->all();
    }

    public function encontrar(int $id): ?ElementoLista
    {
        $fila = $this->db->table($this->lista->value)->where($this->lista->clave(), $id)->first();

        return $fila === null ? null : ElementoLista::fromRow($this->lista, $fila);
    }

    /**
     * @return array{anterior: int, siguiente: int}  0 si no hay
     */
    public function vecinos(int $id): array
    {
        $clave = $this->lista->clave();

        return [
            'anterior' => (int) $this->db->table($this->lista->value)->where($clave, '<', $id)->max($clave),
            'siguiente' => (int) $this->db->table($this->lista->value)->where($clave, '>', $id)->min($clave),
        ];
    }

    /** Quién lo usa hoy, para mostrarlo y para no dejar inactivarlo; vacío si nadie. */
    public function uso(int $id): string
    {
        if ($this->lista === ListaNomina::HorasMensuales) {
            return (new ParametrosNominaRepository($this->db))->usos('horas', (string) $id) === [] ? '' : 'Parámetros de nómina';
        }
        $contratos = $this->db->table('hum_contratos')->where('periodo', $id)->where('estado', '<>', 'TERMINADO')->count();

        return $contratos === 0 ? '' : $contratos.($contratos === 1 ? ' contrato vigente' : ' contratos vigentes');
    }
}
