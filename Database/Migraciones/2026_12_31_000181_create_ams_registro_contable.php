<?php
/**
 * Crea `ams_registro_contable`, el registro de lo que se contabiliza para AMS
 * (Modules\Tesoreria\PuenteAms\RegistroContable), y le pasa lo que ya tienen
 * los registros anteriores (RegistroAnterior).
 *
 * El paso solo sirve para comparar con AMS: al contabilizar o reversar, lo que
 * falte se toma del registro anterior. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(\Modules\Tesoreria\PuenteAms\RegistroContable::CREATE_TABLE, []);

        $receipt = ['{"id_recibos":', 'v.id_recibos', '}'];
        $this->fill('ams_electronic_payment_vouchers', "'electronic_payment'", 'v.electronic_payment_id', $receipt, 'tesoreciboscaja', 'c.id_recibos = v.id_recibos', 'c.valor');
        $this->fill('ams_ica_payment_vouchers', "'ica_electronic_payment'", "CONCAT(v.electronic_payment_id, ':', v.id_industria, ':', v.installment)", $receipt, 'tesoreciboscaja', 'c.id_recibos = v.id_recibos', 'c.valor');
        $this->fill('ams_agreement_payment_vouchers', "'agreement_payment'", 'v.payment_consecutive', $receipt, 'comprobante_cab', 'c.tipo_comp = 34 AND c.numerotipo = v.payment_consecutive', 'c.total_debito');

        $voucher = ['{"tipo_comp":', 'v.tipo_comp', ',"numerotipo":', 'v.numerotipo', '}'];
        $isVoucher = 'c.tipo_comp = v.tipo_comp AND c.numerotipo = v.numerotipo';
        $this->fill('ams_settlement_vouchers', "CASE v.tipo_comp WHEN 18 THEN 'forgiveness' WHEN 32 THEN 'exoneration' ELSE 'exemption' END", 'v.ams_consecutive', $voucher, 'comprobante_cab', $isVoucher, 'c.total_debito');

        // The key names the document and its cycle: `declaration:01J…:voucher:0` (DocumentoContable::icaPosting()).
        $isNamed = "v.posting_key REGEXP '^[^:]{1,40}:.+:voucher:[0-9]{1,9}$'";
        $this->fill(
            'ams_ica_tax_postings',
            "IF({$isNamed}, SUBSTRING_INDEX(v.posting_key, ':', 1), 'ica_tax_posting')",
            "IF({$isNamed}, SUBSTRING_INDEX(SUBSTRING(v.posting_key, LOCATE(':', v.posting_key) + 1), ':voucher:', 1), v.posting_key)",
            $voucher,
            'comprobante_cab',
            $isVoucher,
            'c.total_debito',
            "IF({$isNamed}, SUBSTRING_INDEX(v.posting_key, ':', -1), 0)",
            // What a void wrote is not a booking: it ended the one it names.
            "v.operation <> 'void'"
        );
    }

    /**
     * @param list<string> $reference  the pieces of the JSON, literals and columns in turn
     */
    private function fill(string $table, string $type, string $document, array $reference, string $joined, string $on, string $amount, ?string $cycle = null, string $where = '1 = 1'): void
    {
        if (! $this->schema->tableExists($table)) {
            return;
        }
        // A registry of an installation that never booked a second cycle does not have these yet.
        $cycle ??= $this->schema->columnExists($table, 'booking_cycle') ? 'v.booking_cycle' : '0';
        $reversedAt = $this->schema->columnExists($table, 'reversed_at') ? 'v.reversed_at' : 'NULL';
        $json = implode(', ', array_map(fn (string $piece): string => str_starts_with($piece, 'v.') ? $piece : "'{$piece}'", $reference));

        $this->con->update(
            "INSERT IGNORE INTO ams_registro_contable (tipo_documento, documento, ciclo, referencia, valor, fecha, creado_en, reversado_en)
             SELECT {$type}, {$document}, {$cycle}, CONCAT({$json}), {$amount}, c.fecha, v.created_at, {$reversedAt}
               FROM {$table} v LEFT JOIN {$joined} c ON {$on}
              WHERE {$where}",
            []
        );
    }

    public function down(){}
};
