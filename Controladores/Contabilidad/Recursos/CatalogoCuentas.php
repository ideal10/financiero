<?php

use App\Accounting\ChartOfAccounts\ChartOfAccountsFilters;
use App\Accounting\ChartOfAccounts\ChartOfAccountsRepository;
use App\Accounting\ChartOfAccounts\ChartOfAccountsSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP. Buscar, its Excel and
 * its Anular / Eliminar actions run on App\Accounting\ChartOfAccounts; Crear
 * and Ver still use CatalogoCuentasModel.
 */
class CatalogoCuentas extends Controllers
{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'contabilidad/recursos/catalogo-cuentas/buscar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (empty($_SESSION)) {
            header("location: " . URL);
            die();
        }
    }

    /* --------------------------
                    VISTAS
        --------------------------- */
    public function crear()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/contabilidad/recursos/catalogo-cuentas/buscar"],
                "ventana" => ["mostrar" => true, "url" => URL . "/cont-principal"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/contabilidad/recursos/catalogo-cuentas/crear"],
                "atras" => ["mostrar" => false, "url" => URL . "/contabilidad/recursos/catalogo-cuentas/buscar"],
            ];
            $data['titulo_pagina'] = "Catalogo de cuentas NICSP";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['vue'] = true;
            $data['js'] = "/Contabilidad/Recursos/catalogo_cuentas.js";
            $this->view->getView($this, "Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }
    public function ver($params)
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/contabilidad/recursos/catalogo-cuentas/crear"],
                "guardar" => ["mostrar" => true, "funcion" => "update()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/contabilidad/recursos/catalogo-cuentas/buscar"],
                "ventana" => ["mostrar" => true, "url" => URL . "/cont-principal"],
                "duplicar_ventana" => ["mostrar" => false, "url" => URL . "/contabilidad/recursos/catalogo-cuentas/buscar"],
                "pdf" => ["mostrar" => false, "funcion" => "exportData('pdf')"],
                "atras" => ["mostrar" => true, "url" => URL . "/contabilidad/recursos/catalogo-cuentas/buscar"],
            ];
            $data['titulo_pagina'] = "Catalogo de cuentas NICSP";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['vue'] = true;
            $data['consecutivo'] = $params;
            $data['js'] = "/Contabilidad/Recursos/catalogo_cuentas.js";
            $this->view->getView($this, "Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-ver", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }
    public function buscar()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/contabilidad/recursos/catalogo-cuentas/crear"],
                "ventana" => ["mostrar" => true, "url" => URL . "/cont-principal"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/contabilidad/recursos/catalogo-cuentas/buscar"],
                "excel" => ["mostrar" => true, "funcion" => "exportExcel()"],
            ];
            $data['titulo_pagina'] = "Catalogo de cuentas NICSP";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = true;
            $data['js'] = "/Contabilidad/Recursos/catalogo_cuentas_buscar.js";
            $this->view->getView($this, "Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    /**
     * POST the Buscar filters (see ChartOfAccountsFilters::fromInput()):
     * every account they find, as an Excel file.
     */
    public function excelBuscar(): void
    {
        $connection = Database::mysqli();
        $filters = ChartOfAccountsFilters::fromInput($_POST);
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new ChartOfAccountsSpreadsheet(
            Issuer::current($connection),
            $filters,
            (new ChartOfAccountsRepository($connection))->search($filters),
            date('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ChartOfAccountsSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /* --------------------------
                    METODOS
        --------------------------- */
    public function validaCuenta()
    {
        if (!empty($_SESSION)) {
            $cuenta = $_POST['cuenta'];
            $nivelesCuenta = $this->model->getNivelesCuentas();
            if ($this->model->existeCuenta($cuenta) == 0) {
                $totalDigitos = strlen($cuenta);
                $nivel = is_array($nivelesCuenta) ? array_filter($nivelesCuenta, fn($nivel) => $nivel['posiciones'] == $totalDigitos) : [];

                if (!empty($nivel)) {
                    $nivel = array_values($nivel); // Reinicia los índices
                    $digitos = (int) $nivel[0]['digitos'];
                    $nivel = (int) $nivel[0]['Id_nivel'];
                    $primerDigito = (int) substr($cuenta, 0, 1);
                    if (in_array($primerDigito, [2, 3, 4])) {
                        $naturaleza = "CREDITO";
                    } else {
                        $naturaleza = "DEBITO";
                    }

                    $tipo = $nivel == 5 ? 'Auxiliar' : 'Mayor';

                    if ($digitos > 1) {
                        //revisar cuenta mayor
                        $cuentaMayor = substr($cuenta, 0, $totalDigitos - $digitos);
                        if ($this->model->existeCuenta($cuentaMayor) > 0) {
                            $arrResponse = ["status" => true, "naturaleza" => $naturaleza, "tipo" => $tipo];
                        } else {
                            $arrResponse = ["status" => false, "msg" => "No tiene una cuenta mayor creada"];
                        }
                    } else {
                        $arrResponse = ["status" => true, "naturaleza" => $naturaleza, "tipo" => $tipo];
                    }
                } else {
                    $arrResponse = ["status" => false, "msg" => "La cantidad de digitos no concuerda para una cuenta contable"];
                }
            } else {
                $arrResponse = ["status" => false, "msg" => "Esta cuenta contable ya ha sido creada"];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (!empty($_SESSION)) {
            $arrDatos = [
                'cuenta' => strClean($_POST['cuenta']),
                'descripcion' => replaceChar(strClean($_POST['descripcion'])),
                'naturaleza' => $_POST['naturaleza'],
                'tipo' => $_POST['tipo']
            ];

            $request = $this->model->insertCuentaContable($arrDatos);
            if ($request) {
                $arrResponse = ["status" => true, "msg" => "Guardado de cuenta contable se realizo con exito"];
            } else {
                $arrResponse = ["status" => false, "msg" => "Error en el guardado de la cuenta contable"];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    /**
     * The options of the Naturaleza and Estado filters.
     */
    public function getInitialSearch(): void
    {
        $repository = new ChartOfAccountsRepository(Database::mysqli());
        $this->respond(['naturalezas' => $repository->natures(), 'estados' => $repository->statuses()]);
    }

    /**
     * POST the Buscar filters (see ChartOfAccountsFilters::fromInput()):
     * every account they find.
     */
    public function getDataSearch(): void
    {
        $this->respond(['data' => (new ChartOfAccountsRepository(Database::mysqli()))->search(ChartOfAccountsFilters::fromInput($_POST))]);
    }

    /**
     * POST cuenta and tipo: 0 deactivates the account (Anular), 1 deletes it
     * (Eliminar) unless a voucher or an accounting concept uses it. Both need
     * the delete permission of the option, as their buttons do.
     */
    public function cambioEstado(): void
    {
        if (!checkPermiso('d', self::OPTION)) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        $code = is_scalar($_POST['cuenta'] ?? null) ? trim((string) $_POST['cuenta']) : '';
        $action = is_scalar($_POST['tipo'] ?? null) ? (string) $_POST['tipo'] : '';
        $repository = new ChartOfAccountsRepository(Database::mysqli());

        if ($action === '0') {
            $repository->deactivate($code);
            $this->respond(['status' => true]);
        }
        if ($action === '1') {
            $this->respond($repository->delete($code)
                ? ['status' => true]
                : ['status' => false, 'msg' => 'La cuenta ha sido usada en comprobantes o en parametrizaciones']);
        }

        $this->respond(['status' => false, 'msg' => 'Acción no válida']);
    }

    public function getInitialView()
    {
        if (!empty($_SESSION)) {
            $cuenta = strClean($_POST['cuenta']);
            $request = $this->model->getViewCuentaContable($cuenta);
            if (!empty($request)) {
                $arrResponse = ["status" => true, "data" => $request];
            } else {
                $arrResponse = ["status" => false, "msg" => "Información de cuenta contable no encontrada"];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function update()
    {
        if (!empty($_SESSION)) {
            $arrDatos = [
                'cuenta' => strClean($_POST['cuenta']),
                'descripcion' => replaceChar(strClean($_POST['descripcion'])),
                'naturaleza' => $_POST['naturaleza']
            ];
            $request = $this->model->updateCuentaContable($arrDatos);
            if ($request) {
                $arrResponse = ["status" => true, "msg" => "Actualización de cuenta contable se realizo con exito"];
            } else {
                $arrResponse = ["status" => false, "msg" => "Error en actualización de la cuenta contable"];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
