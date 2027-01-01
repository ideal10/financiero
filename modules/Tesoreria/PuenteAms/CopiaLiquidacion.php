<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use App\Database\MissingColumns;
use App\Money\Cents;
use App\Query;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\ReciboCaja\OrigenRecibo;
use mysqli;

/**
 * The copy financiero keeps of AMS's property tax documents, in the tables of
 * its old liquidations (`tesoliquidapredial`, `_det`, `_desc`), keyed by the
 * document's consecutive. The cash desk and its voucher read it, and it is
 * the only thing that writes it. AMS is the one that knows what is owed: the
 * copy is replaced with its answer before anything is collected.
 *
 * States: 'S' open, 'P' paid, 'N' annulled. The property's year
 * (`tesoprediosavaluos.pago`) follows it into and out of 'P'.
 *
 * Every method runs inside the caller's transaction. See docs/gaps.md,
 * "Retire the tesoliquidapredial mirror".
 */
final readonly class CopiaLiquidacion
{
    /**
     * The migrations add them too. `ams_revision` and `ams_huella`, the hash of
     * its content, are of the last message AMS sent (CopiaEnviada), and so is
     * `ams_estado`, the state it gave: a document collected here stays paid
     * meanwhile. `ams_synced_at` is the age of the copy.
     */
    public const array COLUMNS = [
        'ams_revision' => 'INT NULL',
        'ams_document_type' => 'VARCHAR(20) NULL',
        'ams_document_id' => 'CHAR(26) NULL',
        'ams_synced_at' => 'DATETIME NULL',
        'ams_huella' => 'CHAR(64) NULL',
        'ams_estado' => 'CHAR(1) NULL',
    ];

    public function __construct(private mysqli $connection)
    {
    }

    /** DDL ends an open transaction, so this goes before it. */
    public function ensureColumns(): void
    {
        MissingColumns::add($this->connection, 'tesoliquidapredial', self::COLUMNS);
    }

    /**
     * Holds the copy until the transaction ends, so nobody else collects the
     * document or changes it meanwhile.
     *
     * @return string|null its state, or null when there is no copy
     */
    public function lock(int $consecutive): ?string
    {
        $row = Query::select($this->connection, 'SELECT estado FROM tesoliquidapredial WHERE idpredial = ? FOR UPDATE', [(string) $consecutive])[0] ?? null;

        return $row === null ? null : (string) $row['estado'];
    }

    /**
     * The same as lock(), with what the last message of AMS left.
     *
     * @return array{state: string, revision: int|null, hash: string|null, document_id: string|null}|null null when there is no copy
     */
    public function lockVersion(int $consecutive): ?array
    {
        $row = Query::select($this->connection, 'SELECT estado, ams_revision, ams_huella, ams_document_id FROM tesoliquidapredial WHERE idpredial = ? FOR UPDATE', [(string) $consecutive])[0] ?? null;

        return $row === null ? null : [
            'state' => (string) $row['estado'],
            'revision' => $row['ams_revision'] === null ? null : (int) $row['ams_revision'],
            'hash' => $row['ams_huella'],
            'document_id' => $row['ams_document_id'],
        ];
    }

    /**
     * Keeps which message of AMS the copy is of.
     *
     * @param  'S'|'P'|'N'  $state  the one AMS gave, whatever the copy has
     */
    public function saveVersion(int $consecutive, int $revision, string $hash, string $state): void
    {
        Query::execute($this->connection, 'UPDATE tesoliquidapredial SET ams_revision = ?, ams_huella = ?, ams_estado = ?, ams_synced_at = NOW() WHERE idpredial = ?', [$revision, $hash, $state, (string) $consecutive]);
    }

    /**
     * Opens what an annulled receipt had collected, or annuls it when that is
     * the last thing AMS said of it: it was annulled while the receipt was on
     * its way.
     */
    public function reopen(int $consecutive): void
    {
        $state = Query::select($this->connection, 'SELECT ams_estado FROM tesoliquidapredial WHERE idpredial = ?', [(string) $consecutive])[0]['ams_estado'] ?? null;
        $this->mark($consecutive, $state === 'N' ? 'N' : 'S');
    }

    /** The type AMS gave the document, or null when the copy does not say. */
    public function documentType(int $consecutive): ?string
    {
        $type = Query::select($this->connection, 'SELECT ams_document_type FROM tesoliquidapredial WHERE idpredial = ?', [(string) $consecutive])[0]['ams_document_type'] ?? null;

        return $type === null ? null : (string) $type;
    }

    /**
     * Whether an active cash receipt collected the document. A receipt of an
     * agreement payment booked for AMS has the number of the payment, which may
     * be the same; that of one of the desk has the document's, which is its
     * `cierre`.
     */
    public function isCollected(int $consecutive): bool
    {
        return Query::select(
            $this->connection,
            "SELECT 1 FROM tesoreciboscaja WHERE id_recaudo = ? AND tipo = ? AND estado = 'S' AND (origen_tipo IS NULL OR origen_tipo <> ?
                OR EXISTS (SELECT 1 FROM tesoabono WHERE recibo = id_recibos AND cierre = id_recaudo)) LIMIT 1",
            [(string) $consecutive, TipoRecibo::PropertyTax->value, OrigenRecibo::AGREEMENT_PAYMENT],
        ) !== [];
    }

    /**
     * Writes the open document over its copy. What the document does not say
     * (its rates, who issued it, its ID) stays as it was, and so does the
     * revision: only AMS's own messages move it.
     */
    public function write(DocumentoPredial $document): void
    {
        $key = (string) $document->consecutive;
        $state = $this->lock($document->consecutive);
        if ($state !== null && $state !== 'S') {
            $this->mark($document->consecutive, 'S');
        }

        $interest = ['property_interest', 'fire_department_interest', 'environmental_interest'];
        $discounts = ['incentive_discount', 'property_interest_discount', 'fire_department_interest_discount', 'environmental_interest_discount'];
        $sum = static fn (string ...$amounts): string => Cents::toString(array_sum(array_map($document->sum(...), $amounts)));
        $columns = [
            'codigocatastral' => $document->cadastralCode,
            'fecha' => $document->issuedAt,
            'vigencia' => substr($document->issuedAt, 0, 4),
            'tercero' => $document->payer,
            'totaliquida' => Cents::toString($document->total),
            'totalpredial' => $sum('property'),
            'totalbomb' => $sum('fire_department'),
            'totalmedio' => $sum('environmental'),
            'totalinteres' => $sum(...$interest),
            'intpredial' => $sum('property_interest'),
            'intbomb' => $sum('fire_department_interest'),
            'intmedio' => $sum('environmental_interest'),
            'totaldescuentos' => $sum(...$discounts),
            'concepto' => $document->concept,
            'ord' => sprintf('%03d', $document->ownerOrder),
            'tot' => sprintf('%03d', $document->ownerTotal),
        ];
        if ($document->rates !== null || $state === null) {
            $columns += [
                'tasamora' => (string) ($document->rates['moratorium'] ?? 0),
                'descuento' => (string) ($document->rates['incentive'] ?? 0),
                'tasapredial' => (string) ($document->rates['tax'] ?? 0),
            ];
        }
        $columns += array_filter(['ams_document_type' => $document->type, 'ams_document_id' => $document->id], is_string(...));

        $user = $document->user
            ?? Query::select($this->connection, 'SELECT user FROM tesoliquidapredial_desc WHERE id_predial = ? LIMIT 1', [$key])[0]['user']
            ?? 'AMS';
        if ($state === null) {
            $columns += ['idpredial' => $key, 'estado' => 'S'];
            Query::execute(
                $this->connection,
                'INSERT INTO tesoliquidapredial ('.implode(', ', array_keys($columns)).', ams_synced_at) VALUES ('.str_repeat('?, ', count($columns)).'NOW())',
                array_values($columns),
            );
        } else {
            Query::execute(
                $this->connection,
                'UPDATE tesoliquidapredial SET '.implode(' = ?, ', array_keys($columns)).' = ?, ams_synced_at = NOW() WHERE idpredial = ?',
                [...array_values($columns), $key],
            );
        }
        // Also of a copy that was lost: years left behind by it would stop the new ones.
        Query::execute($this->connection, 'DELETE FROM tesoliquidapredial_det WHERE idpredial = ?', [$key]);
        Query::execute($this->connection, 'DELETE FROM tesoliquidapredial_desc WHERE id_predial = ?', [$key]);
        foreach ($document->years as $year) {
            $this->writeYear($document, $year, (string) $user);
        }
    }

    /**
     * Moves the copy to a state. Paid only changes the document, like the cash
     * desk always did; the other two reach its years too.
     *
     * @param  'S'|'P'|'N'  $state
     * @return bool false when there is no copy
     */
    public function mark(int $consecutive, string $state): bool
    {
        $before = $this->lock($consecutive);
        if ($before === null) {
            return false;
        }

        $key = (string) $consecutive;
        Query::execute($this->connection, 'UPDATE tesoliquidapredial SET estado = ? WHERE idpredial = ?', [$state, $key]);
        if ($state !== 'P') {
            Query::execute($this->connection, 'UPDATE tesoliquidapredial_det SET estado = ? WHERE idpredial = ?', [$state, $key]);
            Query::execute($this->connection, 'UPDATE tesoliquidapredial_desc SET estado = ? WHERE id_predial = ?', [$state, $key]);
        }
        // Only a change into or out of 'P' touches the property year's paid flag.
        if (($state === 'P') !== ($before === 'P')) {
            Query::execute(
                $this->connection,
                'UPDATE tesoprediosavaluos SET pago = ?
                  WHERE codigocatastral = (SELECT codigocatastral FROM tesoliquidapredial WHERE idpredial = ?)
                    AND vigencia IN (SELECT vigliquidada FROM tesoliquidapredial_det WHERE idpredial = ?)',
                [$state === 'P' ? 'S' : 'N', $key, $key],
            );
        }

        return true;
    }

    /**
     * @param  array<string, int|string>  $year
     */
    private function writeYear(DocumentoPredial $document, array $year, string $user): void
    {
        $amount = static fn (string $name): string => Cents::toString((int) $year[$name]);
        Query::execute(
            $this->connection,
            "INSERT INTO tesoliquidapredial_det
                (idpredial, vigliquidada, avaluo, tasav, predial, intpredial, bomberil, intbomb, medioambiente, intmedioambiente, descuentos, totaliquidavig, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S')",
            [
                (string) $document->consecutive, (string) $year['fiscal_year'], $year['appraisal'], $year['rate_per_mille'],
                $amount('property'), $amount('property_interest'), $amount('fire_department'), $amount('fire_department_interest'),
                $amount('environmental'), $amount('environmental_interest'), $amount('incentive_discount'), $amount('total'),
            ],
        );
        Query::execute(
            $this->connection,
            "INSERT INTO tesoliquidapredial_desc
                (id_predial, cod_catastral, vigencia, descuentointpredial, descuentointbomberil, descuentointambiental, val_alumbrado, cobro_papeleria, estado, user)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'S', ?)",
            [
                (string) $document->consecutive, $document->cadastralCode, (string) $year['fiscal_year'],
                $amount('property_interest_discount'), $amount('fire_department_interest_discount'), $amount('environmental_interest_discount'),
                $amount('street_lighting'), $amount('administrative_charge'), $user,
            ],
        );
    }
}
