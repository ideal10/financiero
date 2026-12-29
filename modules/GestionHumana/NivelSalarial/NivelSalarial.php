<?php

declare(strict_types=1);

namespace Modules\GestionHumana\NivelSalarial;

use Modules\GestionHumana\Catalogo\EntradaNomina;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Un nivel salarial y lo que paga cada año. Los cargos apuntan al nivel, y de ahí
 * sale el salario de los contratos.
 */
final readonly class NivelSalarial
{
    /** `humnivelsalarial.nombre` */
    private const int LARGO_NOMBRE = 100;

    /**
     * @param  array<int, float>  $valores  vigencia => salario, en orden
     */
    private function __construct(public string $nombre, public array $valores, public bool $activo)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  nombre y valores, una lista en JSON de {vigencia, valor}
     *
     * @throws InvalidParametroNomina
     */
    public static function fromInput(array $entrada): self
    {
        $nombre = EntradaNomina::nombre($entrada, self::LARGO_NOMBRE);
        $valores = [];
        foreach (EntradaNomina::lista($entrada, 'valores') as $linea) {
            $linea = is_array($linea) ? $linea : [];
            $vigencia = EntradaNomina::texto($linea, 'vigencia');
            $valor = EntradaNomina::texto($linea, 'valor');
            if (preg_match('/^20\d{2}$/', $vigencia) !== 1) {
                throw new InvalidParametroNomina('Escriba cada año con cuatro cifras.', 'valores');
            }
            if (isset($valores[(int) $vigencia])) {
                throw new InvalidParametroNomina("El año {$vigencia} está repetido.", 'valores');
            }
            if (preg_match('/^\d{1,12}(\.\d{1,2})?$/', $valor) !== 1 || (float) $valor <= 0) {
                throw new InvalidParametroNomina("Escriba el salario de {$vigencia}, mayor que cero.", 'valores');
            }
            $valores[(int) $vigencia] = (float) $valor;
        }
        if ($valores === []) {
            throw new InvalidParametroNomina('Agregue el salario de al menos un año.', 'valores');
        }
        ksort($valores);

        return new self($nombre, $valores, true);
    }

    /**
     * @param  iterable<object>  $valores  las filas de `hum_nivel_salarial_valores`, por vigencia
     */
    public static function fromRow(object $fila, iterable $valores): self
    {
        $porVigencia = [];
        foreach ($valores as $valor) {
            $porVigencia[(int) $valor->vigencia] = (float) $valor->valor;
        }

        return new self((string) $fila->nombre, $porVigencia, $fila->estado === 'S');
    }

    /**
     * Para la auditoría: el nombre y el salario de cada año.
     *
     * @param  list<int>  $vigencias  las que se comparan; vacío el salario que no tenga
     * @return array<string, string>
     */
    public function campos(array $vigencias): array
    {
        $campos = ['Nombre' => $this->nombre];
        foreach ($vigencias as $vigencia) {
            $campos["Salario {$vigencia}"] = isset($this->valores[$vigencia]) ? number_format($this->valores[$vigencia], 2) : '';
        }

        return $campos;
    }

    /**
     * @return array{nombre: string, valores: list<array{vigencia: int, valor: float}>, estado: string}
     */
    public function toArray(): array
    {
        return [
            'nombre' => $this->nombre,
            'valores' => array_map(static fn (int $vigencia, float $valor): array => ['vigencia' => $vigencia, 'valor' => $valor], array_keys($this->valores), $this->valores),
            'estado' => $this->activo ? 'S' : 'N',
        ];
    }
}
