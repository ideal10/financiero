<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class PredialAutorizadoModel extends Mysql{
        private $intIdUser;
        private $intId;
        function __construct(){
            parent::__construct();
        }
        public function selectEstado(int $intId){
            $this->intId = $intId;
            $sql = "SELECT * FROM estado_cuentas WHERE id = $this->intId";
            $request = $this->select($sql);
            return $request;
        }
        public function insertFacturaPredial(int $intId,array $data){
            $this->intId = $intId;
            $this->intIdUser = $_SESSION['idusuario'];
            $sql = "SELECT * FROM factura_predials WHERE id = $this->intId";
            $request = $this->select($sql);
            $return ="";
            if(empty($request)){
                $sql = "INSERT INTO factura_predials(ip,data,user_id,created_at,updated_at) VALUES(?,?,?,?,?)";
                $return = $this->insert($sql,[
                    getRealIP(),
                    json_encode($data,JSON_UNESCAPED_UNICODE),
                    $this->intIdUser,
                    date("Y-m-d H:i:s"),
                    date("Y-m-d H:i:s"),
                ]);
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function insertLiquidaPredial(array $data,int $idLiquidacion){
            $arrInfoAvaluo = $this->selectInfoPredio($data['codigo_catastro'],$data['documento']);
            $this->intId = $idLiquidacion;
            $arrLiquidacion = $data['liquidacion'];
            $arrVigencias = $arrLiquidacion['vigencias'];
            usort($arrVigencias,function($a,$b){return $a['vigencia'] > $b['vigencia']; });
            $strPeriodos = "";
            foreach ($arrVigencias as $e) {
                $strPeriodos.=" ".$e['vigencia'];
            }
            //Cabecera
            $strConcepto = "Años liquidados: ".$strPeriodos;
            $sql = "INSERT INTO tesoliquidapredial(idpredial,codigocatastral,fecha,vigencia,tercero,tasamora,descuento,tasapredial,totaliquida,totalpredial,totalbomb,
            totalmedio,totalinteres,intpredial,intbomb,intmedio,totaldescuentos,concepto,estado,ord,tot)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $request = $this->insert($sql,[
                $this->intId,
                $data['codigo_catastro'],
                date("Y-m-d H:i:s"),
                $arrInfoAvaluo['vigencia'],
                $data['documento'],
                $data['interes_vigente'],
                $data['descuento_vigente'],
                $arrInfoAvaluo['tasa'],
                $arrLiquidacion['total_liquidacion'],
                $arrLiquidacion['total_predial'],
                $arrLiquidacion['total_bomberil'],
                $arrLiquidacion['total_ambiental'],
                $arrLiquidacion['total_intereses'],
                $arrLiquidacion['total_predial_intereses'],
                $arrLiquidacion['total_bomberil_intereses'],
                $arrLiquidacion['total_ambiental_intereses'],
                $arrLiquidacion['total_predial_descuento'],
                $strConcepto,
                'S',
                $data['orden'],
                $data['total']
            ]);
            return $request;
        }
        public function insertLiquidaPredialDet($intId,$arrVigencias,$codcatastral){
            $this->intId = $intId;
            foreach ($arrVigencias as $e) {
                $sql_det = "INSERT INTO tesoliquidapredial_det(idpredial,vigliquidada,avaluo,tasav,predial,intpredial,bomberil,
                intbomb,medioambiente,intmedioambiente,descuentos,totaliquidavig,estado)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $this->insert($sql_det,[
                    $this->intId,
                    $e['vigencia'],
                    $e['valor_avaluo'],
                    $e['tasa_por_mil'],
                    $e['predial'],
                    $e['predial_intereses'],
                    $e['bomberil'],
                    $e['bomberil_intereses'],
                    $e['ambiental'],
                    $e['ambiental_intereses'],
                    $e['predial_descuento'],
                    $e['total_liquidacion'],
                    'S'
                ]);

                $sql_det = "INSERT INTO tesoliquidapredial_desc(id_predial,cod_catastral,vigencia,descuentointpredial,descuentointbomberil,
                descuentointambiental,val_alumbrado,estado,user)
                VALUES(?,?,?,?,?,?,?,?,?)";
                $this->insert($sql_det,[
                    $this->intId,
                    $codcatastral,
                    $e['vigencia'],
                    $e['predial_descuento_intereses'],
                    $e['bomberil_descuento_intereses'],
                    $e['ambiental_descuento_intereses'],
                    $e['alumbrado'],
                    "S",
                    $_SESSION['cedulausu'],
                ]);
            }
        }
        public function selectInfoPredio($codcatastral,$tercero){
            $sql="SELECT
            p.id,
            p.codigo_catastro,
            p.total,
            pp.documento,
            pp.nombre_propietario as nombre_propietario,
            pp.orden,
            pa.valor_avaluo as avaluo,pa.tasa_por_mil as tasa,
            pa.vigencia,
            tp.direccion,tp.hectareas,
            tp.metros_cuadrados,
            tp.area_construida,
            tp.created_at,
            de.nombre as destino_economico,
            cd.codigo as codigo_destino_economico,
            pt.nombre as predio_tipo,
            pt.codigo as predio_tipo_codigo
            FROM predios p
            LEFT JOIN predio_propietarios pp ON p.id = pp.predio_id AND (pp.documento = '$tercero' OR pp.predio_id = p.id)
            INNER JOIN predio_avaluos pa ON p.id = pa.predio_id
            INNER JOIN predio_informacions tp ON p.id = tp.predio_id
            INNER JOIN predio_tipos pt ON tp.predio_tipo_id = pt.id
            INNER JOIN codigo_destino_economicos cd ON cd.id = tp.codigo_destino_economico_id
            INNER JOIN destino_economicos de ON de.id = cd.destino_economico_id
            WHERE p.codigo_catastro = '$codcatastral'
            AND tp.created_at = (SELECT MAX(created_at) FROM predio_informacions WHERE predio_id = p.id)
            AND pa.vigencia = (SELECT MAX(vigencia) FROM predio_avaluos WHERE predio_id = p.id)
            GROUP BY p.id";
            $request = $this->select($sql);
            return $request;
        }
    }
?>
