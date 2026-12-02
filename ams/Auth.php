<?php

namespace AMS;

class Auth
{
    /**
     * Mint a short-lived token AMS can exchange for an embedded `private`
     * guard session, via the embed-login-bridge route.
     *
     * financiero remains full authority on user auth; AMS's `private_users`
     * is only a mirror kept for AMS's own logs and a future permissions
     * scheme. If AMS hasn't mirrored this user yet, it creates the mirror
     * directly from the identity fields financiero asserts here — no
     * credential challenge, since financiero is already an authenticated
     * server-to-server caller.
     */
    public static function issueEmbedToken(string $username, string $name, ?string $identificationNumber, ?string $email): string
    {
        $client = new Client();

        $response = $client->post('/embed-tokens', [
            'username' => $username,
            'name' => $name,
            'identification_number' => $identificationNumber,
            'email' => $email,
        ]);

        if (! isset($response['token']) || ! is_string($response['token'])) {
            throw new ApiException('AMS API returned no embed token', 200, $response);
        }

        return $response['token'];
    }
}
