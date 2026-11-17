<?php
    class HelperVarios{
        public static function getCuentasBancoTercero($documento){
            $con = getConexion();
            $sql = "SELECT ban.codigo, ban.nombre,cue.numero_cuenta as cuenta
            FROM teso_cuentas_terceros cue
            INNER JOIN terceros te ON te.id_tercero = cue.id_tercero
            LEFT JOIN hum_bancosfun ban ON ban.codigo = cue.codigo_banco
            WHERE te.cedulanit = '$documento'";
            $request = $con->select_all($sql);
            return $request;
        }

        public static function getCuentaBanco($cuenta,$cuentaContable="",$cuentaBanco=""){
            $cuentaContable = $cuentaContable != "" ? " AND TB1.cuenta = '$cuentaContable'" : "";
            $cuentaBanco = $cuentaBanco != "" ? " AND TB1.ncuentaban = '$cuentaBanco'" : "";

            $con = getConexion();
            $sql = "SELECT 
                TB2.razonsocial as nombre,
                TB1.cuenta,
                TB1.ncuentaban as cuenta_banco,
                TB1.tipo, 
                TB1.tercero
            FROM 
                tesobancosctas TB1
            INNER JOIN 
                terceros TB2 ON TB1.tercero = TB2.cedulanit
            INNER JOIN 
                cuentasnicsp TB3 ON TB1.cuenta=TB3.cuenta
            WHERE 
                TB1.estado='S' AND (TB1.cuenta like '$cuenta%' OR TB1.ncuentaban like '$cuenta%')
                $cuentaContable $cuentaBanco";
            $request = $con->select($sql);
            return $request;
        }

        public static function getMedioPago($cuentaContable="",$cuentaBanco=""){
            $cuentaContable = $cuentaContable != "" ? " AND cuentacontable = '$cuentaContable'" : "";
            $cuentaBanco = $cuentaBanco != "" ? " AND tercero = '$cuentaBanco'" : "";

            $con = getConexion();

            $sql = "SELECT 
            nombre, 
            cuentacontable as cuenta, 
            tercero as cuenta_banco, 
            id as medio_pago 
            FROM 
                tesomediodepago 
            WHERE 
                estado='S' $cuentaContable $cuentaBanco";
            $request = $con->select($sql);
            return $request;
        }

        public static function getFile($url){
            $file = BASE_URL.$url.".php";
            if(file_exists($file)){
                require_once $file;
            }else{
                echo "Archivo no encontrado: $url <br>";
            }
        }

        public static function auditoria($consecutivo,$accion,$nombre="",$info=""){
            $con = getConexion();
            $info = $info != "" ? json_encode($info,JSON_UNESCAPED_UNICODE) : "";
            //$usuario = $_SESSION['info']['id'];
            $usuario = $_SESSION['id'];
            $modulo = $_SESSION['permisos']['modulo'];
            $opcion = $_SESSION['permisos']['id_opcion'];
            $accion = strtolower($accion);
            $nombre = $nombre != "" ? $nombre : $_SESSION['permisos']['nombre'];
            $nombre = ucfirst(strtolower($nombre));
            $ip = getRealIP();
            $fecha = self::setFecha(["formato"=>"Y-m-d H:i:s"]);
            
            if($modulo != ""){
                $sql = "INSERT INTO auditoria ( 
                    modulo_id, 
                    opcion_id, 
                    usuario_id, 
                    accion, 
                    ip, 
                    nombre_funcion, 
                    fecha, 
                    consecutivo,
                    detalle
                ) 
                VALUES(?,?,?,?,?,?,?,?,?)";
    
                $data = [
                    $modulo,
                    $opcion,
                    $usuario,
                    $accion,
                    $ip,
                    $nombre,
                    $fecha,
                    $consecutivo,
                    $info
                ];
    
                $con->insert($sql,$data);
            }
        }

        public static function setFecha($data=[]){
            $formato = $data['formato'];
            $fecha   = $data['fecha'] != "" ? $data['fecha'] : "now";
            $zona    = new DateTimeZone("America/Bogota");

            // Creamos el objeto con la fecha recibida
            $nuevaFecha = date_create($fecha, $zona);

            // Si la cadena venía solo con Y-m-d, agregamos la hora actual
            if ($fecha !== "now" && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
                $horaActual = date("H:i:s");
                $nuevaFecha = date_create($fecha . " " . $horaActual, $zona);
            }

            $formatoFecha = $nuevaFecha instanceof \DateTimeInterface ? date_format($nuevaFecha, $formato) : false;
            return $formatoFecha;
        }

        public static function setFirmasPdf($data){
            $colores = getColores();

            $pdf = $data['pdf'];
            $firmas = !empty($data['firmas']) && is_array($data['firmas']) ? $data['firmas'] : [];


            $anchoFirma = $data['ancho'] ?? 80;
            $altoFirma  = $data['alto'] ?? 25;
            $separacion = $data['separacion'] ?? 5;

            $anchoHoja = !empty($data['ancho_hoja']) ? $data['ancho_hoja'] : 0;

            $xInicial = !empty($data['x']) ? $data['x'] : 25;
            $yInicial = !empty($data['y']) ? $data['y']+$pdf->GetY() : $pdf->GetY()+10;
            $yCargo   = $data['y_cargo'] ?? 0;

            $nombreFirma = [];
            $cargoFirma = [];

            foreach($firmas as $key => $value){
                $nombreFirma[$key] =  $value['nombre'] ?? '';
                $cargoFirma[$key] =  $value['cargo'] ?? '';
            }

            foreach ($nombreFirma as $key => $value) {

                $x = $xInicial + (($anchoFirma + $separacion) * $key);

                if($x > $anchoHoja){
                    $x = $xInicial;
                    $yInicial = $yInicial+$yCargo+$separacion+$altoFirma+20;
                }

                $pdf->SetXY($x, $yInicial);
                $pdf->SetFont('helvetica', 'B', 9);
                $pdf->SetFillColor(
                    $colores['blue_light']['rgb']['r'],
                    $colores['blue_light']['rgb']['g'],
                    $colores['blue_light']['rgb']['b']
                );

                $pdf->Cell($anchoFirma, 4, 'Firma', 1, 0, 'C', 1);

                $pdf->SetXY($x, $yInicial+4);
                $pdf->SetFont('helvetica', '', 7);

                $pdf->SetFillColor(
                    $colores['white']['rgb']['r'],
                    $colores['white']['rgb']['g'],
                    $colores['white']['rgb']['b']
                );

                $pdf->Cell($anchoFirma, $altoFirma, '', 1, 0, 'L', 1);

                $pdf->SetXY($x, $yInicial + 24);
                $pdf->Cell($anchoFirma, 4, "Nombre: $value", 1, 0, 'L', 1);

                $pdf->SetXY($x, $yInicial + 28);
                $pdf->Cell($anchoFirma, 4, "Cargo: " . $cargoFirma[$key], 1, 0, 'L', 1);
            }
        }

        public static function getSeccionesPresupuestales(){
            $vigencia = getVigenciaActual();
            $vigencia = " AND vigencia = $vigencia";

            $arrBases = getBases();
            foreach ($arrBases as &$base) {
                $arrDependencias = [];
                $con = connectBase($base['base'], $base['usuario']);
                $sql = "SELECT 
                id_seccion_presupuestal as codigo, 
                nombre,
                id_unidad_ejecutora as seccion 
                FROM pptoseccion_presupuestal 
                WHERE estado='S' $vigencia";

                $dependencias = $con->select_all($sql);
                foreach ($dependencias as $dependencia) {
                    $dependencia['unidad'] = $base['codigo']; 
                    array_push($arrDependencias,$dependencia);
                }

                $base['dependencias'] = $arrDependencias;
            }

            return $arrBases;
        }

        public static function exportarCsv($arr){
            $columnas = $arr["columnas"];
            $datos = $arr["datos"];
            $nombre = $arr["nombre"];
            $delimitador = $arr["delimitador"] ?? ",";
            $encabezado = $arr["encabezado"];
            $codificarA = $arr["codificar_a"] ?? "UTF-8";
            $codificarDesde = $arr["codificar_desde"] ?? "UTF-8";

            if (ob_get_length()) {
                ob_end_clean();
            }

            if (empty($datos)) {
                return;
            }

            $nombre = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nombre);
            header("Content-Type: text/csv; charset=$codificarA");
            header("Content-Disposition: attachment; filename=\"{$nombre}.csv\"");
            header("Pragma: no-cache");
            header("Expires: 0");

            $output = fopen("php://output", "w");

            if(!empty($encabezado)){
                array_unshift($datos,$encabezado);
            }
            
            
            foreach ($datos as $row) {
                if (!empty($columnas)) {
                    $fila = [];
                    foreach ($columnas as $col) {
                        $fila[] = mb_convert_encoding($row[$col] ?? "",$codificarA,$codificarDesde);
                    }
                    fputcsv($output, $fila,$delimitador,' ', escape: '\\');
                } else {
                    fputcsv($output, $row,$delimitador,' ', escape: '\\');
                }
            }

            fclose($output);
            exit;
        }

        public static function getFechaMaxima($tabla,$columna,$condicion){
            $con = getConexion();
            $sql = "SELECT max($columna) as fecha FROM $tabla $condicion";
            return $con->select($sql)["fecha"];
        }

        public static function compararFechas($fecha1,$fecha2,$tipo=">"){
            
            $fecha1 = strtotime(HelperVarios::setFecha(["formato"=>"Y-m-d","fecha"=>$fecha1]));
            $fecha2 = strtotime(HelperVarios::setFecha(["formato"=>"Y-m-d","fecha"=>$fecha2]));
            
            switch ($tipo) {
                case ">":
                    return $fecha1 > $fecha2;
                case "<":
                    return $fecha1 < $fecha2;
                case ">=":
                    return $fecha1 >= $fecha2;
                case "<=":
                    return $fecha1 <= $fecha2;
                case "==":
                    return $fecha1 == $fecha2;
                case "!=":
                    return $fecha1 != $fecha2;
                default:
                    throw new InvalidArgumentException("Operador no válido: $tipo");
            }
        }

    }
?>