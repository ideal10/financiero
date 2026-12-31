<?php

declare(strict_types=1);

namespace Modules\Administracion\Vigencia;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use App\Identity\Legacy\LegacyUserAccounts;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Administracion\Fecha;
use Modules\Administracion\InvalidFormulario;

/**
 * Desde qué fecha puede modificar documentos cada usuario y en qué año
 * trabaja, y los valores generales de la entidad (`dominios`), de
 * Administración > Recursos > Vigencias usuarios.
 *
 * La fila de cada usuario se busca por su número de documento; si tiene
 * varias, se muestra la más reciente, que es la que usan los módulos, y
 * guardar las deja iguales.
 */
final readonly class VigenciasUsuarios
{
    /** El nombre que ya usaban los registros anteriores. */
    public const string AUDIT_FUNCTION = 'Bloqueo vigencia usuarios';

    /** El consecutivo de los valores generales, que son de la entidad. El de cada usuario es su documento, como en Usuarios. */
    public const string GENERAL_REFERENCE = 'GENERAL';

    public const string NO_CHANGES = 'No se actualizó porque no hay cambios.';

    private const string USERS = 'PERMISO_MODIFICA_DOC';

    private const string GENERAL = 'FECHA_LIMITE_MODIFICA_DOC';

    public function __construct(private Connection $db, private LegacyUserAccounts $accounts)
    {
    }

    /**
     * @return array{fecha: string, anio: string}
     */
    public function general(): array
    {
        $row = $this->rows(self::GENERAL)->first();

        return ['fecha' => trim((string) $row?->valor_inicial), 'anio' => trim((string) $row?->valor_final)];
    }

    /**
     * Los usuarios con perfil y vigencia; a quien no tiene vigencia no se le puede poner aquí.
     *
     * @return list<array{id: int, nombre: string, documento: string, usuario: string, perfil: string, fecha: string, anio: string}>
     */
    public function users(): array
    {
        $dates = [];
        foreach ($this->rows(self::USERS)->orderBy('valor_final')->get() as $row) {
            $dates[trim((string) $row->valor_inicial)] = ['fecha' => trim((string) $row->valor_final), 'anio' => trim((string) $row->tipo)];
        }
        $users = [];
        foreach ($this->accounts->users($this->accounts->search('', null, null)->orderBy('u.id_usu')) as $user) {
            $own = $dates[trim($user->document)] ?? null;
            if ($own !== null && $user->roleName !== null) {
                $users[] = ['id' => $user->localId, 'nombre' => $user->displayName, 'documento' => trim($user->document), 'usuario' => $user->username, 'perfil' => $user->roleName, ...$own];
            }
        }

        return $users;
    }

    /**
     * Guarda solo lo que cambia. Antes se reescribían todos los usuarios cada
     * vez, con los mismos valores, y todos quedaban en Auditoría.
     *
     * Cada usuario que cambia tiene su registro, para que su historial lo
     * muestre, y los valores generales el suyo. Todos nombran a los demás que
     * cambiaron en el mismo guardado.
     *
     * @param  array{fecha: string, anio: string}  $general
     * @param  array<array-key, array{fecha: string, anio: string, general?: bool}>  $changes  documento => su fecha y su año, y si se marcó en Bloqueo general
     * @return int a cuántos usuarios les cambió
     *
     * @throws InvalidFormulario
     */
    public function save(array $general, array $changes, AuditContext $audit): int
    {
        return $this->db->transaction(function () use ($general, $changes, $audit): int {
            $this->db->table('dominios')->whereIn('nombre_dominio', [self::GENERAL, self::USERS])->lockForUpdate()->get(['valor_inicial']);
            $generalBefore = $this->general();
            $before = $this->users();
            if ($general !== $generalBefore) {
                self::assertIsValid($general, 'general');
                $this->rows(self::GENERAL)->update(['valor_inicial' => $general['fecha'], 'valor_final' => $general['anio']]);
            }
            foreach ($before as $user) {
                $change = $changes[$user['documento']] ?? null;
                $new = $change === null ? null : ['fecha' => $change['fecha'], 'anio' => $change['anio']];
                if ($new !== null && $new !== ['fecha' => $user['fecha'], 'anio' => $user['anio']]) {
                    self::assertIsValid($new, 'de '.$user['nombre']);
                    $this->rows(self::USERS)->where('valor_inicial', $user['documento'])->update(['valor_final' => $new['fecha'], 'tipo' => $new['anio']]);
                }
            }
            // De lo que quedó guardado, no de lo que se pidió.
            $changed = array_filter($this->users(), static fn (array $user, int $index): bool => $user !== $before[$index], ARRAY_FILTER_USE_BOTH);
            if ($changed === [] && $general === $generalBefore) {
                throw new InvalidFormulario(self::NO_CHANGES);
            }
            $names = implode(', ', array_map(static fn (array $user): string => "{$user['nombre']} ({$user['documento']})", $changed));
            if ($general !== $generalBefore) {
                $labels = static fn (array $values): array => ['Fecha general' => $values['fecha'], 'Vigencia de trabajo general' => $values['anio']];
                $this->record($audit, self::GENERAL_REFERENCE, ['Operación' => 'Cambio de los valores generales', 'Usuarios que cambiaron' => $names === '' ? 'Ninguno' : $names], $labels($generalBefore), $labels($general));
            }
            foreach ($changed as $index => $user) {
                $isGeneral = ($changes[$user['documento']]['general'] ?? false) && ['fecha' => $user['fecha'], 'anio' => $user['anio']] === $general;
                $labels = static fn (array $user): array => ['Fecha bloqueo' => $user['fecha'], 'Vigencia de trabajo' => $user['anio']];
                $this->record($audit, $user['documento'], [
                    'Operación' => $isGeneral ? 'Bloqueo general: tomó los valores generales' : 'Cambio individual',
                    'Nombre' => $user['nombre'], 'Documento' => $user['documento'], 'Usuario' => $user['usuario'], 'Perfil' => $user['perfil'],
                    ...(count($changed) === 1 ? [] : ['Usuarios que cambiaron en el mismo guardado' => $names]),
                ], $labels($before[$index]), $labels($user));
            }

            return count($changed);
        });
    }

    /**
     * @param  array{fecha: string, anio: string}  $values
     */
    private static function assertIsValid(array $values, string $whose): void
    {
        if (! Fecha::isValid($values['fecha'])) {
            throw new InvalidFormulario("Escriba la fecha {$whose}.");
        }
        if (preg_match('/^\d{4}$/', $values['anio']) !== 1) {
            throw new InvalidFormulario("Seleccione la vigencia {$whose}.");
        }
    }

    /**
     * @param  array<string, string>  $context  lo que dice de quién es; aquí se le suma lo que no cambió
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     */
    private function record(AuditContext $audit, string $reference, array $context, array $before, array $after): void
    {
        ConnectionAuditLog::forModuleZero($this->db)->record(new AuditEntry($audit, AuditAction::Edit, self::AUDIT_FUNCTION, $reference, AuditDetail::changes([...$context, ...array_intersect_assoc($after, $before)], $before, $after)));
    }

    private function rows(string $domain): Builder
    {
        return $this->db->table('dominios')->where('nombre_dominio', $domain);
    }
}
