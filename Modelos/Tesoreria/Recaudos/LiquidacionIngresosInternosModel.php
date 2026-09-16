<?php

class LiquidacionIngresosInternosModel extends Mysql {
    private $intConsecutivo;
    private $strTercero;
    private $intComp;
    private $strFechaBusqueda;

    function __construct(){
        parent::__construct();
        $this->intComp = 26;
    }

    public function insertComprobanteCab(int $intConsecutivo,string $strFecha,string $strConcepto,float $floatTotal,$comp =28,$estado = 1){
        $sql = "INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
        VALUES(?,?,?,?,?,?,?,?,?)";
        $arrData = [$intConsecutivo,$this->intComp,$strFecha,$strConcepto,0,$floatTotal,$floatTotal,0,$estado];
        $request = $this->insert($sql,$arrData);
        return $request;
    }

    public function insertLiquidacionCab(int $intConsecutivo,string $strFecha,float $floatTotal,string $strConcepto,string $strTercero, string $strMedioPago){
        $strVigencia = explode("-",$strFecha)[0];
        $sql="INSERT INTO tesosinrecaudos(id_comp,fecha,vigencia,concepto,tercero,valortotal,estado,medio_pago)
        VALUES(?,?,?,?,?,?,?,?)";
        $arrData = [$intConsecutivo,$strFecha,$strVigencia,$strConcepto,$strTercero,$floatTotal,"S",$strMedioPago];
        $request = $this->insert($sql,$arrData);

        return $request;
    }

