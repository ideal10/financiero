<?php
class ArticuloModel extends Mysql 
{
    private string $consecutivo;
    private int $grupoInventario;
    private int $codigoArticulo;
    private string $unidadMedida;
    private string $nombreArticulo;
    private int $unspsc;

    public function __construct()
    {
        parent::__construct();
    }
 
    public function getAllUnidadesMedida() 
    {
        $sqlDominio = "SELECT UPPER(descripcion_valor) AS unidad_medida FROM dominios WHERE nombre_dominio = 'unidad_medida' ORDER BY descripcion_valor ASC";
        $unidadesMedida = $this->select_all($sqlDominio);
        return $unidadesMedida;
    }

    public function getGruposInventario() 
    {
        $sqlGrupoInv = "SELECT codigo, nombre FROM almgrupoinv WHERE estado = 'S'";
        $gruposInventario = $this->select_all($sqlGrupoInv);
        return $gruposInventario;
    }

    public function getCatalogoUnspscNivel5(string $paginaActual, string $limitePagina, string $campoBusqueda) 
    {
        $limit = $filtroBusqueda = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($campoBusqueda)) {
            $filtroBusqueda = " AND (nombre LIKE '%$campoBusqueda%' OR codigo LIKE '$campoBusqueda%') ";
        }

        $sqlUnspsc = "
            SELECT
                codigo,
                nombre
            FROM
                productospaa
            WHERE
                tipo = 5
                AND estado = 'S'
                $filtroBusqueda
            ORDER BY
                codigo ASC
            $limit
        ";
        $result = $this->select_all($sqlUnspsc);

