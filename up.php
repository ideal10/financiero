<?php

/*
 * Liveness probe for the container health check (GET /up). Every other page
 * resolves a tenant from the request host, so a probe sent to "localhost"
 * would 500; this stays free of tenants, sessions and the database.
 */
header('Content-Type: text/plain');
header('Cache-Control: no-store');

echo 'OK';
