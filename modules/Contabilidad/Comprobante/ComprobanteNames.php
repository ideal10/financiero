<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The account, third party and cost center names the voucher screen shows
 * next to each code, read as the legacy ComprobanteModel and `getTercero()`
 * read them. Each name is read once.
 */
final class ComprobanteNames
{
    /** @var array<string, string|null> */
    private array $auxiliaryAccountNames = [];

    /** @var array<string, string|null> */
    private array $thirdPartyNames = [];

    /** @var array<string, string|null> */
    private array $costCenterNames = [];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The name of the auxiliary account with this code, whatever its status,
     * or null when there is none.
     */
    public function auxiliaryAccount(string $account): ?string
    {
        if (! array_key_exists($account, $this->auxiliaryAccountNames)) {
            $rows = $this->rows($this->db->table('cuentasnicsp')->select('nombre')->where('cuenta', $account)->where('tipo', 'Auxiliar'));
            $this->auxiliaryAccountNames[$account] = isset($rows[0]) ? (string) $rows[0]['nombre'] : null;
        }

        return $this->auxiliaryAccountNames[$account];
    }

    /**
     * The name and type ('Auxiliar', 'Mayor'…) of the account with this
     * code, whatever its status, or null when there is none.
     *
     * @return array{name: string, type: string}|null
     */
    public function account(string $account): ?array
    {
        $rows = $this->rows($this->db->table('cuentasnicsp')->select('nombre', 'tipo')->where('cuenta', $account));

        return isset($rows[0]) ? ['name' => (string) $rows[0]['nombre'], 'type' => (string) $rows[0]['tipo']] : null;
    }

    /**
     * The company name, else the four name parts, with runs of spaces
     * collapsed; null when there is no third party with this document.
     */
    public function thirdParty(string $document): ?string
    {
        if (! array_key_exists($document, $this->thirdPartyNames)) {
            $rows = $this->rows(
                $this->db->table('terceros')
                    ->selectRaw("CASE WHEN razonsocial IS NULL OR razonsocial = ''
                        THEN CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2)
                        ELSE razonsocial END AS nombre")
                    ->where('cedulanit', $document),
            );
            $this->thirdPartyNames[$document] = isset($rows[0])
                ? (string) preg_replace('/\s+/', ' ', trim((string) $rows[0]['nombre']))
                : null;
        }

        return $this->thirdPartyNames[$document];
    }

    /**
     * The name of the cost center with this id, whatever its status, or null
     * when there is none.
     */
    public function costCenter(string $id): ?string
    {
        if (! array_key_exists($id, $this->costCenterNames)) {
            $rows = $this->rows($this->db->table('centrocosto')->select('nombre')->where('id_cc', $id));
            $this->costCenterNames[$id] = isset($rows[0]) ? (string) $rows[0]['nombre'] : null;
        }

        return $this->costCenterNames[$id];
    }

    /**
     * The name of the user with this document (`usuarios`), empty when there
     * is none.
     */
    public function user(string $document): string
    {
        $rows = $this->rows($this->db->table('usuarios')->select('nom_usu')->where('cc_usu', $document)->limit(1));

        return (string) ($rows[0]['nom_usu'] ?? '');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }
}
