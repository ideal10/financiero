<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class ContratoNovedadModel extends Mysql{
        private $intConsecutivo;
        private $strMotivo;

        function __construct(){
            parent::__construct();
        }

        public function selectMotivos(){
            $sql = "SELECT * FROM hum_contratos_motivos";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectContratos(){
            $sql = "SELECT
            cab.id,
            cab.tercero,
            cab.tipo,
            cab.periodo,
            DATE_FORMAT(cab.fecha_inicial,'%Y-%m-%d') as fecha_inicial,
            DATE_FORMAT(cab.fecha_final,'%Y-%m-%d') as fecha_final,
            cab.banco,
            cab.cuenta,
            cab.cargo_id,
            cab.jornada,
            cab.contrato,
            cab.estado,
            c.nombrecargo as nombre_cargo,
            s.valor as salario,
            s.id_nivel as escala,
            s.nombre as nivel_salarial,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre_tercero,
            b.nombre as nombre_banco,
            p.nombre as nombre_periodo,
            t.direccion,
            t.tipodoc
            FROM hum_contratos cab
            INNER JOIN terceros t ON cab.tercero = t.cedulanit
            INNER JOIN planaccargos c ON cab.cargo_id = c.codcargo
            INNER JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
            INNER JOIN humperiodos p ON cab.periodo = p.id_periodo
            INNER JOIN hum_bancosfun b ON cab.banco = b.codigo
            ORDER BY cab.id DESC";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $request[$i]['jornada'] = json_decode($request['jornada'],JSON_UNESCAPED_UNICODE);
                    $request[$i]['contrato'] = json_decode($request['contrato'],JSON_UNESCAPED_UNICODE);
                }
            }
            return $request;
        }
    }
?>