    public function insertLiquidacionDet(int $intConsecutivo,array $arrData,int $intCausacion,string $strTercero){
        $this->strTercero = $strTercero;
        $vigencia = date("Y");
        $request = 0;

        $this->delete("DELETE FROM comprobante_det WHERE numerotipo = ? AND tipo_comp =?",[
            $intConsecutivo,
            $this->intComp
        ]);

        $this->delete("DELETE FROM tesosinrecaudos_det WHERE id_recaudo = ?",[$intConsecutivo]);

        foreach ($arrData as $data) {
            $centroCosto = getCentroCosto($data['seccion']['codigo'])['id_cc'];
            $ingreso = $data['ingreso'];
            $fuente = $data['fuente'];
            if($intCausacion == 1){
                $indexConcepto = explode("-",$fuente['concepto'])[0];
                $idConcepto = $indexConcepto!="" ? $indexConcepto : $ingreso['concepto'];
                $arrConcepto = getConceptoDet($idConcepto,4,"C",$centroCosto);
                foreach($arrConcepto as $concepto){
                    $debito = $concepto['debito'] == "S" ?$data['valor'] : 0 ;
                    $credito = $concepto['debito'] != "S" ?$data['valor'] : 0 ;
                    $sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,numerotipo,tipo_comp)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                    $arrValuesDet = [
                        $this->intComp.' '.$intConsecutivo,
                        $concepto['cuenta'],
                        $this->strTercero,
                        $centroCosto,
                        'Causacion '.strtoupper($ingreso['codigo'])." ".$ingreso['nombre'],
                        $debito,
                        $credito,
                        1,
                        $vigencia,
                        $intConsecutivo,
                        $this->intComp
                    ];
                    $this->insert($sql,$arrValuesDet);
                }
            }
            $sql="INSERT INTO tesosinrecaudos_det (id_recaudo,ingreso,valor,estado,cc,fuente,seccion,cuentapres,cuenta_clasificadora)
            VALUES(?,?,?,?,?,?,?,?,?)";
            $arrValues = [
                $intConsecutivo,
                $data['ingreso']['codigo'],
                $data['valor'],'S',
                $centroCosto,
                $fuente['codigo'] != "" ? $fuente['codigo'] : "",
                $data['seccion']['codigo'],
                $fuente['codigo'] != "" ? $fuente['cuentapres'] : "",
                $fuente['codigo'] != "" ? $fuente['cuenta_clasificadora'] : ""
            ];
            $request = $this->insert($sql,$arrValues);
            
        }
        return $request;
    }

    public function updateDatos($data){
        $arrFecha = explode("-",$data["fecha"]);

        $sql = "UPDATE comprobante_cab SET 
        fecha =?, 
        total_debito=?,
        total_credito=? 
        WHERE numerotipo =? AND tipo_comp =?";

        $this->update($sql,[
            $data["fecha"],
            $data["total"],
            $data["total"],
            $data["consecutivo"],
            $this->intComp
        ]);

        $sql = "UPDATE tesosinrecaudos SET 
        fecha=?,
        vigencia=?,
        concepto=?,
        tercero=?,
        valortotal=?,
        medio_pago =? 
        WHERE id_recaudo = ?";

        $this->update($sql,[
            $data["fecha"],
            $arrFecha[0],
            $data["concepto"],
            $data["tercero"],
            $data["total"],
            $data["medio_pago"],
            $data["consecutivo"]
        ]);

        $this->insertLiquidacionDet(
            $data["consecutivo"],
            $data["detalle"],
            $data["causacion"],
            $data["tercero"],
        );
    }

    public function selectDatos($data){
        $intPaginaActual = $data['pagina'];
        $intPaginas = $data['paginas'];
        $limit ="";
        $intInicio = ($intPaginaActual-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
        $this->strFechaBusqueda = "AND tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
        if($data['buscar'] != ''){
            $strBuscar = $data['buscar'];
            $this->strFechaBusqueda = '';
        }

        if($data['codigo'] != ''){
            $strCodigo = "AND tr.id_recaudo = $data[codigo]";
            $this->strFechaBusqueda = '';
        }
        
        if($data['liquidacion'] != ''){
            $strLiquidacion = "AND tr.idcomp = $data[liquidacion]";
            $this->strFechaBusqueda = '';
        }
        if($data['documento'] != ''){
            $strDocumento = "AND tr.tercero = $data[documento]";
            $this->strFechaBusqueda = '';
        }
        
        $sql = "SELECT tr.id_recaudo,
        tr.id_comp,
        DATE_FORMAT(tr.fecha,'%d/%m/%Y') as fecha,
        tr.concepto,
        tr.valortotal,
        tr.tercero,
        tr.estado,
        tr.medio_pago
        FROM tesosinrecaudos tr
        WHERE (tr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        $this->strFechaBusqueda $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC $limit";

        $request = $this->select_all($sql);

        $sqlTotal = "SELECT count(*) as total
        FROM tesosinrecaudos tr
        WHERE (tr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        $this->strFechaBusqueda $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC";

        $totalRecords = $this->select($sqlTotal)['total'];

        if(!empty($request)){
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $idComp = $request[$i]['id_recaudo'];
                $request[$i]['medio_pago'] = $request[$i]['medio_pago'] == 1 ? "CSF" : "SSF";
                $request[$i]['nombre'] = $request[$i]['tercero'] !="" ? getNombreTercero($request[$i]['tercero']) : "";
                $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                $request[$i]['recaudo_transferencia'] = $this->selectRecaudo($idComp);
            }
        }

        $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));

        if ($startPage + CANT_BTNS - 1 > $totalPages ) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }

        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);

        $arrResponse = array(
            "data"=>$request,
            "start_page"=>$startPage,
            "limit_page"=>$limitPages,
            "total_pages"=>$totalPages,
        );

        return $arrResponse;
    }

    private function selectRecaudo($id){
        $sql = "SELECT id_recibos FROM tesosinreciboscaja WHERE estado = 'S' AND id_recaudo = ?";
        $recaudo = $this->select($sql,[$id]);
        return !empty($recaudo) ? $recaudo['id_recibos'] : 0;
    }

    public function selectDato(int $id){
        $sql = "SELECT * FROM tesosinrecaudos WHERE id_recaudo = ?";
        $request = $this->select($sql,[$id]);

        $sqlDet = "SELECT
        det.ingreso as codigo_ingreso,
        det.valor,
        det.estado,
        det.seccion as codigo_seccion,
        COALESCE(seccion.nombre,'') as nombre_seccion,
        det.fuente as codigo_fuente,
        det.cuentapres,
        det.cuenta_clasificadora,
        COALESCE(f.nombre,'') as nombre_fuente,
        COALESCE(i.nombre,'') as nombre_ingreso
        FROM tesosinrecaudos_det det
        LEFT JOIN pptoseccion_presupuestal seccion ON det.seccion = seccion.id_seccion_presupuestal
        LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
        INNER JOIN tesoingresos i ON det.ingreso = i.codigo
        WHERE id_recaudo = ?";

        $sql = "SELECT id_recaudo FROM tesosinreciboscaja WHERE estado = 'S' AND idcomp = ?";
        $request['recaudo_transferencia'] = $this->selectRecaudo($request['id_recaudo']);
        $detalle = $this->select_all($sqlDet,[$id]);

        foreach($detalle as &$det){
            $ingreso = HelperTesoreria::getParametroIngreso($det["codigo_ingreso"]);
            $fuentes = $ingreso["fuentes"];
            $fuente = array_values(array_filter($fuentes,function($e) use($det){
                return $e["codigo"] == $det["codigo_fuente"] && 
                $e["cuenta_clasificadora"] == $det["cuenta_clasificadora"] &&
                $e["cuentapres"] == $det["cuentapres"];
            }))[0];
            $det["fuente"] = $fuente;
        }

        $request['det'] = $detalle;
        $request['nombre_tercero'] = getNombreTercero($request['tercero']);
        return $request;
    }

    public function deleteDatos(int $id){

        $sql = "UPDATE tesosinrecaudos SET estado = ? WHERE id_recaudo = ?";
        $this->update($sql,["N",$id]);

        $sql = "UPDATE comprobante_cab SET estado = ? WHERE numerotipo = ? AND tipo_comp =?";
        $this->update($sql,[0,$id,$this->intComp]);
    }

    public function selectIngresoRecaudo(int $intRecaudo,string $strEstado, string $strMov,$intConsecutivo = ""){
        $condicion = "";
        $this->intConsecutivo = $intRecaudo;
        if($this->intConsecutivo !=""){
            $condicion =" AND idcomp = $this->intConsecutivo";
        }
        $sql = "SELECT * FROM tesorecaudotransferencia
        WHERE tipo_mov = '$strMov' AND estado = '$strEstado' $condicion";
        $request = $this->select($sql);
        return $request;
    }
}