<?php
use App\Accounting\CostCenterRepository;
use App\Audit\AuditContext;
use App\Accounting\Voucher\VoucherChanges;
use App\Accounting\Voucher\VoucherExport;
use App\Accounting\Voucher\VoucherNames;
use App\Accounting\Voucher\VoucherPdf;
use App\Accounting\Voucher\VoucherPickerSearch;
use App\Accounting\Voucher\VoucherRepository;
use App\Accounting\Voucher\VoucherScreenRequest;
use App\Accounting\Voucher\VoucherScreenResponse;
use App\Accounting\Voucher\VoucherSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Procesos > Comprobantes: the Crear and Buscar screens of
 * the accounting voucher. Every action needs the menu option's permission:
 * read to see, search and export; write to create; update to save changes;
 * delete to annul.
 */
class Comprobante extends Controllers{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'contabilidad/procesos/comprobantes/buscar';

    public function __construct(){
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if(empty($_SESSION)){
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear(){
        $this->requirePermission('w');
        if(!empty($_SESSION)){
            $data['botones'] = [
                "guardar" => ["mostrar"=>checkPermiso('w', self::OPTION),"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/crear"],
                "atras" => ["mostrar"=>false,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
            ];
            $data['titulo_pagina'] = "Comprobante Contable";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "cont";
            $data['vue'] = true;
            $data['js'] = "/Contabilidad/Procesos/comprobante.js";
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }
    public function ver($params){
        $this->requirePermission('r');
        if(!empty($_SESSION)){  
            $data['botones'] = [
                "nuevo" => ["mostrar"=>checkPermiso('w', self::OPTION),"url"=>URL."/contabilidad/procesos/comprobantes/crear"],
                "guardar" => ["mostrar"=>checkPermiso('u', self::OPTION),"funcion"=>"update()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
                "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/buscar/"],
            ];
            $data['titulo_pagina'] = "Comprobante Contable";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "cont";
            $data['consecutivo'] = $params;
            $data['vue'] = true;
            $data['js'] = "/Contabilidad/Procesos/comprobante.js";
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }
    public function buscar($params){
        $this->requirePermission('r');
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>checkPermiso('w', self::OPTION),"url"=>URL."/contabilidad/procesos/comprobantes/crear"],
                "guardar" => ["mostrar"=>checkPermiso('u', self::OPTION),"funcion"=>"update()"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
                "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                "pdf" => ["mostrar"=>true,"funcion"=>"exportData('pdf')"],
            ];
            $data['titulo_pagina'] = "Comprobante Contable";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['puede_editar'] = checkPermiso('u', self::OPTION);
            $data['puede_anular'] = checkPermiso('d', self::OPTION);
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "cont";
            $data['consecutivo'] = $params;
            $data['vue'] = true;
            $data['js'] = "/Contabilidad/Procesos/comprobante.js";
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function excelFormato(){
        $this->requirePermission('w');
        if(!empty($_SESSION)){
            $data['titulo_pagina'] = "FORMATO CARGUE DE COMPROBANTE CONTABLE";
            $data['modulo'] = "CONTABILIDAD";
            $data['nombre_archivo'] ="formato_comprobante_manual_".random_int(0, mt_getrandmax())*1000;;
            $data['data'] = $_POST['data'];
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-formato-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    /**
     * The Excel of the stored voucher: POST tipo_comprobante and consecutivo.
     */
    public function excelBuscar() {
        $this->requirePermission('r');
        $connection = Database::mysqli();
        $export = $this->storedVoucher($connection);

        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new VoucherSpreadsheet(Issuer::current($connection), $export, date('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="'.$export->fileName().'.xlsx"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * The PDF of the stored voucher: POST tipo_comprobante and consecutivo.
     */
    public function pdfBuscar() {
        $this->requirePermission('r');
        $connection = Database::mysqli();
        $export = $this->storedVoucher($connection);

        $pdf = new VoucherPdf(
            Issuer::current($connection),
            $export,
            (new VoucherNames($connection))->user((string) ($_SESSION['cedulausu'] ?? '')),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        );
        $pdf->render()->Output($export->fileName().'.pdf', 'I');
        die();
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getInitialData() {
        $this->requirePermission('w', json: true);
        if(!empty($_SESSION)) {
            $arrResponse = ["tipo_comprobantes" => getAllTipoComprobantes('', 'N'), "centro_costos" => getAllCentroCostos(), "fecha_bloqueo" => getFechaBlock($_SESSION['cedulausu'])];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getConsecutivo() {
        $this->requirePermission('w', json: true);
        if(!empty($_SESSION)) {
            $tipoComprobante = strClean($_POST['tipo_comprobante']);
            $consecutivo = $this->model->getConsecutivoComprobante($tipoComprobante);
            $arrResponse = ["consecutivo" => $consecutivo];    
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();   
    }

    /**
     * The account picker: POST search, limite_pagina and pagina_actual.
     */
    public function cuentasContables() {
        $this->requirePermission('r', json: true);
        $page = VoucherScreenRequest::pickerPage($_POST);
        $search = (new VoucherPickerSearch(Database::mysqli()))->accounts((string) ($_POST['search'] ?? ''), $page['per_page'], $page['page']);
        $this->respond(VoucherScreenResponse::accounts($search));
    }

    /**
     * The name of a typed account: POST cuenta.
     */
    public function nombreCuentaContable() {
        $this->requirePermission('r', json: true);
        $account = replaceChar(strClean($_POST['cuenta'] ?? ''));
        $this->respond(VoucherScreenResponse::accountName((new VoucherNames(Database::mysqli()))->account($account)));
    }

    /**
     * The third party picker: POST search, limite_pagina and pagina_actual.
     */
    public function terceros() {
        $this->requirePermission('r', json: true);
        $page = VoucherScreenRequest::pickerPage($_POST);
        $search = (new VoucherPickerSearch(Database::mysqli()))->thirdParties((string) ($_POST['search'] ?? ''), $page['per_page'], $page['page']);
        $this->respond(VoucherScreenResponse::thirdParties($search));
    }

    /**
     * The name of a typed third party: POST documento.
     */
    public function nombreTercero() {
        $this->requirePermission('r', json: true);
        $document = replaceChar(strClean($_POST['documento'] ?? ''));
        $this->respond(VoucherScreenResponse::thirdPartyName((new VoucherNames(Database::mysqli()))->thirdParty($document)));
    }

    public function cargueFormato() {
        $this->requirePermission('w', json: true);
        if (!empty($_SESSION)) {
            $data = [];
            $error = false;
            $tmpfname = $_FILES['file']['tmp_name'];
            $excelReader = IOFactory::createReaderForFile($tmpfname);
            $excelObj = $excelReader->load($tmpfname);
            $hojaDatos = $excelObj->getSheet(0);
            $lastRowFormatos = $hojaDatos->getHighestRow();

            for ($i=4; $i <= $lastRowFormatos ; $i++) {
                $cuenta = (int) $hojaDatos->getCell("A$i")->getValue();
                $tercero = (int) $hojaDatos->getCell("B$i")->getValue();
                $centroCosto = str_pad($hojaDatos->getCell("C$i")->getValue(), 2, "0", STR_PAD_LEFT); //Agregar un cero por delante
                $detalle = replaceChar(strClean($hojaDatos->getCell("D$i")->getValue())); //Limpiar
                $valorDebito = round($hojaDatos->getCell("E$i")->getValue(), 2); //redondear a dos cifras
                $valorCredito = round($hojaDatos->getCell("F$i")->getValue(), 2); //redondear a dos cifras

                $requestCuenta = $this->model->existeCuentaContable($cuenta);
                if (empty($requestCuenta)) {
                    $error = true;
                    $arrResponse = ["status" => false, "msg" => "La cuenta $cuenta en la fila $i no existe en el catálogo de cuentas o no corresponde a una cuenta auxiliar. Por favor, verifique la información e intente nuevamente."];
                    goto salir;
                }

                $requestTercero = getTercero($tercero);
                if (empty($requestTercero)) {
                    $error = true;
                    $arrResponse = ["status" => false, "msg" => "El tercero $tercero en la fila $i no existe en la base de datos de terceros del sistema. Por favor, verifique la información e intente nuevamente."];
                    goto salir;
                }

                $requestCentroCosto = $this->model->existeCentroCosto($centroCosto);
                if (empty($requestCentroCosto)) {
                    $error = true;
                    $arrResponse = ["status" => false, "msg" => "El centro de costo $centroCosto en la fila $i no esta creado en el sistema. Por favor, verifique la información e intente nuevamente."];
                    goto salir;
                }

                $nombreCuenta = $requestCuenta['nombre'];
                $nombreTercero = $requestTercero['nombre'];
                $nombreCentroCosto = $requestCentroCosto['nombre'];

                $arrTemp = [
                    "numero_cuenta" => $cuenta,
                    "cuenta" => $cuenta . " - " . $nombreCuenta,
                    "documento" => $tercero,
                    "tercero" => $tercero . " - " . $nombreTercero,
                    "nombre_centro_costo" => $nombreCentroCosto,
                    "centro_costo" => $centroCosto,
                    "detalle" => $detalle,
                    "valor_debito" => $valorDebito,
                    "valor_debito_format" => number_format($valorDebito, 2),
                    "valor_credito" => $valorCredito,
                    "valor_credito_format" => number_format($valorCredito, 2)
                ];
                
                array_push($data, $arrTemp);
            }

            if ($error == false) {
                //Se genera un error en las validaciones
                $arrResponse = ["status" => true, "data" => $data];
            }

            salir:

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save() {
        $this->requirePermission('w', json: true);
        if (!empty($_SESSION)) {
            $arrCab = [
                "tipo_comprobante" => $_POST['tipo_comprobante'],
                "fecha" => $_POST['fecha'],
                "concepto" => replaceChar(strClean($_POST['concepto']))
            ];
            if (checkBlock($_SESSION['cedulausu'], $arrCab['fecha'])) {
                $arrItems = json_decode($_POST['items'], true);
    
                $requestSave = $this->model->insertComprobante($arrCab, $arrItems);
    
                if ($requestSave['status']) {
                    $categoria = $this->model->getCategoriaComprobante($arrCab['tipo_comprobante']);
                    $arrResponse = ["status" => true, "msg" => "Comprobante contable guardado con exito!", "categoria" => $categoria, "consecutivo" => $requestSave['consecutivo']];
                } else {
                    $arrResponse = ["status" => false, "msg" => "Error al guardar el comprobante"];
                }
            } else {
                $arrResponse = ["status" => false, "msg" => "La fecha seleccionada se encuentra bloqueada por el administrador"];
            }

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    /**
     * The categories and cost centers the search form opens with.
     */
    public function getInitialSearch() {
        $this->requirePermission('r', json: true);
        $connection = Database::mysqli();
        $this->respond(VoucherScreenResponse::searchOptions(
            (new VoucherRepository($connection))->categories(),
            (new CostCenterRepository($connection))->active(),
        ));
    }

    /**
     * The voucher types of a category: POST categoria.
     */
    public function tipoComprobantes() {
        $this->requirePermission('r', json: true);
        $this->respond(VoucherScreenResponse::types((new VoucherRepository(Database::mysqli()))->types((string) ($_POST['categoria'] ?? ''))));
    }

    /**
     * A voucher with its lines, the numbers of its type and its reversal:
     * POST tipo_comprobante and consecutivo, the last voucher of the type
     * when consecutivo is empty.
     */
    public function dataComprobante() {
        $this->requirePermission('r', json: true);
        $connection = Database::mysqli();
        $vouchers = new VoucherRepository($connection);
        $type = (string) ($_POST['tipo_comprobante'] ?? '');

        $fixedFlag = $vouchers->fixedFlag($type);
        $header = $vouchers->header($type, (string) ($_POST['consecutivo'] ?? ''));
        if ($header === null) {
            $this->respond(['status' => false]);
        }

        $this->respond(VoucherScreenResponse::voucher(
            $header,
            $vouchers->lines($type, $header->number, new VoucherNames($connection)),
            $vouchers->numbers($type),
            $vouchers->reversal($type, $header->number),
            $fixedFlag,
        ));
    }

    /**
     * Replaces the voucher's lines, date and concept: POST tipo_comprobante,
     * consecutivo, fecha, concepto and items (JSON). The stored voucher must
     * be editable, active, without reversal and balanced, and the user must
     * be allowed to change documents of its stored and new dates (see
     * VoucherChanges). The
     * voucher is left as it was when a write fails.
     */
    public function update() {
        $this->requirePermission('u', json: true);
        try {
            $error = (new VoucherChanges(Database::mysqli()))->update(
                (string) $_SESSION['cedulausu'],
                (string) ($_POST['tipo_comprobante'] ?? ''),
                (string) ($_POST['consecutivo'] ?? ''),
                (string) ($_POST['fecha'] ?? ''),
                replaceChar(strClean($_POST['concepto'] ?? '')),
                VoucherScreenRequest::lines((string) ($_POST['items'] ?? '')),
                $this->auditContext(),
            );
        } catch (Throwable $e) {
            error_log('Comprobante contable: '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => 'Error al actualizar comprobante']);
        }

        $this->respond($error === null
            ? ['status' => true, 'msg' => 'Comprobante actualizado con exito!']
            : ['status' => false, 'msg' => $error]);
    }

    /**
     * Annuls the voucher: POST tipo_comprobante and consecutivo. The stored
     * voucher must be editable and active, and the user must be allowed to
     * change documents of its stored date (see VoucherChanges).
     */
    public function anular() {
        $this->requirePermission('d', json: true);
        try {
            $error = (new VoucherChanges(Database::mysqli()))->annul(
                (string) $_SESSION['cedulausu'],
                (string) ($_POST['tipo_comprobante'] ?? ''),
                (string) ($_POST['consecutivo'] ?? ''),
                $this->auditContext(),
            );
        } catch (Throwable $e) {
            error_log('Comprobante contable: '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => 'Error al anular comprobante']);
        }

        $this->respond($error === null
            ? ['status' => true, 'msg' => 'Comprobante anulado con exito!']
            : ['status' => false, 'msg' => $error]);
    }

    /**
     * The voucher posted for export, as it is stored; a short message
     * instead when there is none.
     */
    private function storedVoucher(mysqli $connection): VoucherExport
    {
        $export = VoucherExport::load(
            new VoucherRepository($connection),
            new VoucherNames($connection),
            (string) ($_POST['tipo_comprobante'] ?? ''),
            (string) ($_POST['consecutivo'] ?? ''),
        );
        if ($export === null) {
            echo 'El comprobante no existe.';
            die();
        }

        return $export;
    }

    /**
     * Who is acting, from where and when, for the audit log; null when the
     * menu option is not in the session.
     */
    private function auditContext(): ?AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];
        if (($option['modulo'] ?? '') === '') {
            return null;
        }

        return new AuditContext(
            (int) $option['modulo'],
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, self::OPTION)) {
            return;
        }

        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        header('location: '.URL);
        die();
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function respond(array $response): never
    {
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
