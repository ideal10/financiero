<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class IncapacidadModel extends Mysql{
        private $intConsecutivo;
        private $strMeses;
        private $strFecha;
        private $strFechaInicial;
        private $strFechaFinal;
        private $strCheckArl;
        private $strCheckEps;
        private $strCheckPara;
        private $intTotal;
        private $intTotalVacaciones;
        private $strCodEps;
        private $strCodEpsAnt;
        private $intVigencia;
        private $strTipo;

        function __construct(){
            parent::__construct();
        }

        public function insertData(string $strFecha,string $strFechaInicial,string $strFechaFinal, string $strCheckArl,
        string $strCheckEps,string $strCheckPara,$strMeses,int $intTotal,int $intTotalVacaciones,
        array $arrContrato,string $strCodEps,string $strCodEpsAnt,int $intVigencia,string $strTipo){
            $this->strFecha = $strFecha;
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strCheckArl = $strCheckArl;
            $this->strCheckEps = $strCheckEps;
            $this->strCheckPara = $strCheckPara;
            $this->strMeses = $strMeses;
            $this->intTotal = $intTotal;
            $this->intTotalVacaciones = $intTotalVacaciones;
            $this->strCodEps = $strCodEps;
            $this->strCodEpsAnt = $strCodEpsAnt;
            $this->intVigencia = $intVigencia;
            $this->strTipo = $strTipo;
            $sql="INSERT INTO hum_incapacidades (fecha,doc_funcionario,cod_inca_n,cod_inca_a,salario,fecha_ini,fecha_fin,valor_total,paga_ibc,paga_arl,paga_para,
            meses,dias_total,estado,cod_fun,vigencia,tipo_inca) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $request = $this->insert($sql,[
                $this->strFecha,
                $arrContrato['tercero'],
                $this->strCodEps,
                $this->strCodEpsAnt,
                $arrContrato['salario'],
                $this->strFechaInicial,
                $this->strFechaFinal,
                $this->intTotal,
                $this->strCheckEps,
                $this->strCheckArl,
                $this->strCheckPara,
                $this->strMeses,
                $this->intTotalVacaciones,
                "S",
                $arrContrato['codigo'],
                $this->intVigencia,
                $this->strTipo
            ]);
            return $request;
        }
        public function insertDet(int $intConsecutivo,array $data,array $contrato,string $strTipo ){
            $this->intConsecutivo = $intConsecutivo;
            $this->strTipo = $strTipo;
            $this->delete("DELETE FROM hum_incapacidades_det WHERE num_inca = $this->intConsecutivo");
            $sql = "INSERT INTO hum_incapacidades_det(doc_funcionario,num_inca,tipo_inca,porcentaje,mes,dias_inca,
            valor_dia,valor_total,estado,cod_fun,vigencia) VALUES(?,?,?,?,?,?,?,?,?,?,?)";
            foreach ($data as $e) {
                $this->insert($sql,[
                    $contrato['tercero'],
                    $this->intConsecutivo,
                    $this->strTipo,
                    $e['porcentaje'],
                    $e['mes'],
                    $e['dias'],
                    $e['valor_dia'],
                    $e['valor_total'],
                    "S",
                    $contrato['codigo'],
                    $e['vigencia']
                ]);

            }
        }
        public function updateData(int $intConsecutivo,string $strFecha,string $strFechaInicial,string $strFechaFinal, string $strCheckArl,
        string $strCheckEps,string $strCheckPara,$strMeses,int $intTotal,int $intTotalVacaciones,
        array $arrContrato,string $strCodEps,string $strCodEpsAnt,int $intVigencia,string $strTipo){
            $this->strFecha = $strFecha;
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strCheckArl = $strCheckArl;
            $this->strCheckEps = $strCheckEps;
            $this->strCheckPara = $strCheckPara;
            $this->strMeses = $strMeses;
            $this->intTotal = $intTotal;
            $this->intTotalVacaciones = $intTotalVacaciones;
            $this->strCodEps = $strCodEps;
            $this->strCodEpsAnt = $strCodEpsAnt;
            $this->intConsecutivo = $intConsecutivo;
            $this->intVigencia = $intVigencia;
            $this->strTipo = $strTipo;

            $sql="UPDATE hum_incapacidades SET cod_inca_n=?,cod_inca_a=?,salario=?,fecha_ini=?,fecha_fin=?,valor_total=?,paga_ibc=?,paga_arl=?,paga_para=?,
            meses=?,dias_total=?,vigencia=?,tipo_inca=? WHERE num_inca = $this->intConsecutivo";

            $request = $this->update($sql,[
                $this->strCodEps,
                $this->strCodEpsAnt,
                $arrContrato['salario'],
                $this->strFechaInicial,
                $this->strFechaFinal,
                $this->intTotal,
                $this->strCheckEps,
                $this->strCheckArl,
                $this->strCheckPara,
                $this->strMeses,
                $this->intTotalVacaciones,
                $this->intVigencia,
                $this->strTipo
            ]);
            return $request;
        }
        public function updateStatus(int $intConsecutivo,string $estado){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE hum_incapacidades SET estado = ? WHERE num_inca = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
            return $request;
        }
        public function selectEdit($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT fecha,doc_funcionario,cod_inca_n,cod_inca_a,salario,fecha_ini,fecha_fin,valor_total,paga_ibc,paga_arl,paga_para,
            meses,dias_total,estado,cod_fun,tipo_inca
            FROM hum_incapacidades WHERE num_inca = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "SELECT *,dias_inca as dias FROM hum_incapacidades_det WHERE num_inca = $this->intConsecutivo";
                $request['det'] = $this->select_all($sql);
            }
            return $request;
        }
        public function selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$strTercero){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $sql = "SELECT cab.num_inca,
            cab.valor_total,
            cab.estado,
            cab.tipo_inca as licencia,
            cab.meses,
            cab.doc_funcionario as tercero,
            cab.dias_total as dias,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre,
            DATE_FORMAT(cab.fecha_ini,'%d/%m/%Y') as fecha_inicial,
            DATE_FORMAT(cab.fecha_fin,'%d/%m/%Y') as fecha_final,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
            FROM hum_incapacidades cab
            LEFT JOIN terceros t ON cab.doc_funcionario = t.cedulanit
            WHERE cab.fecha_ini BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.num_inca LIKE '$strCodigo%' AND cab.doc_funcionario LIKE '$strTercero%'
            ORDER BY cab.num_inca DESC $limit";

            $sqlTotal = "SELECT cab.num_inca,
            cab.valor_total,
            cab.estado,
            cab.tipo_inca as licencia,
            cab.meses,
            cab.doc_funcionario as tercero,
            cab.dias_total as dias,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre,
            DATE_FORMAT(cab.fecha_ini,'%d/%m/%Y') as fecha_inicial,
            DATE_FORMAT(cab.fecha_fin,'%d/%m/%Y') as fecha_final,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
            FROM hum_incapacidades cab
            LEFT JOIN terceros t ON cab.doc_funcionario = t.cedulanit
            WHERE cab.fecha_ini BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.num_inca LIKE '$strCodigo%' AND cab.doc_funcionario LIKE '$strTercero%'
            ORDER BY cab.num_inca DESC";

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];

            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
            }
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
            return $arrResponse;
        }
        public function selectLicencias(){
            $sql = "SELECT valor_final as id,valor_inicial as nombre FROM dominios WHERE tipo = 'S' AND nombre_dominio LIKE 'LICENCIAS'";
            $request = $this->select_all($sql);
            array_push($request,["id"=>"LB","nombre"=>"LIC. INCAPACIDAD LABORAL"]);
            return $request;
        }
        public function selectPorcentajes(){
            $sql="SELECT codigo as id,porcentaje FROM hum_porcentajesinca WHERE estado='S' ";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectGenerales(){
            $sql = "SELECT salario,transporte,alimentacion FROM admfiscales ORDER BY vigencia DESC";
            $request = $this->select($sql);
            return $request;
        }
        public function selectMeses(): array{
            $sql = "SELECT * FROM meses WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectContratos(){
            $sql = "SELECT
            cab.id as codigo,
            cab.tercero,
            cab.tipo,
            cab.periodo,
            DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
            DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
            cab.banco,
            cab.cuenta,
            cab.cargo_id,
            cab.estado,
            cab.automatico,
            c.nombrecargo as nombre_cargo,
            s.valor as salario,
            s.id_nivel as escala,
            s.nombre as nivel_salarial,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre,
            b.nombre as nombre_banco,
            p.nombre as nombre_periodo,
            t.direccion,
            t.tipodoc,
            p.dias
            FROM hum_contratos cab
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
            LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
            LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
            LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
            WHERE cab.estado != 'TERMINADO'
            ORDER BY cab.id DESC";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $contrato = $request[$i];
                    if($contrato['estado'] =="RENOVADO"){
                        $idContrato = $contrato['codigo'];
                        $sqlRev = "SELECT
                        cab.id,
                        cab.tercero,
                        cab.tipo,
                        cab.periodo,
                        DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
                        DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
                        cab.banco,
                        cab.cuenta,
                        cab.cargo_id,
                        cab.novedad_id,
                        cab.jornada,
                        cab.contrato,
                        c.nombrecargo as nombre_cargo,
                        s.valor as salario,
                        s.id_nivel as escala,
                        s.nombre as nivel_salarial,
                        CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                        THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                        ELSE t.razonsocial END AS nombre,
                        b.nombre as nombre_banco,
                        p.nombre as nombre_periodo,
                        t.direccion,
                        t.tipodoc,
                        p.dias
                        FROM hum_contratos_renovacion cab
                        LEFT JOIN terceros t ON cab.tercero = t.cedulanit
                        LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
                        LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
                        LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
                        LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
                        LEFT JOIN hum_contratos_novedades nov ON nov.id = cab.novedad_id
                        WHERE nov.contrato_id = $idContrato
                        AND cab.fecha_inicial = (SELECT max(re.fecha_inicial) FROM hum_contratos_renovacion re WHERE re.novedad_id = cab.novedad_id)
                        ORDER BY nov.id DESC";
                        $arrRev = $this->select($sqlRev);
                        $request[$i]['fecha_inicial'] = $arrRev['fecha_inicial'];
                        $request[$i]['fecha_final'] = $arrRev['fecha_final'];
                        $request[$i]['salario'] = $arrRev['salario'];
                        $request[$i]['nombre_cargo'] = $arrRev['nombre_cargo'];
                        $request[$i]['nombre_periodo'] = $arrRev['nombre_periodo'];
                        $request[$i]['tipo'] = $arrRev['tipo'];

                    }
                    $request[$i]['is_checked'] = 0;
                }
            }
            return $request;
        }
    }
?>
