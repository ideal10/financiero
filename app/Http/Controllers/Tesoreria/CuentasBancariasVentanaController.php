<?php

namespace App\Http\Controllers\Tesoreria;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Tesoreria\CuentaBancaria\VentanaCuentas;

/**
 * La ventana de cuentas bancarias de las páginas antiguas, que la abren en su
 * recuadro (#ventana2). Es de varios módulos: no cuelga de una opción de menú,
 * basta la sesión, como las ventanas que reemplazó.
 */
class CuentasBancariasVentanaController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        // Sin usuario la sesión no llega vacía: la misma condición de App\Http\Middleware\MenuOption.
        if (empty($_SESSION['login']) && ! isset($_SESSION['opciones_permisos'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET campos[<id del campo>] = dato de la cuenta (VentanaCuentas::FIELDS);
     * tipo "C" para cheque; fuentes, separadas por comas; todas=1 con las
     * inactivas; saldo=1 lo muestra; enviar=1 envía el formulario al escoger.
     */
    public function ventana(): void
    {
        $accounts = new VentanaCuentas(Database::connection());

        $data['cuentas'] = $this->text('todas') === '1'
            ? $accounts->all()
            : $accounts->active($this->text('tipo'), VentanaCuentas::sources($this->text('fuentes')));
        $data['campos'] = VentanaCuentas::fields($_GET['campos'] ?? null);
        $data['saldo'] = $this->text('saldo') === '1' && $this->text('todas') !== '1';
        $data['enviar'] = $this->text('enviar') === '1';
        $this->view->getView($this, 'Tesoreria/_documento/ventana_cuentas', $data, true);
    }

    private function text(string $key): string
    {
        return is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
    }
}
