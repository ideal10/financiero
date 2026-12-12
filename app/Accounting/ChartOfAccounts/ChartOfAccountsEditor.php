<?php

declare(strict_types=1);

namespace App\Accounting\ChartOfAccounts;

/**
 * Crear and Ver of Catálogo de cuentas NICSP: checks a new code, creates the
 * account and updates its name and nature. Every rule is checked again when
 * saving, whatever the screen checked before.
 *
 *     $editor = new ChartOfAccountsEditor(new ChartOfAccountsRepository($connection));
 *     $editor->create('111005001', 'BANCO UNO', 'DEBITO');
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
    public function create(string $code, string $name, string $nature): array
    {
        $code = trim($code);
        $classified = $this->check($code);
        $account = ['code' => $code, 'name' => self::validName($name), 'nature' => self::validNature($nature), 'type' => $classified['type']];
        $this->repository->insert($account);

        return $account;
    }

    /**
     * Changes the name and the nature of an account; its code and type stay.
     *
     * @throws InvalidAccount when the account does not exist or the name or the nature is not valid
     */
    public function update(string $code, string $name, string $nature): void
    {
        $code = trim($code);
        $name = self::validName($name);
        $nature = self::validNature($nature);
        if ($this->repository->find($code) === null) {
            throw new InvalidAccount('Información de cuenta contable no encontrada');
        }

        $this->repository->update($code, $name, $nature);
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
