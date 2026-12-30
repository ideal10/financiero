<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariableDescuento;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Lee los descuentos de nómina a favor de terceros y dónde se usan.
 */
final readonly class VariableDescuentoRepository
{
    public const string TABLA = 'humvariablesretenciones';

    public const string DETALLE = 'humvariablesretenciones_det';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Las que cumplen los filtros, por código, con la cuenta crédito que usa la nómina.
     *
     * @param  string  $texto  parte del código, del nombre o del documento del tercero
     * @param  string  $estado  S, N o vacío para todas
     * @return list<array{id: int, codigo: string, nombre: string, clase: string, tercero: array{code: string, name: string}, cuenta: array{code: string, name: string}, estado: string}>
     */
    public function buscar(string $texto = '', string $estado = ''): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';
        $filas = $this->db->table(self::TABLA)
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['codigo', 'nombre', 'beneficiario'], 'like', $contiene))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('estado', $estado))
            ->orderByRaw('CAST(codigo AS UNSIGNED)')->get();

        // La primera de cada código: como la buscan la aprobación y el egreso de nómina.
        $creditos = $this->db->table(self::DETALLE)->where('credito', 'S')->orderBy('fechainicial')->orderBy('id_det')->get()->unique('codigo')
            ->mapWithKeys(static fn (object $linea): array => ['c'.$linea->codigo => trim((string) $linea->cuenta)])->all();
        $terceros = $this->terceros(array_map(strval(...), $filas->pluck('beneficiario')->all()));
        $cuentas = $this->cuentas(array_values($creditos));

        return $filas->map(static function (object $fila) use ($creditos, $terceros, $cuentas): array {
            $documento = trim((string) $fila->beneficiario);
            $cuenta = $creditos['c'.$fila->codigo] ?? '';

            return [
                'id' => (int) $fila->codigo, 'codigo' => (string) $fila->codigo, 'nombre' => trim((string) $fila->nombre),
                'clase' => (ClaseDescuento::tryFrom((string) $fila->clase) ?? ClaseDescuento::SinDefinir)->nombre(),
                'tercero' => ['code' => $documento, 'name' => $terceros['t'.$documento] ?? ''],
                'cuenta' => ['code' => $cuenta, 'name' => $cuentas['c'.$cuenta] ?? ''],
                'estado' => (string) $fila->estado,
            ];
        })->all();
    }

    public function encontrar(string $codigo): ?VariableDescuento
    {
        $fila = $this->db->table(self::TABLA)->where('codigo', $codigo)->first();

        return $fila === null ? null : VariableDescuento::fromRow($fila, $this->db->table(self::DETALLE)->where('codigo', $codigo)->orderBy('fechainicial')->orderBy('id_det')->get());
    }

    /**
     * Como lo lee el formulario; el nombre de un tercero o una cuenta va vacío si no existe.
     *
     * @return array<string, mixed>
     */
    public function formulario(VariableDescuento $variable): array
    {
        $cuentas = $this->cuentas(array_column($variable->cuentas, 'cuenta'));

        return [
            'nombre' => $variable->nombre,
            'clase' => $variable->clase->value,
            'tercero' => ['code' => $variable->beneficiario, 'name' => $this->terceros([$variable->beneficiario])['t'.$variable->beneficiario] ?? ''],
            'cuentas' => array_map(static fn (array $linea): array => ['fecha' => $linea['fecha'], 'cuenta' => ['code' => $linea['cuenta'], 'name' => $cuentas['c'.$linea['cuenta']] ?? ''], 'naturaleza' => $linea['naturaleza']], $variable->cuentas),
            'estado' => $variable->activa ? 'S' : 'N',
        ];
    }

    /** Cuántos descuentos de empleados con esta variable tienen cuotas sin pagar. */
    public function descuentosPendientes(string $codigo): int
    {
        return $this->db->table('humretenempleados')->where('id_retencion', $codigo)->where('modo_pago', 'CSF')->where('estado', 'S')->count();
    }

    /**
     * Si ya se descontó en alguna nómina. Los descuentos sin situación de fondos
     * (SSF) no cuentan: su código es el de un medio de pago.
     */
    public function estaLiquidada(string $codigo): bool
    {
        return $this->db->table('humnomina_det_desc as d')->join('humretenempleados as r', 'r.id', '=', 'd.id_descuento')
            ->where('d.tipo_retencion', $codigo)->where('d.tipo_descuento', 'DE')->where('d.estado', '<>', 'N')->where('r.modo_pago', 'CSF')->exists();
    }

    /**
     * @param  list<string>  $documentos
     * @return array<string, string>  't' y el documento => nombre
     */
    private function terceros(array $documentos): array
    {
        return $this->db->table('terceros')->whereIn('cedulanit', $documentos)->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS])
            ->mapWithKeys(static fn (object $fila): array => ['t'.$fila->cedulanit => TerceroRecord::name($fila)])->all();
    }

    /**
     * @param  list<string>  $codigos
     * @return array<string, string>  'c' y la cuenta => nombre
     */
    private function cuentas(array $codigos): array
    {
        return $this->db->table('cuentasnicsp')->whereIn('cuenta', $codigos)->get(['cuenta', 'nombre'])
            ->mapWithKeys(static fn (object $fila): array => ['c'.$fila->cuenta => trim((string) $fila->nombre)])->all();
    }
}
