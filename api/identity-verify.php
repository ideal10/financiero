<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use App\Identity\Legacy\LegacyCredentials;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * Whether a username and a password are those of a user who could sign in
 * here today, for a person to prove to IDEAL.10 which one is theirs. Every
 * other case gets one same answer. It changes nothing and opens no session.
 * AMS presents the secret of the entity's sign-in client, not the bridge token.
 */
AmsEndpoint::post('identity-verify', static function (AmsRequest $request): AmsAnswer {
    foreach (['username', 'password'] as $field) {
        $value = $request->input[$field] ?? null;
        if (! is_string($value) || $value === '' || mb_strlen($value) > 255) {
            throw new InvalidPayloadException("Falta el campo {$field} o no es válido.");
        }
    }

    $user = (new LegacyCredentials(Database::connection()))->verify($request->input['username'], $request->input['password']);

    return $user === null
        ? AmsAnswer::done('not_verified', 'El usuario o la contraseña no coinciden.', ['user' => null])
        : AmsAnswer::done('verified', 'Usuario verificado.', ['user' => $user->toAms()]);
}, refusal: identity_client_refusal(...));
