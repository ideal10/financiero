<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Identity\IdentityConfig;
use Illuminate\Http\RedirectResponse;
use Mysql;
use Navegacion;

class LoginController extends Controller
{
    public const PASSWORD_LOGIN_REFUSED = 'Esta entidad ingresa con su cuenta IDEAL.10. Vuelva a abrir la página de ingreso.';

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

    /**
     * Where the login page sends the browser at once: in idp mode, to the
     * sign-in through the issuer. Whoever already has an IDEAL.10 session comes
     * back signed in; anyone else gets the issuer's login. Null when there is a
     * page to show: the password form in legacy mode, or a failed sign-in
     * (IdentityProviderController::failedUrl()), which must not start another
     * one by itself.
     *
     * @param  array<string, mixed>  $query
     */
    public static function directSignInUrl(array $query): ?string
    {
        $hasFailed = ($query[IdentityProviderController::FAILED_PARAMETER] ?? null) === IdentityProviderController::FAILED_VALUE;

        return IdentityConfig::acceptsPasswordLogin() || $hasFailed ? null : URL.'/identity/login';
    }

    public function login()
    {
        // Taken out before the session closes, or it would come back on every visit.
        $identityError = $_SESSION[IdentityProviderController::ERROR_KEY] ?? null;
        unset($_SESSION[IdentityProviderController::ERROR_KEY]);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $signInUrl = self::directSignInUrl($_GET);
        if ($signInUrl !== null) {
            return new RedirectResponse($signInUrl);
        }
        self::updateDatabase();

        $configBasica = configBasica();
        $razonsocial = strtoupper(replaceChar(($configBasica['razonsocial'])));

        $data['razon_social'] = $razonsocial;
        // IDENTITY_MODE=idp: only a failed sign-in gets here (Vistas/Auth/login-idp.php).
        $data['identity_provider'] = ! IdentityConfig::acceptsPasswordLogin();
        $data['identity_error'] = $identityError;
        if ($data['identity_provider']) {
            $data['sign_in_url'] = URL.'/identity/login';
            $data['other_account_url'] = URL.'/identity/login?prompt=login';
            $data['account_url'] = IdentityConfig::accountUrl();
            $data['forgot_password_url'] = IdentityConfig::forgotPasswordUrl();
        }
        $data['js'] = "login.js";
        $data['menu'] = false;
        $data['nav'] = false;
        $data['header'] = false;
        $this->view->getView($this, "login", $data);
    }

    public function loginUser()
    {
        // In idp mode only the central AMS issuer signs people in.
        if (! IdentityConfig::acceptsPasswordLogin()) {
            http_response_code(403);
            echo json_encode(["status" => false, "msg" => self::PASSWORD_LOGIN_REFUSED], JSON_UNESCAPED_UNICODE);

            return;
        }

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

    /**
     * Runs the pending migrations and brings the menu up to date, which a new
     * version gets from whoever signs in first. In idp mode that may be
     * somebody who never sees the login page: IdentityProviderController
     * calls it too. Close the session before, as it can take long.
     */
    public static function updateDatabase(): void
    {
        runMigrations("migrate", true);
        require_once BASE_URL.'/Modelos/Auth/LoginModel.php';
        require_once BASE_URL.'/Librerias/services/Navegacion/Navegacion.php';
        insertFuncionesAuditoria("teso_funciones", ["Otros Recaudos"]);
        (new \LoginModel())->insertFirmasCabecera([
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
