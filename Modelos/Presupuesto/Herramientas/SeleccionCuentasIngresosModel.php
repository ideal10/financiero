<?php

class SeleccionCuentasIngresosModel extends Mysql {
    private $versionCatalogoIngresos;

    public function __construct(){
        parent::__construct();
        $this->versionCatalogoIngresos = ultimaVersionCatalogoIngresos();
    }

    public function getCuentasIngresos(string $codigoDependencia, string $filtroBusqueda) {
        if(!empty($filtroBusqueda)) $filtro = " AND (CONCAT(codigo, ' ', nombre) LIKE '%$filtroBusqueda%')";

        $sql = "
            SELECT 
                CASE WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' THEN codigo ELSE CONCAT(codigo, '-', codigo_auxiliar) END AS rubro, 
                CASE WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' THEN nombre ELSE CONCAT(nombre, ' - ', nombre_auxiliar) END AS nombre, 
                tipo, 
                nivel, 
                codigo_auxiliar, 
                nombre_auxiliar,
                dependencia
            FROM 
                cuentasingresosccpet
            WHERE 
                version = $this->versionCatalogoIngresos
                AND (
                    codigo_auxiliar IS NULL 
                    OR dependencia = '$codigoDependencia'
                )
                $filtro
            ORDER BY 
                rubro ASC
        ";      
        $row = $this->select_all($sql);
        
        foreach ($row as $key => $cuenta) {
            $requestExisteCuentaSeleccionada = $this->getExisteCuentaSeleccionada($cuenta['rubro'], $codigoDependencia);
            
            if ($requestExisteCuentaSeleccionada == 0) {
                $row[$key]['checkCuenta'] = false;
            } else {
                $row[$key]['checkCuenta'] = true;
            }
        }

        return $row;
    }

    public function getExisteCuentaSeleccionada(string $rubro, string $codigoDependencia) {
        $sql = "
            SELECT
                COUNT(*) AS total_row
            FROM
                cuentasingresosccpetseleccionadas
            WHERE
                codigo = '$rubro'
                AND dependencia = '$codigoDependencia'
        ";
        return $this->select($sql)['total_row'];
    }

    public function getCuentasIngresosAuxiliaresByRubro(string $rubro, string $codigoDependencia) {
        $sql = "
            SELECT
                CASE WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' THEN codigo ELSE CONCAT(codigo, '-', codigo_auxiliar) END AS rubro, 
                nombre_auxiliar AS nombre,cpc
            FROM
                cuentasingresosccpet
            WHERE
                codigo = '$rubro'
                AND codigo_auxiliar != ''
                AND dependencia = '$codigoDependencia'
        ";
        $row = $this->select_all($sql);
        return $row;
    }

    public function insertCuentasAuxiliares(string $rubro, int $isCpc,string $codigoDependencia, array $arrCuentasAuxiliares) {
        $this->update("UPDATE cuentasingresosccpet SET cpc = ? WHERE codigo = '$rubro' AND version = $this->versionCatalogoIngresos",[$isCpc]);
        $sqLDatosRubro = "
            SELECT
                nombre,
                padre,
                nivel,
                version,
                tipo,
                municipio,
                departamento
            FROM
                cuentasingresosccpet
            WHERE
                codigo = '$rubro'
                AND version = $this->versionCatalogoIngresos
        ";
        $rowDatosRubro = $this->select($sqLDatosRubro);

        foreach ($arrCuentasAuxiliares as $key => $cuenta) {
            $partesRubro = explode("-", $cuenta['rubro']);
            $codigoAuxiliar = $partesRubro[1] ?? '';

            $sql = "
                INSERT INTO
                    cuentasingresosccpet (
                        codigo,
                        nombre,
                        padre,
                        nivel,
                        version,
                        tipo,
                        municipio,
                        departamento,
                        codigo_auxiliar,
                        nombre_auxiliar,
                        dependencia,
                        utilizadas,
                        cpc
                    )
                VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?
                )
            ";

            $request = $this->insert($sql, [
                "$rubro",
                "$rowDatosRubro[nombre]",
                "$rowDatosRubro[padre]",
                "$rowDatosRubro[nivel]",
                "$rowDatosRubro[version]",
                "$rowDatosRubro[tipo]",
                "$rowDatosRubro[municipio]",
                "$rowDatosRubro[departamento]",
                "$codigoAuxiliar",
                "$cuenta[nombre]",
                "$codigoDependencia",
                "S",
                "$isCpc"
            ]);
        }

        return $request;
    }

    public function eliminaAuxiliaresDeRubro(string $rubro, string $codigoDependencia) {
        $sql = "
            DELETE FROM
                cuentasingresosccpet
            WHERE
                codigo = '$rubro'
                AND codigo_auxiliar <> ''
                AND dependencia = '$codigoDependencia'
        ";
        $this->delete($sql);
    }

    public function insertCuentaSeleccionada(string $rubro, string $nombre, int $nivel, string $codigoDependencia) {
        $sql = "
            INSERT INTO cuentasingresosccpetseleccionadas (
                codigo,
                nombre,
                tipo,
                nivel,
                user,
                dependencia
            ) VALUES (
                ?, ?, ?, ?, ?, ?
            )
        ";  
        $requestId = $this->insert($sql, [
            "$rubro",
            "$nombre",
            "C",
            "$nivel",
            "$_SESSION[usuario]",
            "$codigoDependencia"
        ]);

        return $requestId;
    }

    public function deleteCuentaSeleccionada(string $rubro, string $codigoDependencia) {
        $sql = " 
            DELETE FROM
                cuentasingresosccpetseleccionadas
            WHERE
                codigo = '$rubro'
                AND dependencia = '$codigoDependencia'
        ";
        $this->delete($sql);
    }

    public function getAllCuentasSeleccionadas(string $codigoDependencia) {
        $sqlCuentasSeleccionadas = "
            SELECT
                codigo,
                nombre,
                tipo,
                nivel
            FROM
                cuentasingresosccpetseleccionadas
            WHERE
                dependencia = '$codigoDependencia'
            ORDER BY
                codigo ASC
        ";
        $rowCuentasSeleccionadas = $this->select_all($sqlCuentasSeleccionadas);
        return $rowCuentasSeleccionadas;
    }

    public function getAllCuentasMayores() {
        $sql = "
            SELECT
                codigo,
                nombre,
                tipo,
                nivel
            FROM
                cuentasingresosccpet
            WHERE
                version = $this->versionCatalogoIngresos
                AND tipo = 'A'
        ";
        $row = $this->select_all($sql);
        return $row;
    }
}