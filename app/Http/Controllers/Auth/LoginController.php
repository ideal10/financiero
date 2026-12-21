<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Mysql;
use Navegacion;

class LoginController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        parent::__construct();
        if (!empty($_SESSION['login'])) {
            header('Location: '.URL."/principal/inicio");
            die();
        }
    }
    public function login()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        runMigrations("migrate", true);
        $this->updateInfo();
        $configBasica = configBasica();
        $razonsocial = strtoupper(replaceChar(($configBasica['razonsocial'])));

        $data['razon_social'] = $razonsocial;
        // IDENTITY_MODE=idp offers sign-in through AMS; the password form stays during the rollout.
        $data['identity_provider'] = \App\Identity\IdentityConfig::mode() === \App\Identity\IdentityMode::Idp;
        $data['identity_error'] = $_SESSION[IdentityProviderController::ERROR_KEY] ?? null;
        unset($_SESSION[IdentityProviderController::ERROR_KEY]);
        $data['js'] = "login.js";
        $data['menu'] = false;
        $data['nav'] = false;
        $data['header'] = false;
        $this->view->getView($this, "login", $data);
    }

    public function loginUser()
    {

        if ($_POST) {
            $errors = validator()->validate([
                "usuario" => "required",
                "contrasena" => "required"
            ])->getErrors();
            if (!empty($errors)) {
                $arrResponse = ["status" => false, "msg" => 'No es posible iniciar sesión, por favor revise los campos.',"errors" => $errors];
            } else {
                $strUsuario = strClean($_POST['usuario']);
                $strContrasena = strClean($_POST['contrasena']);
                $request = $this->model->loginUser($strUsuario, $strContrasena);
                $estado = configBasica()['estado'] ?? '';
                if (!($estado == "S" || ($request['id'] ?? null) == 1)) {
                    $arrResponse = [
                        "status" => false,
                        "msg" => 'La entidad no se encuentra al día con los pagos para el acceso autorizado del sistema. Comuníquese de inmediato con el encargado.'
                    ];
                } elseif (empty($request)) {
                    $arrResponse = ["status" => false, "msg" => 'El usuario o la contraseña son incorrectos.',"errors" => $errors];
                } elseif (!$request['estado']) {
                    $arrResponse = ["status" => false, "msg" => 'El usuario no está activo.'];
                } else {
                    $_SESSION['id'] = $request['id'];
                    $this->model->sessionLogin($request['id']);
                    $_SESSION['login'] = true;
                    $_SESSION[\App\Navigation\UserMenu::SESSION_KEY] = time();
                    $arrResponse = ["status" => true, "msg" => 'Sesión iniciada.'];
                }
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    private function updateInfo()
    {
        require_once BASE_URL.'/Librerias/services/Navegacion/Navegacion.php';
        insertFuncionesAuditoria("teso_funciones", ["Otros Recaudos"]);
        $this->model->insertFirmasCabecera([
            [
                "id" => 1,
                "nombre" => "Certificado de proyecto",
                "modulo" => 9
            ],
            [
                "id" => 2,
                "nombre" => "Solicitud de proyecto",
                "modulo" => 9
            ],
            [
                "id" => 3,
                "nombre" => "Aprobar nomina",
                "modulo" => 2
            ],
            [
                "id" => 4,
                "nombre" => "Modificación a la programación presupuestal",
                "modulo" => 11
            ],
        ]);
        $nav = new Navegacion(new Mysql());
        $nav->update();
    }
}
