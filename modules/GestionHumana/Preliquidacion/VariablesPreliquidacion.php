<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use Illuminate\Database\Connection;
use Modules\GestionHumana\VariablePago\VariablePagoRepository;

/** Las variables de pago, con los aportes que les puso Parametrización. */
final readonly class VariablesPreliquidacion
{
    public const string SUELDO = '01';

    public const string HORAS = '02';

    public const string ALIMENTACION = '04';

    public const string TRANSPORTE = '05';

    /** Las que tienen su propia tabla; las demás van en Otros pagos. */
    public const array PROPIAS = [self::SUELDO, self::HORAS, self::ALIMENTACION, self::TRANSPORTE];

    /** @param  array<array-key, object>  $filas  de `ccpethumvariables`, por código; con las inactivas, que pueden estar en una guardada */
    private function __construct(private array $filas)
    {
    }

    public static function leer(Connection $db): self
    {
        return new self($db->table(VariablePagoRepository::TABLA)->orderBy('codigo')->get()->keyBy('codigo')->all());
    }

    public function nombre(string $codigo): string
    {
        return trim((string) ($this->filas[$codigo]->nombre ?? "Variable $codigo"));
    }

    public function aportes(string $codigo): Aportes
    {
        return isset($this->filas[$codigo]) ? Aportes::deVariable($this->filas[$codigo]) : Aportes::fromInput([]);
    }

    public function activa(string $codigo): bool
    {
        return ($this->filas[$codigo]->estado ?? '') === 'S';
    }

    /** @return list<array{code: string, name: string, aportes: list<string>}>  las activas que se pueden agregar */
    public function opciones(): array
    {
        return array_values(array_map(fn (object $fila): array => ['code' => (string) $fila->codigo, 'name' => trim((string) $fila->nombre), 'aportes' => Aportes::deVariable($fila)->activos], array_filter($this->filas, static fn (object $fila): bool => $fila->estado === 'S')));
    }
}
