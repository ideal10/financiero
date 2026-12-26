<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

use App\Query;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use mysqli;

/**
 * Lo recaudado en un día, de las tres fuentes que sumaba teso-cierrecaja.php y
 * en su orden: ingresos internos (`tesosinreciboscaja`), abonos a acuerdos de
 * pago (`tesoabono`) y recibos de caja (`tesoreciboscaja`).
 *
 * Usa mysqli para poder leer dentro de la transacción que guarda el cierre.
 *
 * Diferencias deliberadas, cada una con su prueba:
 * - los ingresos internos y los abonos suman en caja o en banco según donde
 *   entraron. Antes los internos no sumaban en ninguno, y los abonos, siempre en
 *   caja;
 * - los abonos anulados o reversados no suman;
 * - el recibo que legaliza los abonos de un acuerdo (`tesoabono.recibo`) se
 *   muestra y no suma: ese dinero ya se contó en cada abono;
 * - el ingreso de un abono es "ABONO"; antes quedaba el valor como código.
 */
final readonly class RecaudoDiaReader
{
    private const string CASH = 'caja';

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @param  string  $date  Y-m-d
     */
    public function read(string $date): RecaudoDia
    {
        $receipts = $this->receipts($date);
        $internal = $this->internalIncomes($date);
        $numbers = array_map(static fn (ReciboDia $receipt): int => $receipt->number, [...$receipts['active'], ...$receipts['annulled']]);

        return new RecaudoDia(
            $date,
            [...$internal['active'], ...$this->installments($date), ...$receipts['active']],
            [...$internal['annulled'], ...$receipts['annulled']],
            $numbers === [] ? null : min($numbers),
            $numbers === [] ? null : max($numbers),
        );
    }

    /**
     * @return array{active: list<ReciboDia>, annulled: list<ReciboDia>}
     */
    private function receipts(string $date): array
    {
        $rows = Query::select(
            $this->connection,
            "SELECT r.id_recibos, r.id_recaudo, r.tipo, r.descripcion, r.recaudado, r.valor, r.estado,
                    EXISTS (SELECT 1 FROM tesoabono a WHERE a.recibo = r.id_recibos AND a.estado = 'S' AND a.tipomovimiento = '201') AS legaliza_abonos
               FROM tesoreciboscaja r
              WHERE r.fecha = ? AND r.estado <> '' AND r.tipo_mov <> '301'
              ORDER BY r.id_recibos",
            [$date],
        );
        // Por llave: recorrer otra vez los recibos por fecha, que no tiene índice, es lento.
        $of = static fn (TipoRecibo $type, string $column): array => array_values(array_unique(array_map(
            static fn (array $row): int => (int) $row[$column],
            array_filter($rows, static fn (array $row): bool => (string) $row['tipo'] === $type->value),
        )));
        $own = $this->lines('tesoreciboscaja_det', $of(TipoRecibo::Other, 'id_recibos'));
        $propertyTax = $this->settled(
            'SELECT idpredial AS liquidacion, SUM(predial) AS predial, SUM(bomberil) AS bomberil, SUM(medioambiente) AS medioambiente, SUM(intpredial) AS intpredial,
                    SUM(intbomb) AS intbomb, SUM(intmedioambiente) AS intmedioambiente, SUM(descuentos) AS descuentos
               FROM tesoliquidapredial_det WHERE idpredial IN (%s) GROUP BY idpredial',
            $of(TipoRecibo::PropertyTax, 'id_recaudo'),
        );
        // La llave es (liquidación, estado): si hubiera dos filas, solo una.
        $industry = $this->settled(
            'SELECT id_industria AS liquidacion, industria, retenciones, sanciones, intereses, avisos, bomberil FROM tesoindustria_det WHERE id_industria IN (%s) ORDER BY estado',
            $of(TipoRecibo::IndustryAndCommerce, 'id_recaudo'),
        );

        $found = ['active' => [], 'annulled' => []];
        foreach ($rows as $row) {
            $number = (int) $row['id_recibos'];
            $value = round((float) $row['valor'], 2);
            $type = TipoRecibo::tryFrom((string) $row['tipo']);
            [$category, $lines] = match ($type) {
                TipoRecibo::PropertyTax => [ReciboDia::PROPERTY_TAX, DesgloseRecibo::propertyTax($value, $propertyTax[(int) $row['id_recaudo']] ?? null)],
                TipoRecibo::IndustryAndCommerce => [ReciboDia::INDUSTRY_AND_COMMERCE, DesgloseRecibo::industryAndCommerce($value, $industry[(int) $row['id_recaudo']] ?? null)],
                default => [ReciboDia::OTHER, DesgloseRecibo::own($value, $own[$number] ?? [])],
            };
            $found[$row['estado'] === 'S' ? 'active' : 'annulled'][] = new ReciboDia(
                $number,
                (string) (int) $row['id_recaudo'],
                TipoRecibo::labelOf((string) $row['tipo']),
                $category,
                (string) $row['descripcion'],
                $row['recaudado'] === self::CASH,
                $value,
                $lines,
                (int) $row['legaliza_abonos'] === 0,
            );
        }

        return $found;
    }

    /**
     * @return array{active: list<ReciboDia>, annulled: list<ReciboDia>}
     */
    private function internalIncomes(string $date): array
    {
        $rows = Query::select(
            $this->connection,
            "SELECT r.id_recibos, r.id_recaudo, r.recaudado, r.valor, r.estado, r.concepto,
                    (SELECT MAX(l.concepto) FROM tesosinrecaudos l WHERE l.id_recaudo = r.id_recaudo) AS concepto_liquidacion
               FROM tesosinreciboscaja r
              WHERE r.fecha = ? AND r.estado <> '' AND r.tipo_mov <> '301'
              ORDER BY r.id_recibos",
            [$date],
        );
        $lines = $this->lines('tesosinreciboscaja_det', array_map(static fn (array $row): int => (int) $row['id_recibos'], $rows));

        $found = ['active' => [], 'annulled' => []];
        foreach ($rows as $row) {
            $value = round((float) $row['valor'], 2);
            $found[$row['estado'] === 'S' ? 'active' : 'annulled'][] = new ReciboDia(
                (int) $row['id_recibos'],
                (string) (int) $row['id_recaudo'],
                'Ingresos internos',
                ReciboDia::OTHER,
                (string) ($row['concepto'] !== '' ? $row['concepto'] : $row['concepto_liquidacion']),
                $row['recaudado'] === self::CASH,
                $value,
                DesgloseRecibo::own($value, $lines[(int) $row['id_recibos']] ?? []),
            );
        }

        return $found;
    }

    /**
     * Los abonos siguen en "otros" y no en predial, como en los cierres ya hechos.
     *
     * @return list<ReciboDia>
     */
    private function installments(string $date): array
    {
        return array_map(static function (array $row): ReciboDia {
            $value = round((float) $row['valortotal'], 2);

            return new ReciboDia(
                (int) $row['id_abono'],
                (string) $row['idacuerdo'],
                'Abono a acuerdo',
                ReciboDia::OTHER,
                (string) $row['concepto'],
                $row['recaudado'] === self::CASH,
                $value,
                DesgloseRecibo::own($value, [['ABONO', 'ABONOS A ACUERDOS DE PAGO DE PREDIAL', $value]]),
            );
        }, Query::select(
            $this->connection,
            "SELECT id_abono, idacuerdo, recaudado, valortotal, concepto FROM tesoabono WHERE fecha = ? AND estado = 'S' AND tipomovimiento = '201' ORDER BY id_abono",
            [$date],
        ));
    }

    /**
     * Los ingresos que traen los recibos, con su nombre aunque el ingreso ya no
     * esté activo.
     *
     * @param  'tesoreciboscaja_det'|'tesosinreciboscaja_det'  $table
     * @param  list<int>  $numbers
     * @return array<int, list<array{0: string, 1: string, 2: float}>>  por número de recibo
     */
    private function lines(string $table, array $numbers): array
    {
        $lines = [];
        foreach ($this->in("SELECT d.id_recibos, d.ingreso, d.valor, i.nombre FROM {$table} d LEFT JOIN tesoingresos i ON i.codigo = d.ingreso WHERE d.id_recibos IN (%s) ORDER BY d.id_det", $numbers) as $row) {
            $lines[(int) $row['id_recibos']][] = [(string) $row['ingreso'], (string) $row['nombre'], (float) $row['valor']];
        }

        return $lines;
    }

    /**
     * @param  string  $sql  con %s donde van los números, y la liquidación en `liquidacion`
     * @param  list<int>  $settlements
     * @return array<int, array<string, mixed>>  por liquidación
     */
    private function settled(string $sql, array $settlements): array
    {
        return array_column($this->in($sql, $settlements), null, 'liquidacion');
    }

    /**
     * @param  list<int>  $values
     * @return list<array<string, mixed>>
     */
    private function in(string $sql, array $values): array
    {
        return $values === [] ? [] : Query::select($this->connection, sprintf($sql, implode(', ', array_fill(0, count($values), '?'))), $values);
    }
}
