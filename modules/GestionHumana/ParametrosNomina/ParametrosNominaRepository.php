<?php

declare(strict_types=1);

namespace Modules\GestionHumana\ParametrosNomina;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Parafiscal\ParafiscalRepository;
use Modules\GestionHumana\VariablePago\VariablePagoRepository;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Lee los parámetros de nómina y lo que se puede escoger en cada uno.
 */
final readonly class ParametrosNominaRepository
{
    public const string TABLA = 'humparametrosliquida';

    public function __construct(private Connection $db)
    {
    }

    public function actuales(): ParametrosNomina
    {
        return ParametrosNomina::fromRow($this->db->table(self::TABLA)->orderBy('id')->first());
    }

    /**
     * Las listas de ParametrosNomina::CAMPOS, con lo inactivo marcado.
     *
     * @return array<string, list<array{codigo: string, nombre: string, activo: bool}>>
     */
    public function listas(): array
    {
        return [
            'pagos' => (new VariablePagoRepository($this->db))->opciones(),
            'parafiscales' => (new ParafiscalRepository($this->db))->opciones(),
            'horas' => $this->db->table('hum_horas_mesuales')->orderBy('id')->get()
                ->map(static fn (object $fila): array => ['codigo' => (string) $fila->id, 'nombre' => (string) $fila->valor, 'activo' => $fila->estado === 'S'])->all(),
            'retenciones' => $this->db->table('tesoretenciones')->where('nomina', '1')->orderBy('codigo')->get(['id', 'codigo', 'nombre', 'estado'])
                ->map(static fn (object $fila): array => ['codigo' => (string) $fila->id, 'nombre' => $fila->codigo.' - '.$fila->nombre, 'activo' => $fila->estado === 'S'])->all(),
        ];
    }

    /**
     * En cuáles parámetros está ese código.
     *
     * @param  string  $lista  pagos o parafiscales
     * @return list<string>  los nombres
     */
    public function usos(string $lista, string $codigo): array
    {
        return array_map(static fn (string $campo): string => ParametrosNomina::CAMPOS[$campo][1], $this->camposDe($lista, $codigo));
    }

    /**
     * @return list<string>  los campos de ParametrosNomina::CAMPOS que tienen ese código
     */
    public function camposDe(string $lista, string $codigo): array
    {
        $valores = $this->actuales()->valores;

        return array_values(array_filter(array_keys(ParametrosNomina::CAMPOS), static fn (string $campo): bool => ParametrosNomina::CAMPOS[$campo][2] === $lista && $valores[$campo] === $codigo));
    }

    /**
     * @return array{code: string, name: string}  el nombre va vacío si el tercero no existe
     */
    public function tercero(string $documento): array
    {
        $fila = $documento === '' ? null : $this->db->table('terceros')->where('cedulanit', $documento)->first(['cedulanit', ...TerceroRecord::NAME_COLUMNS]);

        return ['code' => $documento, 'name' => $fila === null ? '' : TerceroRecord::name($fila)];
    }
}
