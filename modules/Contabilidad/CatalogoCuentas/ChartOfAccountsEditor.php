<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

use App\Audit\AuditContext;

/**
 * The changes of Catálogo de cuentas NICSP: Crear checks a new code and
 * creates the account, Ver updates its name and nature, and Buscar
 * deactivates (Anular) or deletes (Eliminar) it. Every rule is checked again
 * when saving, whatever the screen checked before. With an AuditContext each
 * change is logged in the audit log (ChartOfAccountsAudit) in the same
 * transaction, so neither is kept without the other.
 *
 *     $editor = new ChartOfAccountsEditor(new ChartOfAccountsRepository($connection));
 *     $editor->create('111005001', 'BANCO UNO', 'DEBITO', $auditContext);
 */
final readonly class ChartOfAccountsEditor
{
    public const string DEBIT = 'DEBITO';

    public const string CREDIT = 'CREDITO';

    public const string MAYOR = 'Mayor';

    public const string AUXILIARY = 'Auxiliar';

    public function __construct(private ChartOfAccountsRepository $repository)
    {
    }

    /**
     * The nature and type a new account with this code gets.
     *
     * @return array{nature: string, type: string}
     *
     * @throws InvalidAccount when the code cannot be a new account
     */
    public function check(string $code): array
    {
        $rules = NewAccountRules::classify(trim($code), $this->repository->levels(), $this->repository->exists(...));

        return ['nature' => $rules['nature'], 'type' => $rules['type']];
    }

    /**
     * Creates an active account. Its type comes from its code; the Mayor
     * accounts take neither cost center nor third party, the auxiliary ones
     * take both, as on the legacy screen.
     *
     * @return array{code: string, name: string, nature: string, type: string}
     *
     * @throws InvalidAccount when the code, the name or the nature is not valid
     */
    public function create(string $code, string $name, string $nature, ?AuditContext $audit = null): array
    {
        $code = trim($code);
        $classified = $this->check($code);
        $account = ['code' => $code, 'name' => self::validName($name), 'nature' => self::validNature($nature), 'type' => $classified['type']];
        $takesDetail = $account['type'] === self::AUXILIARY ? 'S' : 'N';

        return $this->repository->transaction(function () use ($account, $takesDetail, $audit): array {
            $this->repository->insert($account);
            $stored = [...$account, 'status' => 'S', 'cost_center' => $takesDetail, 'third_party' => $takesDetail];

            return [$account, $audit === null ? null : ChartOfAccountsAudit::created($audit, $stored)];
        });
    }

    /**
     * Changes the name and the nature of an account; its code and type stay.
     * Saving it unchanged logs nothing.
     *
     * @throws InvalidAccount when the account does not exist or the name or the nature is not valid
     */
    public function update(string $code, string $name, string $nature, ?AuditContext $audit = null): void
    {
        $code = trim($code);
        $name = self::validName($name);
        $nature = self::validNature($nature);
        $before = $this->stored($code);
        $changed = $before['name'] !== $name || $before['nature'] !== $nature;

        $this->repository->transaction(function () use ($code, $name, $nature, $before, $changed, $audit): array {
            $this->repository->update($code, $name, $nature);

            return [null, $audit === null || ! $changed ? null : ChartOfAccountsAudit::edited($audit, $before, $name, $nature)];
        });
    }

    /**
     * Anular: the account stays in the chart, inactive.
     *
     * @throws InvalidAccount when the account does not exist
     */
    public function deactivate(string $code, ?AuditContext $audit = null): void
    {
        $before = $this->stored(trim($code));

        $this->repository->transaction(function () use ($before, $audit): array {
            $this->repository->deactivate($before['code']);

            return [null, $audit === null ? null : ChartOfAccountsAudit::deactivated($audit, $before)];
        });
    }

    /**
     * Eliminar: removes the account unless a voucher line or an accounting
     * concept uses it.
     *
     * @return bool whether it was removed
     *
     * @throws InvalidAccount when the account does not exist
     */
    public function delete(string $code, ?AuditContext $audit = null): bool
    {
        $before = $this->stored(trim($code));

        return $this->repository->transaction(function () use ($before, $audit): array {
            $deleted = $this->repository->delete($before['code']);

            return [$deleted, $audit === null || ! $deleted ? null : ChartOfAccountsAudit::deleted($audit, $before)];
        });
    }

    /**
     * @return array{code: string, name: string, nature: string, type: string, status: string, cost_center: string, third_party: string}
     *
     * @throws InvalidAccount when the account does not exist
     */
    private function stored(string $code): array
    {
        return $this->repository->find($code) ?? throw new InvalidAccount('Información de cuenta contable no encontrada');
    }

    /**
     * The name trimmed, with its inner spaces collapsed.
     */
    private static function validName(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        if ($name === '') {
            throw new InvalidAccount('Todos los campos con (*) son obligatorios');
        }
        if (mb_strlen($name) > 400) {
            throw new InvalidAccount('La descripción no puede tener más de 400 caracteres');
        }

        return $name;
    }

    private static function validNature(string $nature): string
    {
        $nature = strtoupper(trim($nature));
        if (! in_array($nature, [self::DEBIT, self::CREDIT], true)) {
            throw new InvalidAccount('Todos los campos con (*) son obligatorios');
        }

        return $nature;
    }
}
