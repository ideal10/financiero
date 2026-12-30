<?php
    /**
     * Lee las retenciones en la fuente de nómina. Las calcula y las guarda
     * Modules\GestionHumana\Retencion.
     */
    class RetencionesModel extends Mysql{
        public function __construct(){
            parent::__construct();
        }

        /** La retención con sus empleados, como los lee retencion.js. */
        public function selectRetencionEdit(int $intConsecutivo){
            $sql = "SELECT cab.id,cab.novedad_id,date_format(cab.fecha,'%Y-%m-%d') as fecha,cab.estado,cab.id_nom,nov.descripcion,nov.mes,nov.vigencia
            FROM hum_retencionesfun_cab cab
            LEFT JOIN hum_novedadespagos_cab nov ON nov.id = cab.novedad_id
            WHERE cab.id=$intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "SELECT det.cod_funcionario as id,
                det.docfuncionario as documento,
                det.nomfuncionario as nombre,
                det.valorretencion as retencion,
                det.tipopago as tipo_pago,
                var.nombre as nombre_pago,
                det.dependiente,
                COALESCE(det.procedimiento,1) as procedimiento,
                det.vivienda,
                det.medicina,
                det.valor_calculado as calculada,
                det.base,
                det.pasos
                FROM hum_retencionesfun det
                LEFT JOIN ccpethumvariables var ON var.codigo = det.tipopago
                WHERE det.cc = '$intConsecutivo' ORDER BY det.id";
                $request['detalle'] = array_map(function($e){
                    $e['pasos'] = json_decode((string) $e['pasos'],true) ?: [];
                    return $e;
                },$this->select_all($sql));
            }
            return $request;
        }

        public function selectRetencionesSearch(string $strFechaInicial,string $strFechaFinal,string $strCodigo){
            $sql = "SELECT id,
            novedad_id,
            estado,
            total,
            id_nom,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha
            FROM hum_retencionesfun_cab
            WHERE fecha BETWEEN ? AND ? AND id LIKE ?
            ORDER BY id DESC";
            $request = $this->select_all($sql,[$strFechaInicial,$strFechaFinal,$strCodigo."%"]);
            foreach ($request as &$data) {
                $data['is_status'] = $data['estado'] == "S" ? 1 : 0;
            }
            return $request;
        }

        /** El código en tesoretenciones de la retención escogida en Parámetros de nómina; vacío si no hay. */
        public function selectCodigoRetencion(){
            $id = intval(HelperNomina::getParametrosNomina()['retencion'] ?? 0);
            return $this->select("SELECT codigo FROM tesoretenciones WHERE id = $id")['codigo'] ?? "";
        }
    }
?>