        $sqlTotal = "
            SELECT
                COUNT(*) AS total
            FROM
                productospaa
            WHERE
                tipo = 5
                AND estado = 'S'
                $filtroBusqueda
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
            "data" => $result,
            "start_page" => $paginaInicial,
            "limit_page" => $limitePaginas,
            "total_pages" => $totalPaginas
        ];
    }

    public function getDescripcionUnspsc(int $codigo) 
    {
        $sqlUnspsc = "SELECT nombre FROM productospaa WHERE tipo = 5 AND codigo LIKE $codigo";
        $descripcion = $this->select($sqlUnspsc)['nombre'];
        
        if ($descripcion == null) {
            return [
                "status" => false,
                "descripcion" => ""
            ];
        } else {
            return [
                "status" => true,
                "descripcion" => $descripcion
            ];
        }
    }

    public function getConsecutivo(int $grupoInventario) 
    {
        $consecutivoActual = $consecutivoSiguiente = 0;
        $sqlAlmarticulos = "SELECT MAX(codigo) AS consecutivo FROM almarticulos WHERE grupoinven = $grupoInventario";
        $consecutivoActual = $this->select($sqlAlmarticulos)['consecutivo'];
        $consecutivoSiguiente = $consecutivoActual != null ? $consecutivoActual + 1 : 1;
        $consecutivoSiguiente = str_pad($consecutivoSiguiente, 5, "0", STR_PAD_LEFT);
        return $consecutivoSiguiente;
    }

    public function saveArticulo(array $formArticulo)
    {
        $this->unspsc = (int) $formArticulo['unspsc'];
        $this->grupoInventario = (int) $formArticulo['grupo_inventario'];
        $this->consecutivo = (string) $formArticulo['consecutivo'];
        $this->nombreArticulo = (string) replaceChar(strClean("$formArticulo[descripcion]"));
        $this->unidadMedida = (string) $formArticulo['unidad_medida'];
        $this->codigoArticulo = (int) $this->grupoInventario.$this->consecutivo;

        try {
            $this->beginTransaction();

            $sqlArticulo = "INSERT INTO almarticulos (codigo, nombre, codunspsc, grupoinven, estado) VALUES (?,?,?,?,?)";
            $requestId = $this->insert($sqlArticulo, [
                $this->consecutivo,
                $this->nombreArticulo,
                $this->unspsc,
                $this->grupoInventario,
                'S'
            ]);

            $sqlArticuloDet = "INSERT INTO almarticulos_det (articulo, unidad) VALUES (?,?)";
            $this->insert($sqlArticuloDet, [
                $this->codigoArticulo,
                $this->unidadMedida
            ]);

            $this->commit();
            return ["status" => true, "msg" => "", "cod" => $this->codigoArticulo];
        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage()];
        }
    }

    public function getArticuloByCodigo(int $codigoArticulo)
    {   
        $this->codigoArticulo = $codigoArticulo;
        $this->grupoInventario = substr($codigoArticulo, 0, 4);
        $this->consecutivo = substr($codigoArticulo, 4, 9);
        
        $sqlArticulo = "
            SELECT
                cab.nombre,
                cab.codunspsc,
                UPPER(det.unidad) AS unidad_medida
            FROM
                almarticulos cab
            INNER JOIN
                almarticulos_det det ON det.articulo = $this->codigoArticulo
            WHERE
                cab.codigo = $this->consecutivo
                AND cab.grupoinven = $this->grupoInventario
        ";
        $rowArticulo = $this->select($sqlArticulo);

        return ["status" => true, "data_articulo" => $rowArticulo];
    }

    public function getAllArticulos(array $filtrosBusqueda, int $limitePagina, int $paginaActual)
    {
        $limit = "";
        $inicio = ($paginaActual - 1) * $limitePagina;

        if ($limitePagina != 0) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        $filtroArticulo = $filtrosBusqueda['searchArticulo'] != "" ? " AND det.articulo LIKE '$filtrosBusqueda[searchArticulo]' OR cab.nombre LIKE '%$filtrosBusqueda[searchArticulo]%' " : "";
        $filtroUnspsc = $filtrosBusqueda['searchUnspsc'] != "" ? " AND cab.codunspsc LIKE '$filtrosBusqueda[searchUnspsc]'" : "";
        $filtroGrupo = $filtrosBusqueda['grupoInventario'] != "" ? " AND cab.grupoinven LIKE '$filtrosBusqueda[grupoInventario]'" : "";

        $sqlArticulo = "
            SELECT
                cab.codigo,
                cab.grupoinven,
                cab.nombre,
                cab.codunspsc,
                det.unidad,
                unspsc.nombre AS descripcion
            FROM
                almarticulos cab
            INNER JOIN
                almarticulos_det det ON det.articulo = CONCAT(cab.grupoinven, cab.codigo) 
            LEFT JOIN
                productospaa unspsc ON cab.codunspsc = unspsc.codigo
            WHERE
                cab.codigo != ''
                $filtroArticulo
                $filtroUnspsc
                $filtroGrupo
            ORDER BY
                det.id_det DESC
            $limit
        ";
        $row = $this->select_all($sqlArticulo);

        $sqlTotal = "
            SELECT
                COUNT(*) AS total
            FROM
                almarticulos cab
            INNER JOIN
                almarticulos_det det ON det.articulo = CONCAT(cab.grupoinven, cab.codigo) 
            LEFT JOIN
                productospaa unspsc ON cab.codunspsc = unspsc.codigo
            WHERE
                cab.codigo != ''
                $filtroArticulo
                $filtroUnspsc
                $filtroGrupo
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros / $limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }
        $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);

        return ["data" => $row, "start_page" => $paginaInicial, "limit_page" => $limitePaginas, "total_pages" => $totalPaginas];
    }

    public function updateArticulo(array $formArticulo)
    {
        $this->unspsc = (int) $formArticulo['unspsc'];
        $this->grupoInventario = (int) $formArticulo['grupo_inventario'];
        $this->consecutivo = (string) $formArticulo['consecutivo'];
        $this->nombreArticulo = (string) replaceChar(strClean("$formArticulo[descripcion]"));
        $this->unidadMedida = (string) $formArticulo['unidad_medida'];
        $this->codigoArticulo = (int) $this->grupoInventario.$this->consecutivo;

        try {
            $this->beginTransaction();

            $sqlArticulo = "UPDATE almarticulos SET nombre = ?, codunspsc = ? WHERE codigo = $this->consecutivo AND grupoinven = $this->grupoInventario";
            $requestId = $this->insert($sqlArticulo, [
                $this->nombreArticulo,
                $this->unspsc
            ]);

            $sqlArticuloDet = "UPDATE almarticulos_det SET unidad = ? WHERE articulo = $this->codigoArticulo";
            $this->insert($sqlArticuloDet, [
                $this->unidadMedida
            ]);

            $this->commit();
            return ["status" => true, "msg" => "", "cod" => $this->codigoArticulo];
        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage()];
        }
    }
}
?>