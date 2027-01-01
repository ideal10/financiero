<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use App\Identity\Legacy\LegacyUserAccounts;
use App\Identity\User;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

const MAX_USERS = 500;

/**
 * The staff users of this entity, for the people of IDEAL.10 to find theirs:
 * by pages (`after`, `limit`), or one by `id`. Inactive ones too; the Ideal 10
 * support account never. AMS presents the secret of the entity's sign-in
 * client, not the bridge token.
 */
AmsEndpoint::get('identity-users', static function (AmsRequest $request): AmsAnswer {
    $number = static function (string $name, int $min, int $max, int $default) use ($request): int {
        $value = $request->input[$name] ?? (string) $default;
        if (! is_string($value) || preg_match('/^\d{1,10}$/D', $value) !== 1 || (int) $value < $min || (int) $value > $max) {
            throw new InvalidPayloadException("{$name} no es válido.");
        }

        return (int) $value;
    };
    $accounts = new LegacyUserAccounts(Database::connection());
    $next = null;

    if (isset($request->input['id'])) {
        if (isset($request->input['after']) || isset($request->input['limit'])) {
            throw new InvalidPayloadException('id no se combina con after ni con limit.');
        }
        $id = $number('id', 1, PHP_INT_MAX, 1);
        $user = $id === User::SUPPORT_ID ? null : $accounts->find($id);
        $users = $user === null ? [] : [$user];
    } else {
        $limit = $number('limit', 1, MAX_USERS, MAX_USERS);
        $users = $accounts->page($number('after', 0, PHP_INT_MAX, 0), $limit);
        $next = count($users) === $limit ? $users[$limit - 1]->localId : null;
    }

    return AmsAnswer::done('listed', 'Usuarios.', [
        'users' => array_map(static fn (User $user): array => $user->toAms(), $users),
        'next' => $next,
    ]);
}, refusal: identity_client_refusal(...));
