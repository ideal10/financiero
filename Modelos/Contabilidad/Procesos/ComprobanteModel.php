<?php

/**
 * RETIRED: nothing calls this model any more. The Crear and Buscar screens,
 * the template loader and the account and third party pickers read and
 * write through Modules\Contabilidad\Comprobante, with prepared statements, one
 * transaction per change and the audit log. It is kept because the
 * Comprobante controller's base class still loads it.
 */
class ComprobanteModel extends Mysql {
    public $nivelCuenta;
    public function __construct(){
        parent::__construct();
        $this->nivelCuenta = $this->nivelCuentasAuxiliar();
    }

    public function nivelCuentasAuxiliar() {
        $sql = "SELECT posiciones FROM nivelesctasing WHERE Id_nivel = 5";
        $row = $this->select($sql);
        return $row['posiciones'];
    }

    public function getConsecutivoComprobante($tipoComprobante) {
        $sql_consecutivo = "SELECT MAX(CONVERT(numerotipo, INT)) AS consecutivo FROM comprobante_cab WHERE tipo_comp = $tipoComprobante";
        $consecutivo = $this->select($sql_consecutivo)['consecutivo'] + 1;
        return $consecutivo;
    }
 
    public function getAllCuentas($campoBusqueda, $limitePagina, $paginaActual) {
        $limit = $inicio = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($campoBusqueda)) {
            $search = " AND (cuenta LIKE '%" . $campoBusqueda . "%' OR nombre LIKE '%" . strtoupper($campoBusqueda) . "%')";
        }

        $sql = "SELECT cuenta, nombre, naturaleza, tipo FROM cuentasnicsp WHERE estado = 'S' $search ORDER BY cuenta $limit";
        $row = $this->select_all($sql);

