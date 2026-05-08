<?php
    class ConsignacionesModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data){
            $vigencia = getVigenciaActual();
            $fecha = $data['fecha'];
            $concepto = $data['concepto'];
            $detalles = $data['detalles'];
            $total_debito = 0;
            $total_credito = 0;
            
            //consecutivo del comprobante com}ntable
            $sqlcon= "SELECT MAX(numerotipo) as consecutivo FROM 
            comprobante_cab ";
            $request = $this->select($sqlcon);

            $consecutivo=1;
            
            if(!empty($request)&& !empty($request['consecutivo'])){
                $consecutivo=$request['consecutivo'] +1;
            };

            foreach ($detalles as $item){
                $valor = $item['valor'];
                $total_debito = $valor;
                $total_credito = $valor;
            }
            
            $sqlcab =  "INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito, diferencia,estado) VALUES(?,?,?,?,?,?,?,?,?)";
            $id_comp= $this->insert($sqlcab,[$consecutivo, 8,$fecha,$concepto,0,$total_debito,$total_credito,0,1]);
        
            $sql = "INSERT INTO tesoconsignaciones_cab(id_comp, fecha,vigencia,estado,concepto) VALUES(?,?,?,?,?)";
            $idconsignacion = $this->insert($sql,[$id_comp,$fecha,$vigencia,"S",$concepto]);
            
            //agregar detalle en la tabla: tesoconsignaciones
            foreach ($detalles as $item){
                $cc = $item['cc'];
                $ntransaccion = $item['consignacion'];
                $ncuentaban = $item['cuentabancaria'];
                $tercero= $item['tercero'];
                $tpago=2;
                $cheque=3;
                $valor = $item['valor'];
                

                $sql = "INSERT INTO tesoconsignaciones(id_consignacioncab, fecha, ntransaccion, cc ,ncuentaban, tercero, tpago, cheque, valor, estado) VALUES (?,?,?,?,?,?,?,?,?,?)";
                $request = $this ->insert($sql,[$idconsignacion, $fecha, $ntransaccion, $cc, $ncuentaban, $tercero, $tpago, $cheque, $valor, "S"]); 
            }
            
            $sqltercero="SELECT nit FROM configbasica";
            $request=$this->select($sqltercero);
            $tercerocaja=$request['nit'];
    

            $sqlcuenta="SELECT cuentacaja FROM tesoparametros";
            $requestcaja=$this->select($sqlcuenta);
            $cuentacaja=$requestcaja['cuentacaja'];

            foreach ($detalles as $item){
                $cuentabanco = $item['cuentacontable'];
                $tercero= $item['tercero'];
                $cc = $item['cc'];
                $valor = $item['valor'];
                $detalle=$concepto;
                                
                
                $sqldet =  "INSERT INTO comprobante_det(id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,numacti,cantarticulo,bodega_ubicacion,cedula_catastral) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                //Cuenta banco(debito)
                $this->insert($sqldet,[$id_comp, $cuentabanco, $tercero, $cc,$detalle,'',$valor,0,1,$vigencia,8,$consecutivo,0,0,'','']); 
                //Cuenta caja(credito)
                $this->insert($sqldet,[$id_comp, $cuentacaja, $tercerocaja, $cc,$detalle,'',0,$valor,1,$vigencia,8,$consecutivo,0,0,'','']); 
            }
            return $idconsignacion;
            

        }

        public function deleteDatos($id){


            $sqlid_comp= "SELECT id_comp, id_consignacion
            FROM tesoconsignaciones_cab 
            WHERE id_consignacion = $id";
            $request = $this->select($sqlid_comp);
            $id_comp= $request['id_comp'];
            $id_consignacioncab= $request['id_consignacion'];

            $sql = "UPDATE tesoconsignaciones_cab
            SET estado = 'N'
            WHERE id_consignacion = $id";
            $this -> update($sql, []);

            $sqltesodet = "UPDATE tesoconsignaciones
            SET estado = 'N'
            WHERE id_consignacioncab = $id_consignacioncab";
            $this -> update($sqltesodet, []);

            $sqlcomp = "UPDATE comprobante_cab
            SET estado = '0'
            WHERE id_comp = $id_comp";
            $this->update($sqlcomp,[]);

            $sqldet = "UPDATE comprobante_det
            SET estado = '0'
            WHERE id_comp = $id_comp";
            $this->update($sqldet,[]);
            
            return true;
        }

        
        public function selectDatos($intPaginas,$intPaginaNow,$strBuscar, array $Filtros){
            $strFechaInicial = $Filtros['fechainicial'];
            $strFechaFinal = $Filtros['fechafinal'];
            $filtroConsignacion = $Filtros['No_consignacion'];
            $filtroConcepto = $Filtros['concepto_consignacion'];
            $strEstado =$Filtros['estado'];

            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
           

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }            

            $sql = "SELECT 
            id_comp,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,
            concepto,
            estado,
            id_consignacion 
            FROM tesoconsignaciones_cab
            WHERE id_consignacion LIKE '%$filtroConsignacion%'
            AND concepto LIKE '%$filtroConcepto%'
            AND estado LIKE '%$strEstado%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            ORDER BY id_consignacion DESC
            $limit";
            
            $sqlTotal = "SELECT  count(*) as total
            FROM tesoconsignaciones_cab
            WHERE id_consignacion LIKE '%$filtroConsignacion%'
            AND concepto LIKE '%$filtroConcepto%'
            AND estado LIKE '%$strEstado%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";

            $request = $this->select_all($sql);

            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);

            //calcular las paginas
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array(
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages
            );

            return $arrResponse;
            
        }

        public function selectDato(int $id){
            $sql = "SELECT * FROM tesoconsignaciones_cab
            WHERE id_consignacion = $id";
            $cabecera = $this -> select($sql);
            
            $sqlDetalle = "SELECT tesoconsignaciones.*, centrocosto.nombre, terceros.razonsocial
            FROM tesoconsignaciones
            INNER JOIN centrocosto
            ON tesoconsignaciones.cc=centrocosto.id_cc

            INNER JOIN tesobancosctas
            ON tesoconsignaciones.ncuentaban=tesobancosctas.ncuentaban

            INNER JOIN terceros
            ON tesobancosctas.tercero=terceros.cedulanit

            WHERE id_consignacioncab = $id";

            $cabecera['detalle'] = $this -> select_all($sqlDetalle);
            return $cabecera;
        }

        public function selectConsecutivos(){
            $sql = "SELECT id_consignacion as id FROM tesoconsignaciones_cab
            ORDER BY id_consignacion ASC";

            return $this->select_all($sql);
        }

        public function updateCabecera(array $arrData){
            $id=$arrData['id'];
            $fecha=$arrData['fecha'];
            $concepto=$arrData['concepto'];
            $id_comp=$arrData['id_comp'];
            $id_consignacioncab=$arrData['id_consignacioncab'];


            $sqlteso = "UPDATE tesoconsignaciones_cab
            SET fecha = ?, concepto = ?
            WHERE id_consignacion =?";
            $this->update($sqlteso,[$fecha,$concepto,$id]);

            $sqltesodet = "UPDATE tesoconsignaciones
            SET fecha = ?
            WHERE id_consignacioncab =?";
            $this->update($sqltesodet,[$fecha,$id_consignacioncab]);

            $sqlcab = "UPDATE comprobante_cab
            SET fecha = ?, concepto = ? 
            WHERE id_comp =?";
            $this->update($sqlcab,[$fecha, $concepto, $id_comp]);

            $sqldet = "UPDATE comprobante_det
            SET detalle = ?
            WHERE id_comp =?";
            return $this->update($sqldet,[$concepto,$id_comp]);


        }

        public function reporteauditoria(){
            $sql= " SELECT auditoria.id,
            modulos.nombre,
            opciones.nom_opcion,
            auditoria.accion,
            auditoria.nombre_funcion,
            usuarios.nom_usu,
            roles.nom_rol,
            auditoria.consecutivo,
            auditoria.fecha,
            auditoria.ip

            FROM auditoria

            INNER JOIN modulos
            ON auditoria.modulo_id = modulos.id_modulo

            INNER JOIN opciones
            ON auditoria.opcion_id = opciones.id_opcion

            INNER JOIN usuarios
            ON auditoria.usuario_id = usuarios.id_usu

            INNER JOIN roles
            ON usuarios.id_rol = roles.id_rol";

            return $this->select_all($sql);

        }

        

        
    }
?>