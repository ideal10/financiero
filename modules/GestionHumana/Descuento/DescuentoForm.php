<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use App\Audit\AuditDetail;
use DateTimeImmutable;

/**
 * Lo que se escribe en un descuento. El valor es siempre la suma de sus cuotas.
 */
final readonly class DescuentoForm
{
    public const string MES = '/^\d{4}-(0[1-9]|1[0-2])$/';

    /** humretenempleados.ncuotas es un tinyint. */
    public const int MAX_CUOTAS = 120;

    private const int MAX_DESCRIPCION = 250;

    /**
     * @param  list<array{id: int, mes: string, valor: float, tipo_pago: string}>  $cuotas  id, el de la cuota guardada, o 0
     */
    public function __construct(
        public string $fecha,
        public int $contrato,
        public string $modo,
        public string $variable,
        public string $descripcion,
        public array $cuotas,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  fecha, contrato, modo, variable, descripcion, valor y cuotas
     *
     * @throws InvalidDescuento
     */
    public static function fromInput(array $input): self
    {
        $texto = static fn (string $campo): string => is_scalar($input[$campo] ?? null) ? trim((string) $input[$campo]) : '';
        $cuotas = [];
        foreach (array_values(is_array($input['cuotas'] ?? null) ? $input['cuotas'] : []) as $indice => $cuota) {
            $cuotas[] = self::cuota((array) $cuota, $indice + 1);
        }
        $form = new self($texto('fecha'), (int) $texto('contrato'), $texto('modo'), $texto('variable'), $texto('descripcion'), $cuotas);
        $form->revisar();
        if (abs((float) $texto('valor') - $form->valor()) >= 0.01) {
            throw new InvalidDescuento('Las cuotas suman $'.AuditDetail::amount($form->valor()).' y el valor es $'.AuditDetail::amount((float) $texto('valor')).'.', 'cuotas');
        }

        return $form;
    }

    /**
     * Uno nuevo en cuotas iguales, un mes después del otro. La última lleva lo que falta
     * por el redondeo.
     *
     * @throws InvalidDescuento
     */
    public static function enCuotas(string $fecha, int $contrato, string $modo, string $variable, string $descripcion, float $valor, int $cuotas, string $tipoPago): self
    {
        if ($valor <= 0) {
            throw new InvalidDescuento('El valor debe ser mayor que cero.', 'valor');
        }
        if ($cuotas < 1 || $cuotas > self::MAX_CUOTAS) {
            throw new InvalidDescuento('Escriba entre 1 y '.self::MAX_CUOTAS.' cuotas.', 'cuotas');
        }
        $igual = round($valor / $cuotas);
        $primero = new DateTimeImmutable(substr($fecha, 0, 7).'-01');
        $lineas = [];
        for ($numero = 0; $numero < $cuotas; $numero++) {
            $lineas[] = [
                'id' => 0, 'mes' => $primero->modify("+$numero month")->format('Y-m'),
                'valor' => $numero === $cuotas - 1 ? round($valor - $igual * $numero, 2) : $igual, 'tipo_pago' => $tipoPago,
            ];
        }
        $form = new self($fecha, $contrato, $modo, $variable, $descripcion, $lineas);
        $form->revisar();

        return $form;
    }

    public function valor(): float
    {
        return round(array_sum(array_column($this->cuotas, 'valor')), 2);
    }

    /** @throws InvalidDescuento */
    private function revisar(): void
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $this->fecha);
        $problema = match (true) {
            $fecha === false || $fecha->format('Y-m-d') !== $this->fecha => ['Escriba la fecha.', 'fecha'],
            $this->contrato <= 0 => ['Escoja el contrato.', 'contrato'],
            $this->variable === '' => ['Escoja la variable de descuento.', 'variable'],
            $this->descripcion === '' => ['Escriba la descripción.', 'descripcion'],
            mb_strlen($this->descripcion) > self::MAX_DESCRIPCION => ['La descripción puede tener hasta '.self::MAX_DESCRIPCION.' caracteres.', 'descripcion'],
            count($this->cuotas) > self::MAX_CUOTAS => ['Puede tener hasta '.self::MAX_CUOTAS.' cuotas.', 'cuotas'],
            default => null,
        };
        if ($problema !== null) {
            throw new InvalidDescuento(...$problema);
        }
        foreach ($this->cuotas as $indice => $cuota) {
            if ($cuota['valor'] <= 0) {
                throw new InvalidDescuento('La cuota '.($indice + 1).' debe ser mayor que cero.', 'cuotas');
            }
        }
    }

    /**
     * @param  array<array-key, mixed>  $cuota
     * @return array{id: int, mes: string, valor: float, tipo_pago: string}
     */
    private static function cuota(array $cuota, int $numero): array
    {
        $mes = is_string($cuota['mes'] ?? null) ? $cuota['mes'] : '';
        if (preg_match(self::MES, $mes) !== 1) {
            throw new InvalidDescuento("Escriba el mes de la cuota $numero.", 'cuotas');
        }

        return [
            'id' => (int) ($cuota['id'] ?? 0), 'mes' => $mes, 'valor' => is_numeric($cuota['valor'] ?? null) ? round((float) $cuota['valor'], 2) : 0.0,
            'tipo_pago' => is_scalar($cuota['tipo_pago'] ?? null) ? (string) $cuota['tipo_pago'] : '',
        ];
    }
}
