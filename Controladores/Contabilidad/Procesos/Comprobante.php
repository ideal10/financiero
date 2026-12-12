<?php
use App\Accounting\ClosedPeriod;
use App\Accounting\CostCenterRepository;
use App\Accounting\Voucher\VoucherEditor;
use App\Accounting\Voucher\VoucherNames;
use App\Accounting\Voucher\VoucherPickerSearch;
use App\Accounting\Voucher\VoucherRepository;
use App\Accounting\Voucher\VoucherScreenRequest;
use App\Accounting\Voucher\VoucherScreenResponse;
use App\Database;
use PhpOffice\PhpSpreadsheet\IOFactory;

class Comprobante extends Controllers{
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
        if(!empty($_SESSION)){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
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
        if(!empty($_SESSION)){  
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/crear"],
                "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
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
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/crear"],
                "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
                "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                "pdf" => ["mostrar"=>true,"funcion"=>"exportData('pdf')"],
            ];
            $data['titulo_pagina'] = "Comprobante Contable";
            $data['nombre_tipo_pagina'] = "Buscar";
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

    public function excelBuscar() {
        if(!empty($_SESSION)){
            $data['titulo_pagina'] = "COMPROBANTE CONTABLE";
            $data['modulo'] = "CONTABILIDAD";
            $data['nombre_archivo'] ="comprobante_contable_".$_POST['consecutivo'];
            $data['data'] = [
                "tipo_comprobante" => $_POST['tipo_comprobante'],
                "consecutivo" => $_POST['consecutivo'],
                "fecha" => $_POST['fecha'],
                "items" => $_POST['items']
            ];
            
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-excel-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function pdfBuscar() {
        if(!empty($_SESSION)){
            $data['titulo_pagina'] = "COMPROBANTE CONTABLE";
            $data['modulo'] = "CONTABILIDAD";
            $data['nombre_archivo'] ="comprobante_contable_";
            $data['data'] = [
                "categoria" => $_POST['categoria'],
                "tipo_comprobante" => $_POST['tipo_comprobante'],
                "consecutivo" => $_POST['consecutivo'],
                "fecha" => $_POST['fecha'],
                "concepto" => $_POST['concepto'],
                "estado" => $_POST['estado'],
                "items" => $_POST['items']
            ];
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-pdf-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getInitialData() {
        if(!empty($_SESSION)) {
            $arrResponse = ["tipo_comprobantes" => getAllTipoComprobantes('', 'N'), "centro_costos" => getAllCentroCostos(), "fecha_bloqueo" => getFechaBlock($_SESSION['cedulausu'])];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getConsecutivo() {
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
        $page = VoucherScreenRequest::pickerPage($_POST);
        $search = (new VoucherPickerSearch(Database::mysqli()))->accounts((string) ($_POST['search'] ?? ''), $page['per_page'], $page['page']);
        $this->respond(VoucherScreenResponse::accounts($search));
    }

    /**
     * The name of a typed account: POST cuenta.
     */
    public function nombreCuentaContable() {
        $account = replaceChar(strClean($_POST['cuenta'] ?? ''));
        $this->respond(VoucherScreenResponse::accountName((new VoucherNames(Database::mysqli()))->account($account)));
    }

    /**
     * The third party picker: POST search, limite_pagina and pagina_actual.
     */
    public function terceros() {
        $page = VoucherScreenRequest::pickerPage($_POST);
        $search = (new VoucherPickerSearch(Database::mysqli()))->thirdParties((string) ($_POST['search'] ?? ''), $page['per_page'], $page['page']);
        $this->respond(VoucherScreenResponse::thirdParties($search));
    }

    /**
     * The name of a typed third party: POST documento.
     */
    public function nombreTercero() {
        $document = replaceChar(strClean($_POST['documento'] ?? ''));
        $this->respond(VoucherScreenResponse::thirdPartyName((new VoucherNames(Database::mysqli()))->thirdParty($document)));
    }

    public function cargueFormato() {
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
        $this->respond(VoucherScreenResponse::types((new VoucherRepository(Database::mysqli()))->types((string) ($_POST['categoria'] ?? ''))));
    }

    /**
     * A voucher with its lines, the numbers of its type and its reversal:
     * POST tipo_comprobante and consecutivo, the last voucher of the type
     * when consecutivo is empty.
     */
    public function dataComprobante() {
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
     * consecutivo, fecha, concepto and items (JSON), when the user may
     * change documents of that date. The voucher is left as it was when a
     * write fails.
     */
    public function update() {
        $connection = Database::mysqli();
        $date = (string) ($_POST['fecha'] ?? '');
        if (! (new ClosedPeriod($connection))->isOpenFor((string) $_SESSION['cedulausu'], $date)) {
            $this->respond(['status' => false, 'msg' => 'Fecha de comprobante se encuentra bloqueada!']);
        }

        try {
            (new VoucherEditor($connection))->update(
                (string) ($_POST['tipo_comprobante'] ?? ''),
                (string) ($_POST['consecutivo'] ?? ''),
                $date,
                replaceChar(strClean($_POST['concepto'] ?? '')),
                VoucherScreenRequest::lines((string) ($_POST['items'] ?? '')),
            );
        } catch (Throwable $e) {
            error_log('Comprobante contable: '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => 'Error al actualizar comprobante']);
        }
        $this->respond(['status' => true, 'msg' => 'Comprobante actualizado con exito!']);
    }

    /**
     * Annuls the voucher: POST tipo_comprobante, consecutivo and fecha, when
     * the user may change documents of that date.
     */
    public function anular() {
        $connection = Database::mysqli();
        if (! (new ClosedPeriod($connection))->isOpenFor((string) $_SESSION['cedulausu'], (string) ($_POST['fecha'] ?? ''))) {
            $this->respond(['status' => false, 'msg' => 'Fecha de comprobante se encuentra bloqueada!']);
        }

        (new VoucherEditor($connection))->annul((string) ($_POST['tipo_comprobante'] ?? ''), (string) ($_POST['consecutivo'] ?? ''));
        $this->respond(['status' => true, 'msg' => 'Comprobante anulado con exito!']);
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
