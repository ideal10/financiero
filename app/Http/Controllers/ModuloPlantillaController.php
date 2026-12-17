<?php
namespace App\Http\Controllers;

    /*
        //CONTROLADORES

        En la carpeta controladores se encuentran los archivos que comunican el modelo (consulta a base de datos)
        con el controlador y la vista (html,css,javascript)

        El nombre del archivo controlador y la clase usará el estilo PascalCase con el siguiente orden: ModuloProceso

        Ejemplo, estoy trabajando en el modulo de transporte, el proceso se llama "liquidación de trámites", asi que, el nombre del archivo quedaría:

        TransLiquidacionTramite.php y la clase se llamaría igual, es decir: class TransLiquidacionTramite

        Una vez creado el controlador, en la carpeta vistas debe crear una carpeta con el mismo nombre del controlador con el estilo PascalCase y dentro de ella
        se van a ubicar las vistas, entonces:

        Vistas->TransLiquidacionTramite

        //MODELOS
        Para comunicarse con la base de datos, debe crear el modelo en la carpeta Modelos, el nombre del archivo y clase deben llamarse igual al del controlador
        añadiendo la palabra Model, es decir, mi controlador es ModuloPlantilla entonces mi modelo es ModuloPlantillaModel

     */
    class ModuloPlantillaController extends Controller{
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
        /*
        //VISTAS

        Aquí es donde se crean los métodos que se van a comportar como vistas, puede poner el nombre que desee pero lo ideal es seguir un orden,
        es decir, que si mi vista será un buscar entonces creo el método llamado buscar. Dentro de las vistas se utiliza un arreglo asociativo
        con información que le enviaré a la vista. Cada vista por defecto debe contener lo siguiente:

        -Botones: va a contener todos los botones que requiero mostrar. Si manejan url, debo decirle la url,
        si el botón maneja una función, debo enviarle el nombre de la función

        -Modulo: la abreviación del módulo, esto me sirve para mostrar las opciones de menu del modulo,

        -Tipo de página: Para indicarle a la vista que tipo de pagina es, si es 1 es un crear, 2 si es editar/ver y 3 si es buscar.
        cuando es un editar/ver se le envia el consecutivo.

        -js: Contiene el nombre del archivo javascript con el que voy a trabajar y el encargado de hacer las peticiones al servidor para acceder
        a las vistas y métodos del controlador. El nombre del archivo maneja el estilo snake_case con el orden modulo_proceso,ejemplo: trans_liquidacion_tramite.js
        Este archivo se debe crear en la carpeta assets/js

        -titulo de la vista: El titulo es el nombre del proceso, para este caso seria: "liquidación de trámites"

        -nombre tipo de vista: Si la vista es crear entonces el nombre es "crear", si es editar entonces "editar", etc.

        ¿Cómo se diferencia las vistas con los métodos?
        Las vistas van a contener el arreglo $data con información que le quiero enviar a la vista, además de ello, tengo que llamar un método para obtener el archivo
        que será mi vista. Este método se llama de la siguiente forma: $this->view->getView(this,'modulo_plantilla_crear',$data);

        el primer argumento, "this" es para hacer referencia a la clase, es decir, ModuloPlantilla; el siguiente argumento, es el nombre del archivo que será mi vista,
        por último, la información que le enviaré a la vista que en este caso es mi variable $data.

        //VISTAS CON PARÁMETROS

        La URL se conforma de la siguiente forma: url_base/controlador/metodo/parámetros
        quiere decir que para acceder al controlador,vistas y métodos, la url seria:
        financiero/ModuloPlantilla/crear, financiero/ModuloPlantilla/buscar, financiero/ModuloPlantilla/ver

        Pero, a la url puedo enviarle parámetros los cuales se van a separar por "/", el caso de la vista "ver" yo necesito enviarle el consecutivo, entonces:
        financiero/ModuloPlantilla/ver/1, en caso de requerir más parámetros entonces: financiero/ModuloPlantilla/ver/1/2/prueba/etc

        ¿Cómo manipulo los parámetros dentro mi método vista?
        El método vista debe recibir un argumento que por nomenclatura se llama $params,
        para este caso seria public function ver($params), esta variable va tener los parámetros de tipo cadena y separados
        por comas, con el ejemplo anterior, recibiria la siguiente cadena: "1,2,prueba,etc"
         */
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/ModuloPlantilla/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/ModuloPlantilla/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/ModuloPlantilla/buscar"],
                ];
                $data['titulo_pagina'] = "módulo plantilla";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "trans";
                $data['js'] = "modulo_plantilla.js";
                $this->view->getView($this,"modulo-plantilla-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/ModuloPlantilla/crear"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/ModuloPlantilla/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/ModuloPlantilla/buscar"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/ModuloPlantilla/pdf/".$params."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/ModuloPlantilla/buscar"],
                ];
                $data['titulo_pagina'] = "modulo plantilla";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "trans";
                $data['consecutivo'] = $params;
                $data['js'] = "modulo_plantilla.js";
                $this->view->getView($this,"modulo-plantilla-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/ModuloPlantilla/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/ModuloPlantilla/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportData('pdf')"],
                ];
                $data['titulo_pagina'] = "modulo plantilla";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "trans";
                $data['js'] = "modulo_plantilla.js";
                $this->view->getView($this,"modulo-plantilla-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function pdf($params){
            if(!empty($_SESSION)){
                $data['titulo_pagina'] = "RECIBO LIQUIDACIÓN DE TRÁMITE";
                $data['modulo'] = "ÁREA DE MOVILIDAD";
                $data['nombre_archivo'] ="recibo_liquidacion_recaudo_".random_int(0, mt_getrandmax())*1000;
                $data['data'] = $this->model->selectEdit($params);
                $this->view->getView($this,"modulo-plantilla-pdf-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function pdfBuscar(){
            if(!empty($_SESSION)){
                $data['titulo_pagina'] = "REPORTE LIQUIDACIÓN DE TRÁMITES";
                $data['modulo'] = "ÁREA DE MOVILIDAD";
                $data['nombre_archivo'] ="reporte_liquidacion_tramites_".random_int(0, mt_getrandmax())*1000;
                $data['data'] = $_POST['data'];
                $this->view->getView($this,"modulo-plantilla-pdf-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function excelBuscar(){
            if(!empty($_SESSION)){
                $data['titulo_pagina'] = "REPORTE LIQUIDACIÓN DE TRÁMITES";
                $data['modulo'] = "ÁREA DE MOVILIDAD";
                $data['nombre_archivo'] ="reporte_liquidacion_tramites_".random_int(0, mt_getrandmax())*1000;
                $data['data'] = $_POST['data'];
                $this->view->getView($this,"modulo-plantilla-excel-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }


        /*
        //MÉTODOS
        Los métodos son los encargados de comunicarse con el modelo (en caso de ser necesario) quien a su vez se comunica con la base de datos, para luego,
        manipular la información recibida en el controlador.

        Los nombres de los métodos utilizan el estilo camelCase, ejemplo: guardarDatos, obtenerDatos, etc.

        Cuando se llama a los métodos del modelo, se hace de la siguiente forma: $this->model->nombreMetodo()
        */

        public function save(){
            if(!empty($_SESSION)){
                if($_POST){
                    $arrResponse = ["status"=>true,"msg"=>"Guardado"];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectEdit($intId);
                    if(!empty($request)){
                        $arrData['recibo'] = array_first(is_array($request) ? array_filter($request,fn($e) => $e['tipo_mov'] == 101) : []);
                        if(count(is_countable($request) ? $request : (array) $request) > 1){
                            $arrData['reversado'] = array_first(is_array($request) ? array_filter($request,fn($e) => $e['tipo_mov'] == 301) : []);
                        }
                        $arrResponse = [
                            "status"=>true,
                            "data"=>$arrData,
                            "ingresos"=>$this->model->selectIngresosTramites(),
                            "consecutivos"=>getConsecutivos("trans_sin_recaudos_cab","id_recaudo")
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("trans_sin_recaudos_cab ","id_recaudo")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getInitialData(){
            if(!empty($_SESSION)){
                $arrData = [
                    "ingresos"=>$this->model->selectIngresosTramites()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getIngresoDet(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intCodigo = intval($_POST['codigo']);
                    $request = $this->model->selectIngreso($intCodigo);
                    if(!empty($request)){
                        $arrResponse = ["status"=>true,"data"=>$request];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Datos no encontrados"];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strBuscar = replaceChar(strClean($_POST['buscar']));
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $strEstado = strtoupper(strClean($_POST['estado']));
                    $strTercero = strtolower(replaceChar(strClean($_POST['tercero'])));
                    $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                    $strPlaca = strtoupper(replaceChar(strClean($_POST['placa'])));
                    if($strTipo == "buscar"){
                        $request = $this->model->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$strPlaca,$strTercero,$strCodigo,$strEstado);
                    }else if($strTipo == "terceros"){
                        $request = getPaginacionTerceros($intPaginas,$intPaginaNow, $strBuscar);
                    }else if($strTipo == "placas"){
                        $request = getPaginacionPlacas($intPaginas,$intPaginaNow, $strBuscar);
                    }else if($strTipo == "liquidacion"){
                        $request = $this->model->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar,$strPlaca,$strTercero,$strCodigo,"S");
                    }
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function changeData(){
            if(!empty($_SESSION)){
                if($_POST){
                    $arrResponse = ["status"=>true,"msg"=>"La liquidación se anuló correctamente."];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }

?>
