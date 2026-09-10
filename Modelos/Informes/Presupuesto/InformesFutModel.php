<?php
    class InformesFutModel extends Mysql{
        private $fechaInicial;
        private $fechaFinal;
        private $formato;
        private $fuentes;

        function __construct(){
            $this->formato = 1;
            parent::__construct();
        }

        public function selectRegistroPresupuestal($vigencia,$periodo){
            $fuentes = $this->selectFuentesFut();
            $periodos =[
                1=>[
                    "fecha_inicial"=>HelperVarios::setFecha(["formato"=>"Y-m-d","fecha"=>"$vigencia-01-01"]),
                    "fecha_final"=>HelperVarios::setFecha(["formato"=>"Y-m-d","fecha"=>"$vigencia-03-31"]),
                ],
                2=>[
                    "fecha_inicial"=>HelperVarios::setFecha(["formato"=>"Y-m-d","fecha"=>"$vigencia-04-01"]),
                    "fecha_final"=>HelperVarios::setFecha(["formato"=>"Y-m-d","fecha"=>"$vigencia-06-30"]),
                ],
                3=>[
                    "fecha_inicial"=>HelperVarios::setFecha(["formato"=>"Y-m-d","fecha"=>"$vigencia-07-01"]),
                    "fecha_final"=>HelperVarios::setFecha(["formato"=>"Y-m-d","fecha"=>"$vigencia-09-30"]),
                ],
                4=>[
                    "fecha_inicial"=>HelperVarios::setFecha(["formato"=>"Y-m-d","fecha"=>"$vigencia-10-01"]),
                    "fecha_final"=>HelperVarios::setFecha(["formato"=>"Y-m-d","fecha"=>"$vigencia-12-31"]),
                ],
            ]; 

            $periodo = $periodos[$periodo];

            $this->fechaInicial = $periodo['fecha_inicial'];
            $this->fechaFinal = $periodo['fecha_final'];

            $sql = "SELECT DISTINCT cab.consvigencia as rp,
            cab.idcdp as cdp,
            cab.detalle as objeto,
            det.cuenta,
            det.fuente,
            coalesce(sum(det.valor),0) as valor_rp,
            det.indicador_producto as indicador,
            det.bpim as bpin,
            det.meta,
            co.contrato,
            DATE_FORMAT(cab.fecha,'%d-%m-%Y') as fecha,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre_tercero,
            cab.tercero as documento
            FROM ccpetrp cab
            INNER JOIN ccp_registro_contrato co ON cab.consvigencia = co.codigo AND cab.vigencia = co.vigencia
            INNER JOIN ccpetrp_detalle det ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            WHERE cab.fecha BETWEEN '$this->fechaInicial' AND '$this->fechaFinal'
            AND det.tipo_mov = '201' AND cab.tipo_mov = '201'
            GROUP BY det.cuenta,det.fuente,det.indicador_producto,det.bpim,cab.consvigencia
            ORDER BY cab.consvigencia DESC";
            $request = $this->select_all($sql);

            foreach ($request as &$req) {
                $contrato = $this->selectSolicitud($req['cdp']);
                $codigoFut = $this->selectCodigoFut(
                    [
                        "cuenta"=>$req['cuenta'],
                        "bpin"=>$req['bpin'],
                        "indicador"=>$req['indicador'],
                        "meta"=>$req['meta'],
                    ]
                );

                $fuente = $fuentes[$req['fuente']];

                $req['fut_codigo'] = $codigoFut['codigo'];
                $req['fut_nombre'] = $codigoFut['nombre'];
                $req['fut_codigo_fuente'] = isset($fuente['codigo']) ? $fuente['codigo'] : "0";
                $req['fut_nombre_fuente'] = isset($fuente['nombre']) ? $fuente['nombre'] : "NO APLICA";
                /* $req['contrato_modalidad'] = $contrato[''] */
            }

            dep($request);exit;
            return $request;
        }

        private function selectCodigoFut($data){
            $bpin = $data['bpin'];
            $cuenta = $bpin != "" ? "" : $data['cuenta'];
            $indicador = $data['indicador'];
            $meta = $data['meta'];

            $sql = "SELECT cod.codigo,cod.nombre
            FROM ptto_formatos_fut_det det
            INNER JOIN ptto_codigos_fut cod ON cod.id = det.codigo_fut
            WHERE det.bpin = '$bpin' AND det.indicador = '$indicador' 
            AND det.meta = '$meta' AND det.cuenta = '$cuenta' 
            AND det.formato_id = $this->formato";

            $request = $this->select($sql);
            return $request;
        }

        private function selectFuentesFut(){
            $sql = "SELECT fuentes FROM ptto_formatos_fut WHERE id = $this->formato";
            $fuentes = json_decode($this->select($sql)['fuentes'],true);
            $fuentes = implode(",",$fuentes);

            $sql = "SELECT 
            cuipo.codigo_fuente as fuente,
            cab.codigo,
            cab.nombre
            FROM ptto_fuentes_fut_det det
            INNER JOIN ptto_fuentes_fut cab ON cab.id = det.fuente_id
            INNER JOIN ccpet_fuentes_cuipo cuipo ON det.cuipo = cuipo.id
            WHERE det.fuente_id IN ($fuentes)";
            dep($sql);exit;
            $request = $this->select_all($sql);

            $datos = [];
            foreach ($request as $req) {
                $datos[$req['fuente']] = ["codigo"=>$req['codigo'],"nombre"=>$req['nombre']];
            }

            return $datos;
        }

        private function selectSolicitud($codCdp) {
            $idSolicitud = $this->selectSolicitudId($codCdp);
            $sql = "SELECT id,id_paa, tipo_contrato_o_acto AS tipo_documento, tipo_contrato, numero_acto, fecha_acto 
            FROM plan_solicitud_cdp 
            WHERE id = '$idSolicitud'";
            $data = $this->select($sql);
            if ($data["id_paa"] != 0) {
                $paa = $this->selectPaa($data["id_paa"]);
                $data["codigo_paa"] = $paa["codigo"];
                $data["nombre_modalidad"] = $paa["nombre_modalidad"];
                $data["duracion"] = $paa["duracionest"];
            } else {
                $data["codigo_paa"] = "0";
                $data["nombre_modalidad"] = "NO APLICA";
                $data["duracion"] = 0;
            }
            return $data;
        }

        private function selectSolicitudId($codCdp) {
            $sql = "SELECT id_solicitud_cdp 
            FROM ccpet_solicitud_cdp
            WHERE consecutivo = '$codCdp' AND vigencia = '$this->vigencia'";
            $data = $this->select($sql);
            return $data["id_solicitud_cdp"];
        }

        private function selectPaa($idPaa) {
            $sql = "SELECT paa.codplan AS codigo, modalidad.nombre AS nombre_modalidad, paa.duracionest 
            FROM contraplancompras AS paa 
            INNER JOIN plan_modalidad_seleccion AS modalidad ON paa.modalidad = modalidad.codigo 
            WHERE paa.id = '".$idPaa."'";
            $data = $this->select($sql);
            return $data;
        }
    }
?>
