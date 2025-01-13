<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    require_once '../../../funciones.inc';
    session_start();
    
    class cdpModel extends Mysql {
        private $cedula;
        private $vigencia;
        private $versionGastos;
        private $versionFuentes;

        function __construct(){
            parent::__construct();
            $this->cedula = $_SESSION["cedulausu"];
            $this->vigencia = getVigenciaUsuario($this->cedula);
            $this->versionGastos = getVersionGastosCcpet();
            $this->versionFuentes = getVersionFuentesCcpet();
        }

        /* Read data */
        public function get_plan_compras() {
            $sql = "SELECT p.id, p.codplan AS codigo, p.descripcion, m.nombre AS nombre_modalidad FROM contraplancompras AS p INNER JOIN plan_modalidad_seleccion AS m ON p.modalidad = m.codigo WHERE p.estado = 'S' AND p.vigencia = '$this->vigencia' ORDER BY p.id";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_areas() {
            $sql = "SELECT codarea AS codigo, nombrearea AS nombre FROM planacareas WHERE estado = 'S' ORDER BY codarea";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_tipos_gastos() {
            $sql = "SELECT codigo, nombre FROM cuentasccpet WHERE codigo LIKE '2.1%' AND nivel = 3 AND version = $this->versionGastos ORDER BY codigo";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_sectores() {
            $sql = "SELECT codigo, nombre FROM ccpetsectores ORDER BY codigo";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_secciones_ppto() {
            $sql = "SELECT id_seccion_presupuestal AS codigo, nombre FROM pptoseccion_presupuestal WHERE estado = 'S' ORDER BY id_seccion_presupuestal";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_vigencias_gasto() {
            $sql = "SELECT codigo, nombre FROM ccpet_vigenciadelgasto ORDER BY id";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_cuentas_ccpet_funcionamiento($tipoGasto) {
            $filtro = "codigo LIKE '2.1%' ";
            if ($tipoGasto != 0) {
                $filtro = "codigo LIKE '$tipoGasto%' ";
            }
            $sql = "SELECT codigo, nombre FROM cuentasccpet WHERE tipo = 'C' AND $filtro AND version = $this->versionGastos ORDER BY codigo";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_cuentas_ccpet_inversion() {
            $sql = "SELECT codigo, nombre FROM cuentasccpet WHERE codigo LIKE '2.3%' AND tipo = 'C' AND version = $this->versionGastos ORDER BY codigo";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_fuentes_ccpet() {
            $sql = "SELECT codigo_fuente AS codigo, nombre FROM ccpet_fuentes_cuipo ORDER BY codigo_fuente";
            $data = $this->select_all($sql);
            return $data;
        }

        private function search_clasificador($cuenta) {
            $sql = "SELECT clasificadores AS clasificador FROM ccpetprogramarclasificadoresgastos WHERE cuenta = '$cuenta'";
            $data = $this->select($sql);
            $clasificador = $data["clasificador"] == "" ? 0 : $data["clasificador"];
            return $clasificador;
        }

        public function get_cpc($cuenta) {
            $clasificador = $this->search_clasificador($cuenta);

            if ($clasificador == 2) {
                $sql = "SELECT grupo AS codigo, titulo AS nombre FROM ccpetbienestransportables WHERE LENGTH(grupo) = 7 ORDER BY grupo";
            } else if ($clasificador == 3) {
                $sql = "SELECT grupo AS codigo, titulo AS nombre FROM ccpetservicios WHERE LENGTH(grupo) = 5 ORDER BY grupo";
            }

            if ($clasificador == 0) {
                $data = [];
            } else {
                $data = $this->select_all($sql);
            }
            
            return $data;
        }

        public function get_programas(string $sector) {
            $sql = "SELECT codigo, nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo LIKE '$sector%'";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_productos(string $programa) {
            $sql = "SELECT DISTINCT cod_producto AS codigo, producto AS nombre FROM ccpetproductos WHERE cod_producto LIKE '$programa%'";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_indicadores(string $producto) {
            $sql = "SELECT codigo_indicador AS codigo, 
            indicador_producto AS nombre
            FROM ccpetproductos
            WHERE codigo_indicador LIKE '$producto%'
            ORDER BY codigo_indicador";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_bpin($indicador, $seccion) {
            $sql = "SELECT pc.codigo, pc.nombre FROM ccpproyectospresupuesto AS pc INNER JOIN ccpproyectospresupuesto_productos AS pd ON pc.id = pd.codproyecto WHERE pc.idunidadej = '$seccion' AND pc.vigencia = '$this->vigencia' AND pd.indicador = '$indicador'";
            $data = $this->select_all($sql);
            return $data;
        }

        public function search_saldo($data) {
            $parametros = [
                'rubro' => $data['rubro'], /* -> cuenta */
                'fuente' => $data['fuente'],
                'vigencia' => $this->vigencia,
                'tipo_gasto' => $data['tipo_gasto'], /* -> tipo presupuesto 1 o 3 */
                'seccion_presupuestal' => $data['seccion_presupuestal'],
                'medio_pago' => $data['medio_pago'],
                'vigencia_gasto' => $data['vigencia_gasto'],
                'codProyecto' => $data['codProyecto'],
                'programatico' => $data['programatico'], /* indicador */
            ];
        }
        /* Create data */
      
        /* Update data */
       
        /* Delate data */
       
    }
?>