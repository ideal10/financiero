<?php
    require_once '../../../Librerias/vendor/autoload.php';
    require '../../../vendor/autoload.php';

    use Laravel\Route;
    use Laravel\DB;

    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    session_start();
    //dep($_POST);exit;
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="search"){
            $obj->search($_POST['search']);
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function search(string $search){
            if(!empty($_SESSION)){
                $request = $this->selectData($search);
                if(!empty($request)){
                    $detalle = $this->selectDetalle($request['codigo_catastro']);
                    $propietarios = $this->selectPropietarios($request['id'],$request['vigencia']);
                    $arrResponse = array("status"=>true,"data"=>$request,"detalle"=>$detalle,"propietarios"=>$propietarios);
                }else{
                    $arrResponse = array("status"=>false);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectData($search) {
            $search = "%$search%";
            $tenant_db = DB::connectWithDomain(Route::currentDomain());
        
            // Main query
            $sql = "SELECT
                    p.id, p.codigo_catastro,
                    p.main_propietario as ord, p.total as tot,
                    pp.documento,
                    pp.nombre_propietario as nombrepropietario,
                    pa.valor_avaluo as avaluo, pa.tasa_por_mil as tasa,
                    pa.vigencia
                    FROM predios p
                    LEFT JOIN predio_propietarios pp ON p.id = pp.predio_id AND p.main_propietario = pp.orden
                    LEFT JOIN (
                        SELECT * FROM predio_avaluos
                        WHERE (vigencia) IN (
                            SELECT MAX(vigencia) FROM predio_avaluos
                        )
                    ) pa ON p.id = pa.predio_id
                    WHERE (p.codigo_catastro LIKE ? OR pp.documento LIKE ?
                    OR pp.nombre_propietario LIKE ?) 
                    GROUP BY p.id";
        
            $stmt = $tenant_db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Database error: " . $tenant_db->error);
            }
            
            $stmt->bind_param('sss', $search, $search, $search); 
            if (!$stmt->execute()) {
                throw new Exception("Execution failed: " . $stmt->error);
            }
            
            $result = $stmt->get_result();
            $properties = [];
            
            while ($row = $result->fetch_assoc()) {
                // Additional info query for each property
                $sql_info = "SELECT
                        tp.direccion, tp.hectareas as ha,
                        tp.metros_cuadrados as met2,
                        tp.area_construida as areacon,
                        tp.created_at,
                        CONCAT(de.nombre,' ( Código: ',cd.codigo,')') as destino,
                        CONCAT(pt.nombre,' (Código: ',pt.codigo,')') as tipopredio
                        FROM predio_informacions tp
                        LEFT JOIN predio_tipos pt ON tp.predio_tipo_id = pt.id
                        LEFT JOIN codigo_destino_economicos cd ON cd.id = tp.codigo_destino_economico_id
                        LEFT JOIN destino_economicos de ON de.id = cd.destino_economico_id
                        WHERE tp.predio_id = ? AND tp.created_at = (
                            SELECT MAX(created_at) FROM predio_informacions WHERE predio_id = ?
                        )
                        GROUP BY tp.predio_id";
        
                $stmt_info = $tenant_db->prepare($sql_info);
                if (!$stmt_info) {
                    throw new Exception("Database error: " . $tenant_db->error);
                }
                
                $stmt_info->bind_param('ii', $row['id'], $row['id']);
                if (!$stmt_info->execute()) {
                    throw new Exception("Execution failed: " . $stmt_info->error);
                }
                
                $result_info = $stmt_info->get_result();
                $info = $result_info->fetch_assoc();
                
                // Merge the data
                $properties[] = array_merge($row, $info ?: [
                    'direccion' => null,
                    'ha' => null,
                    'met2' => null,
                    'areacon' => null,
                    'created_at' => null,
                    'destino' => null,
                    'tipopredio' => null
                ]);
                
                $stmt_info->close();
            }
            
            $stmt->close();
            
            // Return all properties or just the first one if that's what you need
            return $properties[0] ?? null;
        }
        public function selectPropietarios($id, $year) {
            $tenant_db = DB::connectWithDomain(Route::currentDomain());
            
            // Remove quotes around the parameter placeholder
            $sql = "SELECT nombre_propietario as nombre, documento, orden
                    FROM predio_propietarios 
                    WHERE predio_id = ? AND YEAR(created_at) = ? 
                    ORDER BY orden ASC";
            
            $stmt = $tenant_db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Database preparation failed: " . $tenant_db->error);
            }
            
            // Bind parameters - note the date parameter doesn't need quotes
            $stmt->bind_param('is', $id, $year);
            
            if (!$stmt->execute()) {
                throw new Exception("Query execution failed: " . $stmt->error);
            }
            
            $result = $stmt->get_result();
            $propietarios = [];
            
            // Fetch all rows instead of just one
            while ($row = $result->fetch_assoc()) {
                $propietarios[] = $row;
            }
            
            $stmt->close();
            
            return $propietarios;
        }
        public function selectDetalle($cedula){
            $sql = "SELECT
            t.idpredial,
            t.estado,
            td.vigliquidada,
            DATE_FORMAT(t.fecha,'%d/%m/%Y') as fechali,
            td.avaluo,
            td.tasav,
            td.predial,
            td.intpredial,
            td.bomberil,
            td.intbomb,
            td.medioambiente,
            td.intmedioambiente,
            td.descuentos,
            td.totaliquidavig
            FROM tesoliquidapredial t
            INNER JOIN tesoliquidapredial_det td
            ON t.idpredial = td.idpredial
            WHERE t.codigocatastral = '$cedula'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $estado = $request[$i]['estado'];
                    $request[$i]['recibo'] ="";
                    if($estado == "P"){
                        $idPredial = $request[$i]['idpredial'];
                        $request_recibo = mysqli_query(
                            $this->linkbd,
                            "SELECT r.id_recibos, DATE_FORMAT(r.fecha,'%d/%m/%Y') as fecha,
                            b.ncuentaban as cuenta
                            FROM tesoreciboscaja r
                            INNER JOIN tesobancosctas b
                            ON b.cuenta = r.cuentabanco
                            WHERE r.id_recaudo = $idPredial"
                        )->fetch_assoc();
                        $request[$i]['recibo'] = $request_recibo;
                    }
                }
            }
            return $request;
        }
    }
?>
