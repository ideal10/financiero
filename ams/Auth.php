<?php

namespace AMS;

class Auth
{
    /**
     * Mint a short-lived token AMS can exchange for an embedded `private`
     * guard session, via the embed-login-bridge route. Replaces passing the
     * legacy user's plaintext password across the iframe boundary.
     *
     * AMS's `private_users` is a mirror of financiero's `usuarios`; if AMS
     * hasn't mirrored this user yet it needs the password once to challenge
     * financiero's own /verify-credentials endpoint and create the mirror.
     * $_SESSION['ams_pw'] is stashed transiently at login (see
     * LoginModel::loginUser()) for exactly this purpose, and cleared here
     * whether or not it ends up being used.
     */
    public static function issueEmbedToken(string $username): string
    {
        $client = new Client;

        $password = $_SESSION['ams_pw'] ?? null;
        unset($_SESSION['ams_pw']);

        return $client->post('/embed-tokens', [
            'username' => $username,
            'password' => $password,
        ])['token'];
    }
}
