<?php

namespace App\Http\Controllers\Administracion\Sistema;

use App\CentralDatabase;
use App\Http\Controllers\Controller;
use App\Tenancy;
use App\TenantAmsTokens;

class AmsBridgeController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:administracion/sistema/ams-bridge/estado');
        if (!isset($_SESSION['login']) || $_SESSION['id'] != 1) {
            header('Location: '.URL);
            die();
        }
    }

    public function estado()
    {
        $data['botones'] = [
            "duplicar_ventana" => ["mostrar" => true,"url" => URL."/administracion/sistema/ams-bridge/estado"],
            "atras" => ["mostrar" => true,"url" => URL."/inicio"],
        ];
        $data['titulo_pagina'] = "Puente AMS";
        $data['nombre_tipo_pagina'] = "Estado";
        $data['tipo_pagina'] = 3;
        $data['vue'] = 1;
        $data['js'] = "Administracion/Sistema/ams-bridge.js";
        $data['config'] = [];
        $data['valores'] = [];
        // With tenancy the tokens are the current tenant's (central registry), each one
        // falling back to .env while its column is empty, as ams/Helpers.php reads them.
        $isInquilino = Tenancy::isEnabled();
        $data['inquilino'] = null;
        $data['origen'] = [];
        if ($isInquilino) {
            $arrTokens = $this->tokensInquilino();
            $data['inquilino'] = ['dominio' => current_subdomain(),'ams_token' => $arrTokens['ams_token'] !== null,'ams_inbound_token' => $arrTokens['ams_inbound_token'] !== null];
        }
        foreach (['AMS_SCHEME','AMS_HOST','AMS_PORT','AMS_TOKEN','AMS_INBOUND_TOKEN'] as $strClave) {
            $strColumna = ['AMS_TOKEN' => 'ams_token','AMS_INBOUND_TOKEN' => 'ams_inbound_token'][$strClave] ?? null;
            if ($isInquilino && $strColumna !== null && $data['inquilino'][$strColumna]) {
                $data['config'][$strClave] = true;
                $data['origen'][$strClave] = 'Inquilino';
                continue;
            }
            try {
                $strValor = ams_env($strClave);
                $data['config'][$strClave] = true;
                $data['origen'][$strClave] = '.env';
                // Only non-secret connection settings are ever sent back to the browser.
                if (in_array($strClave, ['AMS_SCHEME','AMS_HOST','AMS_PORT'])) {
                    $data['valores'][$strClave] = $strValor;
                }
            } catch (\RuntimeException) {
                $data['config'][$strClave] = false;
            }
        }
        $this->view->getView($this, "Administracion/Sistema/AmsBridge/ams-bridge-estado", $data, true);
    }

    public function guardar()
    {
        $arrData = json_decode(file_get_contents("php://input"), true);
        $arrErrores = [];
        if (!is_array($arrData)) {
            $arrData = [];
        }
        if (Tenancy::isEnabled()) {
            $this->guardarInquilino($arrData);
        }
        $strScheme = strClean($arrData['scheme'] ?? '');
        $strHost = strClean($arrData['host'] ?? '');
        $strPort = strClean((string)($arrData['port'] ?? ''));
        $strToken = trim((string)($arrData['token'] ?? ''));
        if (!in_array($strScheme, ['http','https'])) {
            $arrErrores['scheme'] = "Debe ser http o https.";
        }
        if ($strHost == '' || !preg_match('/^[A-Za-z0-9.\-]+$/', $strHost)) {
            $arrErrores['host'] = "Host inválido.";
        }
        if (!ctype_digit($strPort) || intval($strPort) < 1 || intval($strPort) > 65535) {
            $arrErrores['port'] = "Puerto inválido.";
        }
        if ($strToken != '' && !preg_match('/^[\x21-\x7E]+$/', $strToken)) {
            $arrErrores['token'] = "El token no puede contener espacios ni caracteres especiales.";
        }
        if (!empty($arrErrores)) {
            echo json_encode(["status" => false,"msg" => "Por favor, revise los campos.","errores" => $arrErrores], JSON_UNESCAPED_UNICODE);
            die();
        }

        $arrCambios = ['AMS_SCHEME' => $strScheme,'AMS_HOST' => $strHost,'AMS_PORT' => $strPort];
        if ($strToken != '') {
            $arrCambios['AMS_TOKEN'] = $strToken;
        }
        $strNuevoInbound = "";
        if (!empty($arrData['regenerar_inbound'])) {
            $strNuevoInbound = bin2hex(random_bytes(32));
            $arrCambios['AMS_INBOUND_TOKEN'] = $strNuevoInbound;
        }

        if (!$this->escribirEnv($arrCambios)) {
            echo json_encode(["status" => false,"msg" => "No se pudo escribir el archivo .env."], JSON_UNESCAPED_UNICODE);
            die();
        }
        // The token is returned only when it was just generated; it can't be read back later.
        echo json_encode(["status" => true,"msg" => "Configuración guardada.","inbound_token" => $strNuevoInbound], JSON_UNESCAPED_UNICODE);
        die();
    }

    /**
     * With tenancy: saves the current tenant's tokens to its central registry row. A
     * blank token keeps the saved one; .env is never written here, since AMS_SCHEME/
     * HOST/PORT and the .env tokens are shared by every tenant of the installation.
     */
    private function guardarInquilino(array $arrData): void
    {
        $arrErrores = [];
        $arrCambios = [];
        foreach (['token' => 'ams_token','inbound_token' => 'ams_inbound_token'] as $strCampo => $strColumna) {
            $strValor = trim((string)($arrData[$strCampo] ?? ''));
            if ($strValor != '' && !preg_match('/^[\x21-\x7E]+$/', $strValor)) {
                $arrErrores[$strCampo] = "El token no puede contener espacios ni caracteres especiales.";
            } elseif ($strValor != '') {
                $arrCambios[$strColumna] = $strValor;
            }
        }
        if (!empty($arrErrores)) {
            echo json_encode(["status" => false,"msg" => "Por favor, revise los campos.","errores" => $arrErrores], JSON_UNESCAPED_UNICODE);
            die();
        }
        $strNuevoInbound = "";
        if (!empty($arrData['regenerar_inbound'])) {
            $strNuevoInbound = TenantAmsTokens::newInboundToken();
            $arrCambios['ams_inbound_token'] = $strNuevoInbound;
        }
        try {
            (new TenantAmsTokens(CentralDatabase::connection()))->save(Tenancy::current()['id'], $arrCambios);
        } catch (\RuntimeException|\PDOException) {
            echo json_encode(["status" => false,"msg" => "No se pudo guardar en el registro de inquilinos."], JSON_UNESCAPED_UNICODE);
            die();
        }
        echo json_encode(["status" => true,"msg" => "Tokens del inquilino guardados.","inbound_token" => $strNuevoInbound], JSON_UNESCAPED_UNICODE);
        die();
    }

    /**
     * With tenancy: the current tenant's own tokens, sent only when the admin asks to
     * see them ("Mostrar"); the page itself never carries them.
     */
    public function revelar()
    {
        if (!Tenancy::isEnabled()) {
            echo json_encode(["status" => false,"msg" => "Los tokens solo se consultan con inquilinos."], JSON_UNESCAPED_UNICODE);
            die();
        }
        try {
            $arrTokens = $this->tokensInquilino();
        } catch (\RuntimeException|\PDOException) {
            echo json_encode(["status" => false,"msg" => "No se pudo leer el registro de inquilinos."], JSON_UNESCAPED_UNICODE);
            die();
        }
        echo json_encode(["status" => true,"token" => $arrTokens['ams_token'] ?? "","inbound_token" => $arrTokens['ams_inbound_token'] ?? ""], JSON_UNESCAPED_UNICODE);
        die();
    }

    /**
     * @return array{ams_token: string|null, ams_inbound_token: string|null}
     */
    private function tokensInquilino(): array
    {
        return (new TenantAmsTokens(CentralDatabase::connection()))->find(Tenancy::current()['id']);
    }

    /**
     * Updates only the given keys in .env, keeping every other line (DB_*, etc.) and the
     * file's existing permissions untouched. A missing .env is created empty first.
     */
    private function escribirEnv(array $arrCambios): bool
    {
        $strRuta = realpath(__DIR__.'/../../../../..').'/.env';
        if (!file_exists($strRuta)) {
            if (@file_put_contents($strRuta, '', LOCK_EX) === false) {
                return false;
            }
            @chmod($strRuta, 0640);
        }
        if (!is_file($strRuta) || !is_writable($strRuta)) {
            return false;
        }
        $strActual = file_get_contents($strRuta);
        if ($strActual === false) {
            return false;
        }
        $arrLineas = $strActual === '' ? [] : explode("\n", rtrim($strActual, "\n"));
        foreach ($arrCambios as $strClave => $strValor) {
            $isEncontrada = false;
            foreach ($arrLineas as $i => $strLinea) {
                if (str_starts_with($strLinea, $strClave.'=')) {
                    $arrLineas[$i] = $strClave.'='.$strValor;
                    $isEncontrada = true;
                }
            }
            if (!$isEncontrada) {
                $arrLineas[] = $strClave.'='.$strValor;
            }
            $_ENV[$strClave] = $strValor;
        }
        return file_put_contents($strRuta, implode("\n", $arrLineas)."\n", LOCK_EX) !== false;
    }

    public function comprobar()
    {
        $floatInicio = microtime(true);
        try {
            (new \AMS\Client())->get('/health');
            $arrResponse = ["ok" => true,"message" => "","latency_ms" => (int)round((microtime(true) - $floatInicio) * 1000)];
        } catch (\AMS\ApiException|\RuntimeException $e) {
            $arrResponse = ["ok" => false,"message" => $e->getMessage(),"latency_ms" => null];
        }
        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        die();
    }
}
