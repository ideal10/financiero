<?php
class CertificadoPaaModel extends Mysql
{
    private $vigenciaUsuario;
    private $fecha;
    private $codigoPaa;
    private $objeto;
    private $valorSolicitado;
    private $estado;

    public function __construct()
    {
        parent::__construct();
        $this->vigenciaUsuario = getVigenciaUsuario($_SESSION['cedulausu']);
    }

    public function getAllPaaPaginacion($campoBusqueda, $limitePagina, $paginaActual)
    {
        $limit = $filtroBusqueda = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($campoBusqueda)) {
            $filtroBusqueda = "AND codplan LIKE '%$campoBusqueda%' OR descripcion LIKE '%$campoBusqueda%'";
        }

        $sqlPaa = "
            SELECT
                codplan,
                descripcion,
                codigosunspsc,
                valorestvigactual,
                contacto_respon
            FROM
                contraplancompras
            WHERE
                estado = 'S'
                AND vigencia = '$this->vigenciaUsuario'
                $filtroBusqueda
            ORDER BY
                id ASC 
            $limit
        ";
        $rowPaa = $this->select_all($sqlPaa);

        $sqlTotal = "
            SELECT
                COUNT(*) AS total
            FROM
                contraplancompras
            WHERE
                estado = 'S'
                AND vigencia = $this->vigenciaUsuario
                $filtroBusqueda
            ORDER BY
                id ASC 
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];

        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros / $limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;
        $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));

        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }

        $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);

        return [
            "data" => $rowPaa,
            "start_page" => $paginaInicial,
            "limit_page" => $limitePaginas,
            "total_pages" => $totalPaginas
        ];
    }

    public function getNombresUNSPSC(array $productos)
    {
        foreach ($productos as $key => $producto) {
            $sql = "
                SELECT
                    nombre
                FROM
                    productospaa
                WHERE
                    codigo = '$producto[codigo]'
                    AND estado = 'S'
            ";
            $nombre = $this->select($sql)['nombre'];

            $productos[$key]['nombre'] = $nombre != null ? $nombre : "Nombre no encontrado";
        }

        return $productos;
    }

    public function getValorTotalSolicitadoPaa($codigoPaa)
    {
        $sql = "
            SELECT
                SUM(valor_solicitado) AS total_solicitado
            FROM
                inve_certificado_paa
            WHERE
                vigencia = '$this->vigenciaUsuario'
                AND codigo_paa = $codigoPaa
                AND estado = 'S'
        ";
        $totalSolicitado = $this->select($sql)['total_solicitado'];
        return $totalSolicitado;
    }

    public function insertCertificado(array $data)
    {
        $this->codigoPaa = $data['codigo_paa'];
        $this->fecha = $data['fecha'];
        $this->objeto = $data['objeto'];
        $this->valorSolicitado = $data['valor_solicitado'];
        $this->estado = 'S';

        $sql = "SELECT MAX(codigo) AS codigo FROM inve_certificado_paa WHERE vigencia = '$this->vigenciaUsuario'";
        $request = $this->select($sql);
        $codigo = $request['codigo'] + 1;

        $insertCertificado = "
            INSERT INTO inve_certificado_paa (
                vigencia,
                codigo,
                codigo_paa,
                fecha,
                descripcion,
                valor_solicitado,
                estado
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $requestId = $this->insert($insertCertificado, [
            $this->vigenciaUsuario,
            $codigo,
            $this->codigoPaa,
            $this->fecha,
            $this->objeto,
            $this->valorSolicitado,
            $this->estado
        ]);
        return $requestId;
    }

    public function insertProductosCertificado(int $certificadoId, array $productos)
    {
        try {
            $this->beginTransaction();

            foreach ($productos as $producto) {
                if ($producto['aprobar'] == true) {
                    $sql = "
                        INSERT INTO inve_certificado_paa_det (
                            certificado_id,
                            codigo_aprobado,
                            nombre,
                            ingresa_almacen
                        ) VALUES (
                            ?, ?, ?, ?
                        )
                    ";
                    $this->insert($sql, [
                        $certificadoId,
                        $producto['codigo'],
                        $producto['nombre'],
                        $producto['ingresa_almacen']
                    ]);
                }
            }

            $this->commit();
            return ["status" => true, "msg" => "Productos guardados"];
        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage()];
        }
    }

    public function getAllCertificadosPaginacion($campoBusqueda, $limitePagina, $paginaActual)
    {
        $limit = $filtroCertificado = $filtroPaa = $filtroEstado = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($campoBusqueda['search_certificado'])) {
            $filtroCertificado = "AND codigo = '$campoBusqueda[search_certificado]'";
        }

        if (!empty($campoBusqueda['search_paa'])) {
            $filtroPaa = "AND codigo_paa = '$campoBusqueda[search_paa]'";
        }

        if (!empty($campoBusqueda['search_estado'])) {
            $filtroEstado = "AND estado = '$campoBusqueda[search_estado]'";
        }

        $sqlCertificados = "
            SELECT
                id,
                vigencia,
                codigo,
                codigo_paa,
                fecha,
                descripcion,
                valor_solicitado,
                estado
            FROM
                inve_certificado_paa
            WHERE
                vigencia = $this->vigenciaUsuario
                $filtroCertificado
                $filtroPaa
                $filtroEstado
            ORDER BY
                codigo DESC
            $limit
        ";

        $rowCertificado = $this->select_all($sqlCertificados);

        $sqlTotal = "
            SELECT
                COUNT(*) AS total
            FROM
                inve_certificado_paa
            WHERE
                vigencia = $this->vigenciaUsuario
                $filtroCertificado
                $filtroPaa
            ORDER BY
                codigo DESC
        ";

        $totalRegistros = $this->select($sqlTotal)["total"];

        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros / $limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;
        $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));

        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }

        $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);

        return [
            "data" => $rowCertificado,
            "start_page" => $paginaInicial,
            "limit_page" => $limitePaginas,
            "total_pages" => $totalPaginas
        ];
    }

    public function updateEstadoCertificado($id, $estado)
    {
        $sql = "
            UPDATE
                inve_certificado_paa
            SET
                estado = ?
            WHERE
                id = $id
        ";

        $request = $this->update($sql, ["$estado"]);
        return $request;
    }

    public function getDataCertificadoById($id)
    {
        $sql = "
            SELECT
                certificado.vigencia,
                certificado.codigo,
                certificado.codigo_paa,
                certificado.fecha,
                certificado.descripcion,
                certificado.valor_solicitado,
                paa.valorestvigactual AS valor_paa,
                certificado.estado
            FROM
                inve_certificado_paa AS certificado
            INNER JOIN
                contraplancompras AS paa ON paa.codplan = certificado.codigo_paa AND paa.vigencia = certificado.vigencia
            WHERE
                certificado.id = $id
        ";
        $row = $this->select($sql);

        return $row;
    }

    public function getDataDetalleCertificadoById($id)
    {
        $sql = "
            SELECT
                codigo_aprobado,
                nombre,
                ingresa_almacen
            FROM
                inve_certificado_paa_det
            WHERE
                certificado_id = $id
        ";
        $row = $this->select_all($sql);
        return $row;
    }

    public function updateDataCertificado($id, $fecha, $valorSolicitado)
    {
        $sql = "
            UPDATE
                inve_certificado_paa
            SET
                fecha = ?,
                valor_solicitado = ?
            WHERE
                id = $id
        ";
        $row = $this->update($sql, ["$fecha", $valorSolicitado]);
        return $row;
    }

    public function getTotalSolicitado($id, $codigoPaa)
    {
        $sql = "
            SELECT
                SUM(valor_solicitado) AS total_solicitado
            FROM
                inve_certificado_paa
            WHERE
                vigencia = '$this->vigenciaUsuario'
                AND codigo_paa = $codigoPaa
                AND id != $id
                AND estado = 'S'
        ";
        $totalSolicitado = $this->select($sql)['total_solicitado'];
        return $totalSolicitado;
    }
}
