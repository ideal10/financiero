<?php

require '../../../vendor/autoload.php';

use AMS\PropertyTax;

    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class PredialAutorizadoModel extends Mysql{
        private $intIdUser;
        private $intId;
        function __construct(){
            parent::__construct();
        }

        public function selectEstado(int $intId) {
            $this->intId = $intId;

            try {
                return (new PropertyTax())->getAccountStatement($intId);
            } catch (\AMS\ApiException $e) {
                if ($e->statusCode === 404) {
                    return [];
                }

                throw $e;
            }
        }

        /**
         * Crea un AuthorizedInvoice en AMS a partir de las vigencias seleccionadas
         * de un estado de cuenta ya cargado por el llamador (selectEstado()).
         *
         * @param array $arrEstado Estado de cuenta ya cargado (selectEstado())
         * @param array $data Datos de la liquidación, incluyendo las vigencias seleccionadas
         * @return int Consecutivo de la factura autorizada creada en AMS. financiero usa este
         *             mismo número como su propio `idpredial` (tesoliquidapredial), no el ULID.
         * @throws \Exception Si el estado de cuenta no tiene consecutivo válido o no hay vigencias seleccionadas
         */
        public function insertFacturaPredial(array $arrEstado, array $data): int
        {
            if (empty($arrEstado['consecutive'])) {
                throw new \Exception("El estado de cuenta no tiene un consecutivo válido.");
            }

            $selectedYears = array_map(fn($v) => (int) $v['vigencia'], $data['liquidacion']['vigencias'] ?? []);

            $assessmentIds = array_values(array_map(
                fn($a) => $a['id'],
                array_filter($arrEstado['assessments'] ?? [], fn($a) => in_array((int) $a['fiscal_year'], $selectedYears)),
            ));

            if (empty($assessmentIds)) {
                throw new \Exception("No se encontraron vigencias para facturar.");
            }

            $authorizedInvoice = (new PropertyTax())->createAuthorizedInvoice($arrEstado['consecutive'], $assessmentIds);

            return $authorizedInvoice['consecutive'];
        }

        public function insertLiquidaPredial(array $data,int $idLiquidacion){
            $arrInfoAvaluo = $this->selectInfoPredio($data['codigo_catastro'],$data['documento']);

            if ($arrInfoAvaluo === null) {
                throw new \Exception("No se encontró información del predio.");
            }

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

        public function selectInfoPredio($codcatastral, $tercero) {
            $property = (new PropertyTax())->lookupProperty($codcatastral, $tercero);

            if (!$property) {
                return null;
            }

            return [
                'id' => $property['id'],
                'codigo_catastro' => $property['cadastral_code'],
                'documento' => $property['identification_number'] ?? null,
                'nombrepropietario' => $property['owner_name'] ?? null,
                'tasa' => $property['rate_per_mille'] ?? null,
                'vigencia' => $property['fiscal_year'] ?? null,
                'destino' => $property['economic_destination'] ?? null,
                'tipopredio' => $property['property_type'] ?? null,
            ];
        }
    }
?>
