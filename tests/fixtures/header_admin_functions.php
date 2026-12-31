<?php

/** What headerAdmin.php takes from Librerias/core/Helpers.php, which opens a connection when it is loaded. */
define('BASE_URL', dirname(__DIR__, 2));
define('URL', 'http://demo.test/financiero');

function media(): string
{
    return URL.'/assets';
}

function getRutaLogo(): string
{
    return URL.'/escudo.jpg';
}

function getTemplate(string $name): void
{
    echo "[{$name}]";
}
