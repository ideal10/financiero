<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;

/**
 * What AMS reads and writes of third parties (`terceros`), for its `parties`
 * table, which mirrors them: `terceros` stays the primary copy of the shared
 * fields (see TerceroRecord). Used by api/terceros-save.php,
 * api/terceros-records.php and api/terceros-fingerprints.php.
 *
 * A save goes through TerceroRecorder, so it is checked and stored as the
 * Tercero contribuyente screen does, with the same audit entry
 * (`gen_auditoria`, under the AMS user's document). Differences from the
 * screen, each with a test:
 * - one call creates or updates, by document;
 * - an update starts from the stored third party, so a field AMS leaves out
 *   keeps its value; the supplier and employee types and the bank accounts
 *   are always kept, as AMS does not manage them;
 * - an update with `expected_fingerprint` is refused when the third party
 *   changed here since AMS read it, and one with another `document_type`
 *   is refused too (TerceroConflict, with the third party as it is);
 * - nothing is written to `auditoria`: AMS has no menu option.
 */
final readonly class TerceroBridge
{
    /** The most third parties one records() or fingerprints() call returns. */
    public const int MAX_PAGE = 1000;

    public const string CHANGED = 'El tercero cambió en Financiero desde la última vez que AMS lo leyó.';

    public const string OTHER_DOCUMENT_TYPE = 'El tercero ya existe en Financiero con otro tipo de documento.';

    /** The AMS keys a save takes, and the TerceroForm keys they fill. */
    private const array INPUT = [
        'person_type' => 'person_type', 'tax_regime' => 'regime', 'document_type' => 'document_type', 'identification_number' => 'document',
        'first_name' => 'first_name', 'middle_name' => 'middle_name', 'first_surname' => 'surname', 'second_surname' => 'second_surname',
        'business_name' => 'company_name', 'address' => 'address', 'phone' => 'phone', 'mobile_phone' => 'mobile', 'email' => 'email',
        'website' => 'website', 'department_code' => 'department', 'municipality_code' => 'municipality', 'is_taxpayer' => 'is_taxpayer',
    ];

    public function __construct(private Connection $db)
    {
    }

    /**
     * Creates the third party of `identification_number`, or updates it.
     *
     * @param  array<string, mixed>  $input  the keys of INPUT (`person_type` is `legal` or `natural`), optional
     *                                       `expected_fingerprint` and `user_document` (the AMS user, for the audit)
     * @return array{created: bool, tercero: TerceroRecord}
     *
     * @throws InvalidTercero
     * @throws TerceroConflict
     */
    public function save(array $input, string $ipAddress, string $now): array
    {
        $document = is_scalar($input['identification_number'] ?? null) ? trim((string) $input['identification_number']) : '';
        if ($document === '') {
            throw new InvalidTercero('Falta el campo identification_number.');
        }
        $userDocument = is_scalar($input['user_document'] ?? null) && trim((string) $input['user_document']) !== '' ? trim((string) $input['user_document']) : 'AMS';
        $audit = new AuditoriaTercero(new AuditContext(0, 0, 0, $ipAddress, $now), $userDocument, 'AMS', 'AMS');
        $recorder = new TerceroRecorder($this->db, new TerceroCatalog($this->db));

        return $this->db->transaction(function () use ($input, $document, $audit, $recorder): array {
            $stored = $this->db->table('terceros')->select(TerceroRecord::COLUMNS)->where('cedulanit', $document)->lockForUpdate()->first();

            if ($stored === null) {
                $id = $recorder->create(TerceroForm::fromInput(self::formInput($input)), $audit);

                return ['created' => true, 'tercero' => $this->record($id)];
            }

            $current = TerceroRecord::fromRow($stored);
            $expected = $input['expected_fingerprint'] ?? null;
            if (is_string($expected) && $expected !== '' && ! hash_equals($current->fingerprint(), $expected)) {
                throw new TerceroConflict(self::CHANGED, $current);
            }
            if (isset($input['document_type']) && is_scalar($input['document_type']) && trim((string) $input['document_type']) !== $current->fields['document_type']) {
                throw new TerceroConflict(self::OTHER_DOCUMENT_TYPE, $current);
            }

            $id = (int) $stored->id_tercero;
            $query = new TerceroQuery($this->db);
            $edited = $query->find($id) ?? [];
            $form = TerceroForm::fromInput([
                ...self::storedInput($edited),
                ...self::formInput($input),
            ], $query->identity($id));
            $recorder->update($id, $form, $audit, replaceAccounts: false);

            return ['created' => false, 'tercero' => $this->record($id)];
        });
    }

    /**
     * The third parties of the given documents; the ones not found are left out.
     *
     * @param  list<string>  $documents
     * @return list<TerceroRecord>
     */
    public function records(array $documents): array
    {
        $documents = array_values(array_unique(array_filter(array_map('trim', $documents), static fn (string $document): bool => $document !== '')));
        if ($documents === []) {
            return [];
        }

        return $this->db->table('terceros')
            ->select(TerceroRecord::COLUMNS)
            ->whereIn('cedulanit', array_slice($documents, 0, self::MAX_PAGE))
            ->orderBy('cedulanit')
            ->get()
            ->map(static fn (object $row): TerceroRecord => TerceroRecord::fromRow($row))
            ->all();
    }

    /**
     * One page of every third party's fingerprint, by document, after `$after`.
     *
     * @return array{items: list<array{identification_number: string, fingerprint: string}>, next_after: string|null}
     */
    public function fingerprints(?string $after, int $limit): array
    {
        $limit = max(1, min(self::MAX_PAGE, $limit));
        $query = $this->db->table('terceros')->select(TerceroRecord::COLUMNS)->orderBy('cedulanit')->limit($limit);
        if ($after !== null && $after !== '') {
            $query->where('cedulanit', '>', $after);
        }

        $rows = $query->get();
        $items = $rows->map(static function (object $row): array {
            $record = TerceroRecord::fromRow($row);

            return ['identification_number' => (string) $row->cedulanit, 'fingerprint' => $record->fingerprint()];
        })->all();

        return ['items' => $items, 'next_after' => count($items) === $limit ? (string) $rows->last()->cedulanit : null];
    }

    private function record(int $id): TerceroRecord
    {
        return TerceroRecord::fromRow($this->db->table('terceros')->select(TerceroRecord::COLUMNS)->where('id_tercero', $id)->first());
    }

    /**
     * The TerceroForm input of the AMS keys that were sent.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private static function formInput(array $input): array
    {
        $form = [];
        foreach (self::INPUT as $key => $formKey) {
            if (! array_key_exists($key, $input) || ! (is_scalar($input[$key]) || $input[$key] === null)) {
                continue;
            }
            $value = $input[$key];
            $form[$formKey] = match ($key) {
                'person_type' => match ($value) {
                    'legal' => (string) TerceroForm::LEGAL,
                    'natural' => (string) TerceroForm::NATURAL,
                    default => '',
                },
                'is_taxpayer' => $value === true || in_array((string) $value, ['1', 'true'], true) ? '1' : '0',
                default => (string) $value,
            };
        }

        return $form;
    }

    /**
     * The TerceroForm input of a stored third party (TerceroQuery::find()),
     * which an update starts from.
     *
     * @param  array<string, mixed>  $stored
     * @return array<string, string>
     */
    private static function storedInput(array $stored): array
    {
        if ($stored === []) {
            return [];
        }

        return [
            'regime' => (string) $stored['regime'], 'first_name' => $stored['firstName'], 'middle_name' => $stored['middleName'],
            'surname' => $stored['surname'], 'second_surname' => $stored['secondSurname'], 'company_name' => $stored['companyName'],
            'address' => $stored['address'], 'phone' => $stored['phone'], 'mobile' => $stored['mobile'], 'email' => $stored['email'],
            'website' => $stored['website'], 'department' => $stored['department'], 'municipality' => $stored['municipality'],
            'is_taxpayer' => $stored['isTaxpayer'] ? '1' : '0', 'is_supplier' => $stored['isSupplier'] ? '1' : '0',
            'is_employee' => $stored['isEmployee'] ? '1' : '0',
        ];
    }
}