        $sqlTotal = "SELECT COUNT(*) AS total FROM cuentasnicsp WHERE estado = 'S' $search";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPages = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return ["data"=>$row,"total"=>$totalPages];
    }

    public function getNameCuentaContable($cuenta) {
        $sql = "SELECT nombre, tipo FROM cuentasnicsp WHERE cuenta = '$cuenta'";
        $row = $this->select($sql);

        if (!empty($row)) {
            if ($row['tipo'] == 'Auxiliar' || $row['tipo'] == 'AUXILIAR') {
                $arrResponse = ["status" => true, "nombre" => $row['nombre']];
            } else {
                $arrResponse = ["status" => false, "msg" => "Este número de cuenta no es auxiliar"];
            }
        } else {
            $arrResponse = ["status" => false, "msg" => "Este número de cuenta no existe"];
        }

        return $arrResponse;
    }

    public function getAllTerceros($campoBusqueda, $limitePagina, $paginaActual) {
        $limit = $inicio = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        $sql_terceros = "SELECT *,CASE WHEN razonsocial IS NULL OR razonsocial = ''
        THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
        ELSE razonsocial END AS nombre
        FROM terceros WHERE cedulanit LIKE '$campoBusqueda%'
        OR CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial) LIKE '%$campoBusqueda%' $limit";
        $row = $this->select_all($sql_terceros);
        
        $sqlTotal = "SELECT COUNT(*) AS total
        FROM terceros WHERE cedulanit LIKE '$campoBusqueda%'
        OR CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial) LIKE '%$campoBusqueda%'";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPages = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return ["data"=>$row,"total"=>$totalPages];
    }

    public function existeCuentaContable($cuenta) {
        $sqlCuenta = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$cuenta' AND tipo = 'Auxiliar'";
        $rowCuenta = $this->select($sqlCuenta);
        return $rowCuenta;
    }

    public function existeCentroCosto($cc) {
        $sqlCc = "SELECT nombre FROM centrocosto WHERE id_cc = '$cc'";
        $rowCc = $this->select($sqlCc);
        return $rowCc;
    }

    public function getCategoriaComprobante($tipoComprobante) {
        $sql = "SELECT id_cat FROM tipo_comprobante WHERE codigo = $tipoComprobante";
        $row = $this->select($sql);
        return $row['id_cat'];
    }

    public function insertComprobante($arrCab, $arrItems) {
        $status = false;
        $consecutivo = $this->getConsecutivoComprobante($arrCab['tipo_comprobante']);
        $vigencia = date('Y', strtotime($arrCab['fecha']));

        $sqlCab = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) VALUES (?, ?, ?, ?, ?)";
        $sqlDet = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $dataCab = [
            $consecutivo,                   //numerotipo
            $arrCab['tipo_comprobante'],    //tipo_comp
            $arrCab['fecha'],               //fecha
            $arrCab['concepto'],            //concepto
            '1'                             //estado
        ];

        $request = $this->insert($sqlCab, $dataCab);

        if ($request > 0) {
            foreach ($arrItems as $item) {
                $dataDet = [
                    "$arrCab[tipo_comprobante] $consecutivo",   //id_comp
                    $item['numero_cuenta'],                     //cuenta
                    $item['documento'],                         //tercero
                    $item['centro_costo'],                      //centrocosto
                    $item['detalle'],                           //detalle
                    $item['valor_debito'],                      //valdebito
                    $item['valor_credito'],                     //valcredito
                    '1',                                        //estado
                    "$vigencia"                                 //vigencia
                ];

                $this->insert($sqlDet, $dataDet);
                $status = true;
            }
        }

        $arrResponse = ["status" => $status, "consecutivo" => $consecutivo];

        return $arrResponse;
    }

    public function getAllCategorias() {
        $sql = "SELECT id, nombre FROM categoria_compro WHERE estado = 'S'";
        $row = $this->select_all($sql);
        return $row;
    }

    public function getFijo($tipoComprobante) {
        $sql = "SELECT fijo FROM tipo_comprobante WHERE codigo = $tipoComprobante";
        $row = $this->select($sql);
        return $row['fijo'];
    }

    public function getCabeceraComprobanteContable($tipoComprobante, $consecutivo = '') {
        if ($consecutivo == '') {
            $sql = "SELECT numerotipo, tipo_comp, fecha, concepto, estado
            FROM comprobante_cab
            WHERE tipo_comp = $tipoComprobante
            ORDER BY numerotipo DESC
            LIMIT 1;";
            $row = $this->select($sql);
        } else {
            $sql = "SELECT numerotipo, tipo_comp, fecha, concepto, estado
            FROM comprobante_cab
            WHERE tipo_comp = $tipoComprobante AND numerotipo = $consecutivo";
            $row = $this->select($sql);
        }
        return $row;
    }

    public function existeRevComprobante($tipoComprobante, $consecutivo) {
        $tipoComprobante = $tipoComprobante + 2000;
        $sql = "SELECT tipo_comp, numerotipo FROM comprobante_cab WHERE tipo_comp = $tipoComprobante AND numerotipo = $consecutivo";
        $row = $this->select($sql);
        return $row;
    }

    public function getDetalleComprobante($tipoComprobante, $numeroTipo) {
        $sql = "SELECT cuenta AS numero_cuenta, tercero AS documento, centrocosto AS centro_costo, detalle, valdebito AS valor_debito, valcredito AS valor_credito FROM comprobante_det WHERE tipo_comp = $tipoComprobante AND numerotipo = $numeroTipo";
        $items = $this->select_all($sql);
        
        foreach ($items as $key => $item) {
            $requestCuenta = $this->existeCuentaContable($item['numero_cuenta']);
            $requestTercero = getTercero($item['documento']);
            $requestCentroCosto = $this->existeCentroCosto($item['centro_costo']);

            $items[$key]['cuenta'] = $item['numero_cuenta'] . " - " . $requestCuenta['nombre'];
            $items[$key]['tercero'] = $item['documento'] . " - " . $requestTercero['nombre'];
            $items[$key]['nombre_centro_costo'] = $item['centro_costo'] . " - " . $requestCentroCosto['nombre'];
            $items[$key]['valor_debito_format'] = number_format($item['valor_debito'], 2);
            $items[$key]['valor_credito_format'] = number_format($item['valor_credito'], 2);
        }

        return $items;
    }

    public function getAllConsecs($tipoComprobante) {
        $sql = "SELECT numerotipo AS id FROM comprobante_cab WHERE tipo_comp = $tipoComprobante";
        $row = $this->select_all($sql);
        sort($row);
        return $row;
    }

    public function deleteComprobanteDet($tipoComprobante, $consecutivo) {
        $sql = "DELETE FROM comprobante_det WHERE tipo_comp = $tipoComprobante AND numerotipo = $consecutivo";
        $resp = $this->delete($sql);
        return $resp;
    }

    public function insertComprobanteDet($tipoComprobante, $consecutivo, $fecha, $items) {
        $vigencia = date('Y', strtotime($fecha));
        $sqlDet = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        foreach ($items as $item) {
            $dataDet = [
                "$tipoComprobante $consecutivo",            //id_comp
                $item['numero_cuenta'],                     //cuenta
                $item['documento'],                         //tercero
                $item['centro_costo'],                      //centrocosto
                $item['detalle'],                           //detalle
                $item['valor_debito'],                      //valdebito
                $item['valor_credito'],                     //valcredito
                '1',                                        //estado
                "$vigencia"                                 //vigencia
            ];

            $this->insert($sqlDet, $dataDet);
        }

        return true;
    }

    public function updateComprobanteCab($tipoComprobante, $consecutivo, $fecha, $concepto) {
        $sql = "UPDATE comprobante_cab SET fecha = ?, concepto = ? WHERE tipo_comp = $tipoComprobante AND numerotipo = $consecutivo";
        $resp = $this->update($sql, ["$fecha", "$concepto"]);
        return $resp;
    }

    public function anulaComprobante($tipoComprobante, $consecutivo) {
        $sql = "UPDATE comprobante_cab SET estado = ? WHERE tipo_comp = $tipoComprobante AND numerotipo = $consecutivo";
        $resp = $this->update($sql, ['0']);
        return $resp;
    }
}