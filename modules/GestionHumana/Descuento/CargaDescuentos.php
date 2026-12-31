<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use App\Audit\AuditContext;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use PhpOffice\PhpSpreadsheet\Calculation\Exception as CalculationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Crea los descuentos de un Excel hecho con PlantillaDescuentosSpreadsheet. La fila que no
 * se puede guardar se devuelve con su motivo, y las demás se guardan. Si algo falla, no se
 * guarda ninguna.
 */
final readonly class CargaDescuentos
{
    public const int PRIMERA_FILA = 4;

    public const int MAX_FILAS = 1000;

    /** En el orden de la plantilla. */
    private const array CAMPOS = ['contrato', 'valor', 'cuotas', 'modo de pago', 'variable de descuento', 'tipo de pago', 'descripción'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{guardados: int, rechazados: list<array{fila: int, contrato: string, motivo: string}>}
     *
     * @throws InvalidDescuento si el archivo no trae filas o trae demasiadas
     */
    public function cargar(Spreadsheet $libro, DateTimeImmutable $hoy, AuditContext $auditoria): array
    {
        $filas = $this->filas($libro->getSheet(0));
        if ($filas === []) {
            throw new InvalidDescuento('El archivo no tiene descuentos desde la fila '.self::PRIMERA_FILA.'.');
        }
        if (count($filas) > self::MAX_FILAS) {
            throw new InvalidDescuento('El archivo puede tener hasta '.self::MAX_FILAS.' filas.');
        }

        return $this->db->transaction(function () use ($filas, $hoy, $auditoria): array {
            $recorder = new DescuentoRecorder($this->db);
            $rechazados = [];
            foreach ($filas as $numero => $celdas) {
                try {
                    $recorder->crear($this->form($celdas, $hoy), $auditoria);
                } catch (InvalidDescuento $error) {
                    $rechazados[] = ['fila' => $numero, 'contrato' => $celdas[0], 'motivo' => $error->getMessage()];
                }
            }

            return ['guardados' => count($filas) - count($rechazados), 'rechazados' => $rechazados];
        });
    }

    /**
     * @param  list<string>  $celdas
     *
     * @throws InvalidDescuento
     */
    private function form(array $celdas, DateTimeImmutable $hoy): DescuentoForm
    {
        $vacias = array_keys(array_filter($celdas, static fn (string $celda): bool => $celda === ''));
        if ($vacias !== []) {
            throw new InvalidDescuento('Falta: '.implode(', ', array_map(static fn (int $indice): string => self::CAMPOS[$indice], $vacias)).'.');
        }
        [$contrato, $valor, $cuotas, $modo, $variable, $tipoPago, $descripcion] = $celdas;
        foreach ([$contrato, $valor, $cuotas] as $indice => $numero) {
            if (! is_numeric($numero)) {
                throw new InvalidDescuento('No es un número: '.self::CAMPOS[$indice]." «{$numero}».");
            }
        }

        return DescuentoForm::enCuotas($hoy->format('Y-m-d'), (int) $contrato, mb_strtoupper($modo), $variable, mb_strtoupper($descripcion), round((float) $valor, 2), (int) $cuotas, $tipoPago);
    }

    /** @return array<int, list<string>>  número de fila => celdas; las filas vacías no salen */
    private function filas(Worksheet $hoja): array
    {
        $filas = [];
        for ($numero = self::PRIMERA_FILA, $ultima = $hoja->getHighestDataRow(); $numero <= $ultima; $numero++) {
            $celdas = array_map(static fn (string $columna): string => self::texto($hoja, $columna.$numero), range('A', 'G'));
            if (implode('', $celdas) !== '') {
                $filas[$numero] = $celdas;
            }
        }

        return $filas;
    }

    private static function texto(Worksheet $hoja, string $celda): string
    {
        try {
            $valor = $hoja->getCell($celda)->getCalculatedValue();
        } catch (CalculationException) {
            return '';
        }

        return is_scalar($valor) ? trim((string) $valor) : trim((string) $hoja->getCell($celda)->getFormattedValue());
    }
}
