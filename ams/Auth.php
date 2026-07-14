<?php

namespace AMS;

class Auth
{
    /**
     * Mint a short-lived token AMS can exchange for an embedded `private`
     * guard session, via the embed-login-bridge route. Replaces passing the
     * legacy user's plaintext password across the iframe boundary.
     */
    public static function issueEmbedToken(string $username): string
    {
        $client = new Client;

        return $client->post('/embed-tokens', ['username' => $username])['token'];
    }
}
