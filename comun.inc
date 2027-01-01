<?php

use App\Database;

require_once __DIR__.'/vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
App\Tenancy::guardSession();
App\Identity\OpenSession::endIfRevoked();

// PHP 8.1 made mysqli throw mysqli_sql_exception by default; the legacy
// pages check for false instead (if (!$res), or die(...)). Restore the
// PHP 7.4 behavior here, once per request, so that callers can opt back
// into strict mode after including this file (as api/*.php do).
mysqli_report(MYSQLI_REPORT_OFF);

function obtenerCodigoDominio($dominio)
{
    $archivo = 'inizxy.txt';
    $codigo = null;

    if (file_exists($archivo)) {
        $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lineas as $linea) {
            $partes = explode('<->', $linea);
            if (count($partes) === 2 && trim($partes[0]) === $dominio) {
                $codigo = trim($partes[1]);
                break;
            }
        }
    }
    $_SESSION['codigo_dominio'] = $codigo;

    return $codigo;
}

if ($_SESSION['codigo_dominio'] ?? null) {
    $codigo_dominio = $_SESSION['codigo_dominio'];
} else {
    $dominio_actual = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $codigo_dominio = obtenerCodigoDominio($dominio_actual);
}

// Credentials and connections come from App\Database (DB_* in .env,
// falling back to zxy.inc.php); these wrappers keep the legacy API.
function datosiniciales()
{
    return Database::legacyCredentials();
}
function sesion()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    App\Tenancy::guardSession();
}
/**
 * Ends the request with a 503, so nobody takes the answer for a success. A
 * script that announced JSON before connecting gets a JSON body.
 */
function sin_conexion(RuntimeException $e): never
{
    if (! headers_sent()) {
        http_response_code(503);
    }
    // api/*.php, in the envelope AMS reads.
    if (App\Http\AmsEndpoint::isServing()) {
        error_log('no se puede conectar: '.$e->getMessage());
        App\Http\AmsAnswer::failure(App\Http\AmsAnswer::DATABASE_UNAVAILABLE)->send();
        exit;
    }
    if (preg_grep('#^content-type:\s*application/json#i', headers_list())) {
        error_log('no se puede conectar: '.$e->getMessage());
        exit(json_encode(['error' => 'The database is not available.']));
    }
    exit('no se puede conectar: '.$e->getMessage());
}
function conectar_v7()
{
    try {
        return Database::mysqli();
    } catch (RuntimeException $e) {
        sin_conexion($e);
    }
}

function conectar_Multi($base, $usuario = '')
{
    try {
        return Database::mysqli($base ?: null, $usuario ?: null);
    } catch (RuntimeException $e) {
        sin_conexion($e);
    }
}
function desconectar_bd()
{
    // mysql_close();
}
function esta_en_array($objetos, $elemento)
{
    $i = 0;
    $encontrado = false;
    while (($i < count((array) $objetos)) && ! $encontrado) {
        if (strcmp($objetos[$i], $elemento) == 0) {
            $encontrado = 1;
        }
        $i++;
    }

    return $encontrado;
}
function pos_en_array($objetos, $elemento)
{
    $i = 0;
    $pos = null;
    while (($i < count($objetos))) {
        if ($objetos[$i] == $elemento) {
            $pos = $i;
        }
        $i++;
    }

    return $pos;
}
function titlepag()
{
    echo '<link rel="shortcut icon" href="favicon.ico"/>';
}
function validasusuarioypass($usuario, $passw)
{
    $linkbd = conectar_v7();
    $linkbd->set_charset('utf8');
    $sqlr = "SELECT us.nom_usu FROM usuarios us, roles ro WHERE us.usu_usu='$usuario' AND us.pass_usu='$passw' AND us.id_rol=ro.id_rol AND us.est_usu='1'";
    $res = mysqli_query($linkbd, $sqlr);
    $r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

    return $r[0];
}
function view($sql, $return = '')
{
    $linkbd = conectar_v7();
    $query = mysqli_query($linkbd, $sql);
    $data = [];
    if ($return == 'id') {
        $data = mysqli_insert_id($linkbd);
    } elseif ($return == 'confirm') {
        $data = $query;
    } else {
        while ($row = $query instanceof \mysqli_result ? mysqli_fetch_assoc($query) : null) {
            $data[] = $row;
        }
    }

    return $data;
}
function paginasnuevas($modulo)
{
    $pagina = '';
    switch ($modulo) {
        case 'cont':
            $pagina = "window.open('cont-principal');";
            break;
        case 'meci':
            $pagina = "window.open('meci-principal');";
            break;
        case 'teso':
            $pagina = "window.open('teso-principal');";
            break;
        case 'hum':
            $pagina = "window.open('hum-principal');";
            break;
        case 'plan':
            $pagina = "window.open('plan-principal');";
            break;
        case 'inve':
            $pagina = "window.open('inve-principal');";
            break;
        case 'adm':
            $pagina = "window.open('adm-principal');";
            break;
        case 'presu':
            $pagina = "window.open('presu-principal');";
            break;
        case 'contra':
            $pagina = "window.open('contra-principal');";
            break;
        case 'serv':
            $pagina = "window.open('serv-principal');";
            break;
        case 'ccpet':
            $pagina = "window.open('ccp-principal');";
            break;
        case 'para':
            $pagina = "window.open('para-principal');";
            break;
        case 'info':
            $pagina = "window.open('info-principal');";
            break;
    }

    return $pagina;
}
