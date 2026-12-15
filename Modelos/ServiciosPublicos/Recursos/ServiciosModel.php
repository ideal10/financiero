<?php

class ServiciosModel extends Mysql {
    public function __construct(){
        parent::__construct();
    }

    public function cuentasPresupuestales() {
        $sql = "SELECT 
        cuenta.codigo, cuenta.nombre, clasificador.clasificadores AS clasificador
        FROM cuentasingresosccpetseleccionadas cuenta
        LEFT JOIN ccpetprogramarclasificadores clasificador ON cuenta.codigo = clasificador.cuenta
        ORDER BY cuenta.codigo ASC";
        $row = $this->select_all($sql);
        return $row;
    }

    public function fuentesPresupuestales(array $data) {
        $limit = $inicio = $search = "";
        $paginaActual = $data['pagina_actual'];
        $limitePagina = $data['limite_pagina'];
        $searchFuente = $data['search_fuente'];

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($searchFuente)) {
            $search = " AND (CONCAT(codigo_fuente, ' ', nombre) LIKE '%$searchFuente%')";
        }

        $sql = "
            SELECT 
                codigo_fuente, 
                nombre 
            FROM 
                ccpet_fuentes_cuipo 
            WHERE 
                version = (
                    SELECT MAX(version) 
                    FROM ccpet_fuentes_cuipo
                ) 
                $search
            ORDER BY 
                codigo_fuente ASC
            $limit
        ";
        $row = $this->select_all($sql);

