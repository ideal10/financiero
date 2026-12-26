<?php
/** Las consultas de Buscar y Ver; lo que se guarda está en Modules\Almacen\Adquisiciones\CertificadoPaaRecorder. */
class CertificadoPaaModel extends Mysql
{
    private $vigenciaUsuario;

    public function __construct()
    {
        parent::__construct();
        $this->vigenciaUsuario = getVigenciaUsuario($_SESSION['cedulausu']);
    }

    public function getAllCertificadosPaginacion(array $campoBusqueda, int $limitePagina, int $paginaActual)
    {
        $filtro = "vigencia = ?";
        $valores = [$this->vigenciaUsuario];
        foreach (["search_certificado" => "codigo", "search_paa" => "codigo_paa", "search_estado" => "estado"] as $campo => $columna) {
            if (!empty($campoBusqueda[$campo])) {
                $filtro .= " AND $columna = ?";
                $valores[] = $campoBusqueda[$campo];
            }
        }

        $limit = $limitePagina > 0 ? "LIMIT ".(max(0, $paginaActual - 1) * $limitePagina).", $limitePagina" : "";
        $rowCertificado = $this->select_all("
            SELECT id, vigencia, codigo, codigo_paa, fecha, descripcion, valor_solicitado, estado
            FROM inve_certificado_paa
            WHERE $filtro
            ORDER BY codigo DESC
            $limit
        ", $valores);
        $totalRegistros = (int) $this->select("SELECT COUNT(*) AS total FROM inve_certificado_paa WHERE $filtro", $valores)["total"];

        $totalPaginas = $limitePagina > 0 ? max(1, (int) ceil($totalRegistros / $limitePagina)) : 1;
        $paginaInicial = (int) max(1, $paginaActual - floor(CANT_BTNS / 2));
        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }

        return [
            "data" => $rowCertificado,
            "start_page" => $paginaInicial,
            "limit_page" => min($paginaInicial + CANT_BTNS, $totalPaginas + 1),
            "total_pages" => $totalPaginas
        ];
    }

    public function getDataCertificadoById(int $id)
    {
        return $this->select("
            SELECT
                certificado.vigencia,
                certificado.codigo,
                certificado.codigo_paa,
                certificado.fecha,
                certificado.descripcion,
                certificado.valor_solicitado,
                certificado.informacion,
                COALESCE(certificado.paa_valor, paa.valorestvigactual) AS valor_paa,
                certificado.estado
            FROM
                inve_certificado_paa AS certificado
            INNER JOIN
                contraplancompras AS paa ON paa.codplan = certificado.codigo_paa AND paa.vigencia = certificado.vigencia
            WHERE
                certificado.id = ?
        ", [$id]);
    }

    public function getDataDetalleCertificadoById(int $id)
    {
        return $this->select_all("SELECT codigo_aprobado, nombre, ingresa_almacen FROM inve_certificado_paa_det WHERE certificado_id = ?", [$id]);
    }
}
