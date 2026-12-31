<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\RetiroRepository;
use Modules\GestionHumana\VariableDescuento\VariableDescuentoRepository;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Lo que se puede escoger en un descuento. */
final readonly class CatalogoDescuento
{
    /** Con situación de fondos: el dinero sale de la entidad para pagarle a un tercero. */
    public const string CSF = 'CSF';

    /** Sin situación de fondos: la entidad se queda con lo descontado. */
    public const string SSF = 'SSF';

    /** Modo de pago => tabla y columna del código de sus variables. */
    private const array VARIABLES = [self::CSF => [VariableDescuentoRepository::TABLA, 'codigo'], self::SSF => ['tesomediodepagossf', 'id']];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{contratos: list<array<string, int|string|null>>, variables: array<string, list<array{codigo: string, nombre: string, activo: bool}>>, pagos: list<array{codigo: string, nombre: string, activo: bool}>}
     */
    public function listas(DateTimeImmutable $hoy): array
    {
        return [
            'contratos' => $this->contratos($hoy),
            'variables' => array_map(fn (array $tabla): array => $this->lista(...$tabla), self::VARIABLES),
            'pagos' => $this->lista('ccpethumvariables', 'codigo'),
        ];
    }

    /** @return array<string, string>  "CSF:02" => nombre */
    public function nombres(): array
    {
        $nombres = [];
        foreach (self::VARIABLES as $modo => $tabla) {
            foreach ($this->lista(...$tabla) as $variable) {
                $nombres["$modo:{$variable['codigo']}"] = $variable['nombre'];
            }
        }

        return $nombres;
    }

    /**
     * El código como está guardado: Excel convierte "02" en 2.
     *
     * @throws InvalidDescuento si no existe o está inactiva
     */
    public function variable(string $modo, string $codigo): string
    {
        return $this->activo($this->lista(...self::VARIABLES[$modo] ?? throw new InvalidDescuento('El modo de pago debe ser CSF o SSF.', 'modo')), $codigo)
            ?? throw new InvalidDescuento("La variable de descuento «{$codigo}» no existe o está inactiva.", 'variable');
    }

    /** @throws InvalidDescuento si no existe o está inactivo */
    public function tipoPago(string $codigo): string
    {
        return $this->activo($this->lista('ccpethumvariables', 'codigo'), $codigo) ?? throw new InvalidDescuento("El tipo de pago «{$codigo}» no existe o está inactivo.", 'cuotas');
    }

    /**
     * Los contratos vigentes y los que se retiraron hace menos de un año, que pueden tener
     * un último pago.
     *
     * @return list<array{code: string, name: string, documento: string, retiro: string|null}>
     */
    private function contratos(DateTimeImmutable $hoy): array
    {
        $retiros = (new RetiroRepository($this->db))->pagables((int) $hoy->format('Y'), (int) $hoy->format('n'));

        return array_values($this->db->table('hum_contratos as c')->join('terceros as t', 't.cedulanit', '=', 'c.tercero')
            ->where(static fn ($query) => $query->where('c.estado', '<>', 'TERMINADO')->orWhereIn('c.id', array_keys($retiros)))
            ->orderByDesc('c.id')->get(['c.id', 'c.tercero', 'c.estado', ...array_map(static fn (string $columna): string => "t.$columna", TerceroRecord::NAME_COLUMNS)])
            ->map(static fn (object $fila): array => [
                'code' => (string) $fila->id, 'name' => TerceroRecord::name($fila), 'documento' => (string) $fila->tercero, 'retiro' => $fila->estado === 'TERMINADO' ? $retiros[$fila->id] ?? null : null,
            ])->all());
    }

    /** @return list<array{codigo: string, nombre: string, activo: bool}> */
    private function lista(string $tabla, string $codigo): array
    {
        return array_values($this->db->table($tabla)->orderBy($codigo)->get([$codigo, 'nombre', 'estado'])
            ->map(static fn (object $fila): array => ['codigo' => (string) $fila->{$codigo}, 'nombre' => trim((string) $fila->nombre), 'activo' => $fila->estado === 'S'])->all());
    }

    /** @param  list<array{codigo: string, nombre: string, activo: bool}>  $lista */
    private function activo(array $lista, string $codigo): ?string
    {
        $igual = static fn (string $uno): bool => $uno === $codigo || (ctype_digit($uno) && ctype_digit($codigo) && (int) $uno === (int) $codigo);

        return array_find($lista, static fn (array $opcion): bool => $opcion['activo'] && $igual($opcion['codigo']))['codigo'] ?? null;
    }
}