        $sqlTotal = "
            SELECT 
                COUNT(*) AS total_row
            FROM 
                ccpet_fuentes_cuipo 
            WHERE 
                version = (
                    SELECT MAX(version) 
                    FROM ccpet_fuentes_cuipo
                ) 
                $search
        ";
        $totalRegistros = $this->select($sqlTotal)["total_row"];

        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        return ["data"=>$row,"total"=>$totalPaginas];
    }

    public function cpcServicios(array $data) {
        $limit = $inicio = $search = "";
        $paginaActual = $data['pagina_actual'];
        $limitePagina = $data['limite_pagina'];
        $searchCPC = $data['search_cpc'];
        $ultimoDigito = $data['ultimo_digito'];

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($searchCPC)) {
            $search = " AND (CONCAT(grupo, ' ', titulo) LIKE '%$searchCPC%')";
        }

        $sql = "
            SELECT
                grupo AS codigo_cpc,
                titulo AS nombre
            FROM
                ccpetservicios
            WHERE
                version = (
                    SELECT MAX(version) 
                    FROM ccpetservicios
                )
                AND LENGTH(grupo) = 5
                AND grupo LIKE '$ultimoDigito%'
                $search
            ORDER BY 
                grupo ASC
            $limit
        ";
        
        $row = $this->select_all($sql);

        $sqlTotal = "
            SELECT
                COUNT(*) AS total_row
            FROM
                ccpetservicios
            WHERE
                version = (
                    SELECT MAX(version) 
                    FROM ccpetservicios
                )
                AND LENGTH(grupo) = 5
                AND grupo LIKE '$ultimoDigito%'
                $search
        ";
        $totalRegistros = $this->select($sqlTotal)["total_row"];

        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        return ["data"=>$row,"total"=>$totalPaginas];
    }

    public function existeCodigoServicio($codigoServicio) {
        $sql = "SELECT COUNT(*) AS total FROM srvservicios WHERE id = $codigoServicio";
        $row = $this->select($sql)['total'];
        return  $row;
    }

    public function saveServicio($params) {
        $this->deleteServicio($params['codigo']);
        $data = [
            $params['codigo'],
            $params['nombre_servicio'],
            $params['centro_costo'],
            $params['unidad_medida'],
            $params['check_uso_medidor'],
            $params['cargo_fijo'],
            $params['consumo'],
            $params['sub_cargo_fijo'],
            $params['sub_consumo'],
            $params['contribucion'],
            $params['interes_moratorio'],
            $params['acuerdo_pago'],
            $params['dependencia'],
            $params['cuenta_presupuestal'],
            $params['codigo_fuente'],
            $params['codigo_cpc'],
            "S"
        ];

        $sql = "INSERT INTO srvservicios (id, nombre, cc, unidad_medida, tarifa_medidor, cargo_fijo_u, consumo_u, subsidio_cf_u, subsidio_cs_u, contribucion_u, interes_moratorio, acuerdo_pago, seccion_presupuestal, cuenta, fuente, productoservicio, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $request = $this->insert($sql, $data);
        return $request;
    }

    private function deleteServicio($codigoServicio) {
        $sql = "DELETE FROM srvservicios WHERE id = $codigoServicio";
        $this->delete($sql);
    }

    public function servicios() {
        $sql = "
            SELECT 
                servicio.id, 
                servicio.nombre, 
                servicio.unidad_medida, 
                servicio.cc, 
                cc.nombre AS nombre_centro_costo, 
                servicio.tarifa_medidor, 
                servicio.estado 
            FROM srvservicios servicio
            INNER JOIN centrocosto cc ON cc.id_cc = servicio.cc
            ORDER BY id ASC
        ";
        $row = $this->select_all($sql);
        return $row;
    }

    public function anulaServicio($codigo) {
        $sql = "UPDATE srvservicios SET estado = ? WHERE id = $codigo";
        $request = $this->update($sql, ["N"]);
        return $request;
    }

    public function getDataServicio($codigo) {
        $sql = "
            SELECT 
                nombre,
                unidad_medida,
                cc,
                tarifa_medidor,
                cargo_fijo_u AS cargo_fijo,
                consumo_u AS consumo,
                subsidio_cf_u AS subsidio_cf,
                subsidio_cs_u AS subsidio_cs,
                contribucion_u AS contribucion,
                interes_moratorio,
                acuerdo_pago,
                anticipo,
                cuenta AS cuenta_presupuestal,
                fuente AS codigo_fuente,
                productoservicio AS codigo_cpc,
                seccion_presupuestal AS dependencia,
                estado
            FROM
                srvservicios
            WHERE
                id = $codigo
        ";
        $row = $this->select($sql);

        $requestCuentaPresupuestal = $this->getNombreCuentaPresupuestal($row['cuenta_presupuestal']);
        
        $row['nombre_cuenta_presupuestal'] = $requestCuentaPresupuestal['nombre'];
        $row['clasificador'] = $requestCuentaPresupuestal['clasificador'];

        $row['nombre_fuente'] = $this->getNombreCodigoFuente($row['codigo_fuente']);

        if ($row['codigo_cpc'] != "") {
            $row['nombre_cpc'] = $this->getNombreCodigoCpc($row['codigo_cpc']);
        }

        return $row;
    }

    public function getNombreCuentaPresupuestal($cuentaPresupuestal) {
        $sql = "SELECT cuenta.nombre, clasificador.clasificadores AS clasificador
        FROM cuentasingresosccpetseleccionadas cuenta
        LEFT JOIN ccpetprogramarclasificadores clasificador ON cuenta.codigo = clasificador.cuenta
        WHERE cuenta.codigo = '$cuentaPresupuestal'
        ORDER BY cuenta.codigo ASC";
        $row = $this->select($sql);
        return $row;
    }

    public function getNombreCodigoFuente($codigoFuente) {
        $sql = "SELECT nombre
            FROM ccpet_fuentes_cuipo
            WHERE 
                version = (
                    SELECT MAX(version) 
                    FROM ccpet_fuentes_cuipo
                )
            AND codigo_fuente = '$codigoFuente'
        ";
        $row = $this->select($sql);
        return $row['nombre'];
    }

    public function getNombreCodigoCpc($codigoCpc) {
        $sql = "
            SELECT
                titulo AS nombre
            FROM
                ccpetservicios
            WHERE
                version = (
                    SELECT MAX(version) 
                    FROM ccpetservicios
                )
                AND grupo = '$codigoCpc'
        ";
        $row = $this->select($sql);
        return $row['nombre'];
    }
}