<?php
    class InicioModel extends Mysql{
        private $vigencia;
        private $intId;

        public function __construct(){
            parent::__construct();
            $this->vigencia = date("Y");
        }
        /** RETIRED: the home page reads its tasks from App\Home\HomeFeedRepository::pendingTasks(). */
        public function selectTareas(){
            $sql="SELECT DATE_FORMAT(tb1.fechasig,'%d/%m/%Y') as fecha,tb2.descripcionr as tarea,
            tb1.codigo,tb1.codradicacion,tb1.proceso,tb1.tipot,tb1.estado
            FROM planacresponsables tb1
            INNER JOIN planacradicacion tb2 ON tb2.numeror = tb1.codradicacion
            WHERE tb1.estado='AN' AND tb1.usuariocon = '$_SESSION[cedulausu]' AND YEAR(tb1.fechasig) = '$this->vigencia'
            AND tb2.usuarior = '$_SESSION[cedulausu]'
            ORDER BY tb1.codigo ASC;";
            $request = $this->select_all($sql);
            return $request;
        }

        /** RETIRED: the legacy publications (infor_interes) are no longer shown; see App\Home\Publications. */
        public function selectPublicaciones(){
            $sql = "SELECT *,DATE_FORMAT(fecha_inicio,'%d/%m/%Y') as fecha FROM infor_interes ORDER BY DATE(fecha_inicio) DESC";
            $request = $this->select_all($sql);
            return $request;
        }

        /** RETIRED: the legacy publications (infor_interes) are no longer shown; see App\Home\Publications. */
        public function selectPublicacion($id){
            $this->intId = $id;
            $sql = "SELECT * FROM infor_interes WHERE indices = {$this->intId}";
            $request = $this->select($sql);
            $request['contenido'] ="";
            $request['titulos'] = strtoupper($request['titulos']);
            $request['imgnombre'] = $request['imgnombre'] ? App\Storage::uploads()->url("informacion/imagenes/".basename((string) $request['imgnombre'])) : "";
            try {
                $texto = App\Storage::uploads()->get("informacion/archivos/".basename((string) $request['texnombre']));
                $request['contenido'] = str_replace('<br />', '', nl2br($texto));
            } catch (App\Storage\StorageException) {
                $request['contenido'] = "No se pudo abrir el archivo";
            }
            return $request;
        }

        /** RETIRED: Inicio::modulo() finds the module in the session navigation with App\Home\HomeModules::find(). */
        public function selectModulo($params){
            $sql = "SELECT id_modulo,nombre FROM modulos WHERE estado = 1";
            $request = $this->select_all($sql);
            $arrModulo = [];
            foreach ($request as $modulo) {
                if(str_replace(" ","-",strtolower(replaceChar($modulo['nombre']))) == $params){
                    $arrModulo = $modulo; 
                    break;
                }
            }
            return $arrModulo;
        }

    }
?>
