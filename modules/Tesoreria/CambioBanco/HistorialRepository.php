<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Identity\User;
use App\Identity\UserDirectory;
use Illuminate\Database\Connection;

/**
 * Lee los cambios de banco hechos (`tesocambios_banco`).
 */
final class HistorialRepository
{
    public const string TABLE = 'tesocambios_banco';

    public function __construct(private readonly Connection $db, private readonly UserDirectory $users)
    {
    }

    /**
     * Los cambios de un documento, del primero al último.
     *
     * @return list<CambioRegistrado>
     */
    public function of(TipoDocumento $type, int $number): array
    {
        return $this->records($this->db->table(self::TABLE)->where('tipo', $type->value)->where('numero', $number)->orderBy('orden')->get()->all());
    }

    /**
     * Una página, del cambio más nuevo al más viejo, y cuántos son.
     *
     * @return array{rows: list<CambioRegistrado>, total: int}
     */
    public function search(HistorialSearch $search): array
    {
        $query = $this->db->table(self::TABLE);
        if ($search->number !== null) {
            // Con el tipo escogido, solo el de ese tipo: los números se repiten entre tipos.
            $query->where('numero', $search->number);
        }
        if ($search->type !== null) {
            $query->where('tipo', $search->type->value);
        }
        if ($search->number === null && $search->text !== '') {
            $query->where(function ($query) use ($search): void {
                foreach (['causa', 'usuario', 'cuenta_ant', 'cuenta_nueva', 'numero_ant', 'numero_nuevo', 'referencia_ant', 'referencia_nueva'] as $column) {
                    $query->orWhere($column, 'like', '%'.addcslashes($search->text, '\\%_').'%');
                }
            });
        }
        if ($search->isDateRangeApplied()) {
            if ($search->dateFrom !== '') {
                $query->where('fecha', '>=', $search->dateFrom);
            }
            if ($search->dateTo !== '') {
                $query->where('fecha', '<=', $search->dateTo.' 23:59:59');
            }
        }
        $total = (clone $query)->count();
        $query->orderByDesc('fecha')->orderByDesc('id');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return ['rows' => $this->records($query->get()->all()), 'total' => $total];
    }

    /**
     * Con el nombre de quien hizo cada cambio. Los egresos anteriores guardaban
     * su usuario y no su documento.
     *
     * @param  array<array-key, object>  $rows
     * @return list<CambioRegistrado>
     */
    private function records(array $rows): array
    {
        $codes = array_values(array_unique(array_filter(array_map(static fn (object $row): string => (string) $row->usuario, $rows))));
        $byDocument = $codes === [] ? [] : $this->users->manyByDocuments($codes);
        $logins = array_values(array_filter($codes, static fn (string $code): bool => ! isset($byDocument[$code])));
        $byLogin = $logins === [] ? [] : $this->users->manyByUsernames($logins);

        return array_values(array_map(static function (object $row) use ($byDocument, $byLogin): CambioRegistrado {
            $user = $byDocument[(string) $row->usuario] ?? $byLogin[(string) $row->usuario] ?? null;

            return CambioRegistrado::fromRow($row, $user instanceof User && $user->displayName !== '' ? $user->displayName : (string) $row->usuario);
        }, $rows));
    }
}
