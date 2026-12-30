<?php

class EntradaNoContableModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getAllRps($vigencia) {
        $sql_rps = "SELECT idrp, SUM(valor) AS valor FROM ccpetdc_detalle WHERE vigencia = '$vigencia' AND destino_compra = '00' GROUP BY idrp ORDER BY idrp DESC";
        $row_rps = $this->select_all($sql_rps);
        
        foreach ($row_rps as $key => $rp) {
            $sql_objeto = "SELECT detalle, idcdp FROM ccpetrp WHERE vigencia = $vigencia AND consvigencia = $rp[idrp]";
            $row_objeto = $this->select($sql_objeto);

            $sql_contrato = "SELECT secop_url FROM ccp_registro_contrato WHERE vigencia = $vigencia AND cdp = $row_objeto[idcdp] AND estado != 'N'";
            $row_contrato = $this->select($sql_contrato);

            $row_rps[$key]["objeto"] = $row_objeto["detalle"];
            $row_rps[$key]["codigo_cdp"] = $row_objeto["idcdp"];
            $row_rps[$key]["valor"] = round($rp["valor"], 2); 
            $row_rps[$key]["saldo"] = $rp["valor"] - $this->calculaSaldoRp($vigencia, $rp["idrp"]);
            $row_rps[$key]["url_secop"] = $row_contrato["secop_url"];

        }

        $row_rps = array_filter($row_rps, fn($rp) => $rp["saldo"] != 0);

        $row_rps = array_values($row_rps); // Reinicia los índices
        
        return $row_rps;
    }

    public function calculaSaldoRp($vigencia, $rp, $excludeId = 0) {
        $whereExclude = "";
        if ($excludeId > 0) {
            $whereExclude = " AND id != $excludeId";
        }
        $sql_alm = "SELECT IFNULL(SUM(valor_total), 0) AS valor_total FROM alm_registro_no_contable WHERE rp = $rp AND vig_rp = '$vigencia' AND tipo_mov = 1 AND estado = 'S' $whereExclude";
        $row_alm = $this->select($sql_alm);
        return round((float) ($row_alm["valor_total"] ?? 0), 2);
    }

    public function getSaldoDisponibleRp($vigencia, $rp, $excludeId = 0) {
        $sql_val = "SELECT SUM(valor) AS valor FROM ccpetdc_detalle WHERE vigencia = '$vigencia' AND idrp = '$rp' AND destino_compra = '00'";
        $row_val = $this->select($sql_val);
        $valor_rp = round((float) ($row_val["valor"] ?? 0), 2);

        if ($valor_rp <= 0) {
            $sql_rp = "SELECT valor FROM ccpetrp WHERE vigencia = '$vigencia' AND consvigencia = '$rp'";
            $row_rp = $this->select($sql_rp);
            $valor_rp = round((float) ($row_rp["valor"] ?? 0), 2);
        }

        $totalEntradas = $this->calculaSaldoRp($vigencia, $rp, $excludeId);
        $saldoDisponible = round($valor_rp - $totalEntradas, 2);
        return max(0, $saldoDisponible);
    }

    public function getAllBodegas() {
        $sql_bodegas = "SELECT id_cc AS id, nombre FROM almbodegas WHERE estado = 'S'";
        $row_bodegas = $this->select_all($sql_bodegas);
        return $row_bodegas;
    }

    public function getAllArticulos($txt_search, $pagina_actual, $limite_pagina) {
        $limit = $search = $inicio = "";

        $inicio = ($pagina_actual - 1) * $limite_pagina;

        if ($limite_pagina != "") {
            $limit = "LIMIT $inicio, $limite_pagina";
        }

        if ($txt_search != "") {
            $search = "AND CONCAT(grupoinven, codigo) LIKE '$txt_search%' OR nombre LIKE '%$txt_search%'";
        }

        $sql_articulos = "SELECT CONCAT(grupoinven, codigo) AS cod_articulo, nombre FROM almarticulos WHERE estado = 'S' $search $limit";
        $row_articulos = $this->select_all($sql_articulos);

        foreach ($row_articulos as $key => $articulo) {
            $sql_unidad = "SELECT unidad FROM almarticulos_det WHERE articulo = $articulo[cod_articulo]";
            $row_unidad = $this->select($sql_unidad);
            $row_articulos[$key]["unidad"] = $row_unidad["unidad"];
            $lower_name = mb_strtolower($articulo["nombre"], 'UTF-8');
            $name = ucfirst($lower_name);
            $row_articulos[$key]["nombre"] = $name;
        }

        $sql_total = "SELECT COUNT(*) AS total_row FROM almarticulos WHERE estado = 'S' $search";
        $total_registros = $this->select($sql_total)["total_row"];
        $totalPages = intval($total_registros > 0 && (float) $limite_pagina != 0 ? ceil($total_registros/$limite_pagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return ["data"=>$row_articulos,"total"=>$totalPages];
    }

    public function getConsecKardex($tipo_mov) {
        $sql = "SELECT IFNULL(MAX(consecutivo), 0) + 1 AS consecutivo FROM alm_registro_no_contable WHERE tipo_mov = $tipo_mov";
        return $this->select($sql)["consecutivo"];
    }

    public function saveRegistroNoContable($form) {
        $sql = "INSERT INTO alm_registro_no_contable (tipo_mov, consecutivo, fecha, rp, vig_rp, valor_total, observaciones, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $data = [
            1,
            $form["consecutivo"],
            $form["fecha"],
            $form["rp"],
            $form["vig_rp"],
            $form["valor_total"],
            $form["observaciones"],
            "S"
        ];

        $id = $this->insert($sql, $data);
        return $id;
    }

    public function saveRegistroNoContableDet($id, $formulario) {
        $inserciones_exitosas = 0;
        $sql = "INSERT INTO alm_registro_no_contable_det (registro_id, cod_articulo, bodega, marca, modelo, serie, cantidad_entrada, valor_unitario, valor_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        foreach ($formulario as $form) {
            $data = [
                $id,
                $form["cod_articulo"],
                $form["bodega"],
                $form["marca"],
                $form["modelo"],
                $form["serie"],
                $form["cantidad_entrada"],
                $form["valor_unitario"],
                $form["valor_total"]
            ];
            
            if ($this->insert($sql, $data)) {   
                $inserciones_exitosas++;
            }
        }

        if ($inserciones_exitosas === count(is_countable($formulario) ? $formulario : (array) $formulario)) {
            return true;
        } else {
            $sql_cab = "DELETE FROM alm_registro_no_contable WHERE id = $id";
            $sql_det = "DELETE FROM alm_registro_no_contable_det WHERE registro_id = $id";
            $this->delete($sql_cab);
            $this->delete($sql_det);
            return false;
        }
    }

    public function getConsecutivoMovimiento(int $id) {
        $sql = "SELECT consecutivo FROM alm_registro_no_contable WHERE id = $id";
        $row = $this->select($sql);
        return $row["consecutivo"];
    }

    public function getRegistroNoContableById(int $id) {
        $sql = "SELECT id, consecutivo, fecha, rp, vig_rp, valor_total, observaciones, estado FROM alm_registro_no_contable WHERE id = $id";
        return $this->select($sql);
    }

    public function updateRegistroNoContableCab(array $form) {
        $sql = "UPDATE alm_registro_no_contable 
                SET fecha = ?, rp = ?, vig_rp = ?, valor_total = ?, observaciones = ? 
                WHERE id = ?";
        $data = [
            $form["fecha"],
            $form["rp"],
            $form["vig_rp"],
            $form["valor_total"],
            $form["observaciones"],
            $form["id"]
        ];
        return $this->update($sql, $data);
    }

    public function deleteRegistroNoContableDet(int $registroId) {
        $sql = "DELETE FROM alm_registro_no_contable_det WHERE registro_id = ?";
        return $this->delete($sql, [$registroId]);
    }

    public function insertRegistroNoContableDet(int $registroId, array $items) {
        $sql = "INSERT INTO alm_registro_no_contable_det (registro_id, cod_articulo, bodega, marca, modelo, serie, cantidad_entrada, valor_unitario, valor_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        foreach ($items as $item) {
            $data = [
                $registroId,
                $item["cod_articulo"],
                $item["bodega"],
                $item["marca"],
                $item["modelo"],
                $item["serie"],
                $item["cantidad_entrada"],
                $item["valor_unitario"],
                $item["valor_total"]
            ];
            
            $res = $this->insert($sql, $data);
            if (!$res) {
                return false;
            }
        }
        return true;
    }

    public function updateRegistroNoContableCompleto(array $form, array $items) {
        try {
            $this->beginTransaction();

            // 1. Actualizar cabecera y RP
            $resCab = $this->updateRegistroNoContableCab($form);
            if (!$resCab) {
                $this->rollBack();
                return ['status' => false, 'msg' => 'Error al actualizar la cabecera del registro.'];
            }

            // 2. Eliminar detalles existentes asociados al registro
            $resDel = $this->deleteRegistroNoContableDet((int)$form["id"]);
            if (!$resDel) {
                $this->rollBack();
                return ['status' => false, 'msg' => 'Error al eliminar los detalles anteriores.'];
            }

            // 3. Insertar nuevamente los items de arrDetalle
            $resDet = $this->insertRegistroNoContableDet((int)$form["id"], $items);
            if (!$resDet) {
                $this->rollBack();
                return ['status' => false, 'msg' => 'Error al registrar los nuevos detalles.'];
            }

            $this->commit();
            return ['status' => true, 'msg' => 'Registro actualizado correctamente.'];
        } catch (Exception $e) {
            $this->rollBack();
            return ['status' => false, 'msg' => 'Excepción durante la actualización: ' . $e->getMessage()];
        }
    }

    public function getNombreArticulo(string $cod_articulo) {
        $codEscaped = addslashes($cod_articulo);
        $sql = "SELECT nombre FROM almarticulos WHERE CONCAT(grupoinven, codigo) = '$codEscaped'";
        $row = $this->select($sql);
        return !empty($row["nombre"]) ? ucfirst(mb_strtolower($row["nombre"], 'UTF-8')) : $cod_articulo;
    }

    public function validarSaldoArticulosActualizacion(int $id, array $items) {
        // 1. Agrupar las nuevas cantidades por código de artículo
        $cantidadesNuevas = [];
        foreach ($items as $item) {
            $cod = (string)($item["cod_articulo"] ?? '');
            if ($cod === '') {
                continue;
            }
            $cant = (float)($item["cantidad_entrada"] ?? 0);
            $cantidadesNuevas[$cod] ??= 0;
            $cantidadesNuevas[$cod] += $cant;
        }

        // 2. Obtener los artículos que actualmente existen en el registro
        $sqlExistentes = "SELECT DISTINCT cod_articulo FROM alm_registro_no_contable_det WHERE registro_id = $id";
        $articulosExistentes = $this->select_all($sqlExistentes);
        $codigosExistentes = !empty($articulosExistentes) ? array_column($articulosExistentes, 'cod_articulo') : [];

        // 3. Unir todos los códigos a evaluar (los que vienen en items + los que existían previamente)
        $todosArticulos = array_unique(array_merge(array_keys($cantidadesNuevas), $codigosExistentes));

        foreach ($todosArticulos as $cod_articulo) {
            $estaEnItems = array_key_exists((string) $cod_articulo, $cantidadesNuevas);
            $nueva_entrada = $estaEnItems ? (float)$cantidadesNuevas[$cod_articulo] : 0.0;
            $nombreArticulo = $this->getNombreArticulo($cod_articulo);

            // Si el artículo está en el listado a guardar pero con cantidad <= 0
            if ($estaEnItems && $nueva_entrada <= 0) {
                return [
                    'status' => false,
                    'msg' => "La cantidad ingresada para el artículo '{$nombreArticulo}' ({$cod_articulo}) debe ser mayor a 0."
                ];
            }

            // Consultar total de entradas de otros registros activos y total de salidas activas
            $codEscaped = addslashes($cod_articulo);
            $sqlStock = "SELECT 
                IFNULL(SUM(CASE WHEN det.registro_id != $id THEN det.cantidad_entrada ELSE 0 END), 0) AS total_entrada_otros,
                IFNULL(SUM(det.cantidad_salida), 0) AS total_salida
            FROM alm_registro_no_contable_det AS det
            JOIN alm_registro_no_contable AS cab ON det.registro_id = cab.id
            WHERE det.cod_articulo = '$codEscaped' AND cab.estado = 'S'";

            $stockRow = $this->select($sqlStock);
            $total_entrada_otros = (float)($stockRow["total_entrada_otros"] ?? 0);
            $total_salidas = (float)($stockRow["total_salida"] ?? 0);

            // Fórmula requerida: Saldo final = Total de entradas - Total de salidas
            $total_entradas = round($total_entrada_otros + $nueva_entrada, 4);
            $saldo_final = round($total_entradas - $total_salidas, 4);

            if ($estaEnItems) {
                // Validación para artículos en el listado de actualización
                if ($saldo_final < 0) {
                    return [
                        'status' => false,
                        'msg' => "El artículo '{$nombreArticulo}' ({$cod_articulo}) no puede quedar con saldo negativo. Saldo final = Total entradas ({$total_entradas}) - Total salidas ({$total_salidas}) = {$saldo_final}."
                    ];
                }
            } else {
                // Validación para artículos que estaban en la entrada y fueron retirados
                if ($total_salidas > 0 && $saldo_final < 0) {
                    return [
                        'status' => false,
                        'msg' => "No se puede eliminar el artículo '{$nombreArticulo}' ({$cod_articulo}) porque cuenta con salidas registradas ({$total_salidas}) y su saldo final quedaría en {$saldo_final} (saldo negativo)."
                    ];
                }
            }
        }

        return ['status' => true];
    }

    public function getDataView($id) {
        $sql_cab = "SELECT alm.consecutivo, alm.fecha, alm.rp, alm.vig_rp, alm.valor_total, alm.observaciones, alm.estado, rp.detalle as objeto, alm.id, rp.tercero, rp.valor AS valor_rp
        FROM alm_registro_no_contable AS alm
        LEFT JOIN ccpetrp AS rp ON rp.vigencia = alm.vig_rp AND rp.consvigencia = alm.rp
        WHERE alm.id = $id";
        $row_cab = $this->select($sql_cab);

        $row_cab['nombre_tercero'] = getNombreTercero($row_cab["tercero"]);
        
        $vigencia = !empty($row_cab["vig_rp"]) ? $row_cab["vig_rp"] : date('Y', strtotime($row_cab["fecha"])); 

        $sql_objeto = "SELECT idcdp FROM ccpetrp WHERE vigencia = $vigencia AND consvigencia = $row_cab[rp]";
        $row_objeto = $this->select($sql_objeto);

        $sql_contrato = "SELECT secop_url FROM ccp_registro_contrato WHERE vigencia = $vigencia AND cdp = $row_objeto[idcdp] AND estado != 'N'";
        $row_contrato = $this->select($sql_contrato);

        $row_cab["objeto"] = ucfirst(mb_strtolower($row_cab["objeto"], 'UTF-8'));
        $row_cab["url_secop"] = $row_contrato["secop_url"];

        $row_cab["saldo"] = $this->getSaldoDisponibleRp($vigencia, $row_cab["rp"], $id);

        $sql_det = "
            SELECT 
                det.cod_articulo,
                det.cod_articulo AS codigo, 
                det.marca, 
                det.modelo, 
                det.serie, 
                det.cantidad_entrada,
                det.cantidad_entrada AS cantidad, 
                det.valor_unitario,
                det.valor_unitario AS valorUnitario, 
                det.valor_total,
                det.valor_total AS valorSubTotal,
                art.nombre AS nombre_articulo,
                art.nombre AS nombre, 
                art_det.unidad, 
                det.bodega,
                det.bodega AS codigoBodega,
                bod.nombre AS nombre_bodega,
                bod.nombre AS nombreBodega
            FROM 
                alm_registro_no_contable_det AS det
                INNER JOIN almarticulos AS art ON CONCAT(grupoinven, codigo) = det.cod_articulo
                INNER JOIN almarticulos_det AS art_det ON art_det.articulo = det.cod_articulo
                INNER JOIN almbodegas AS bod ON bod.id_cc = det.bodega
            WHERE 
                det.registro_id = $id
        ";  
        $row_det = $this->select_all($sql_det);
        $codigosDet = array_unique(array_filter(array_column($row_det, 'cod_articulo')));
        $stockMap = [];
        if (!empty($codigosDet)) {
            $inCodigos = "'" . implode("','", array_map(addslashes(...), $codigosDet)) . "'";
            $sqlStock = "SELECT 
                det.cod_articulo,
                IFNULL(SUM(CASE WHEN det.registro_id != $id THEN det.cantidad_entrada ELSE 0 END), 0) AS total_entrada_otros,
                IFNULL(SUM(det.cantidad_salida), 0) AS total_salida
            FROM alm_registro_no_contable_det AS det
            JOIN alm_registro_no_contable AS cab ON det.registro_id = cab.id
            WHERE det.cod_articulo IN ($inCodigos) AND cab.estado = 'S'
            GROUP BY det.cod_articulo";
            $stockRows = $this->select_all($sqlStock);
            if (!empty($stockRows)) {
                foreach ($stockRows as $sRow) {
                    $stockMap[$sRow['cod_articulo']] = [
                        'total_entrada_otros' => (float)$sRow['total_entrada_otros'],
                        'total_salida' => (float)$sRow['total_salida']
                    ];
                }
            }
        }

        foreach ($row_det as $key => $det) {    
            $row_det[$key]["nombre"] = ucfirst(mb_strtolower($det["nombre"], 'UTF-8'));
            $row_det[$key]["nombre_articulo"] = $row_det[$key]["nombre"];
            $row_det[$key]["valorUnitarioFormat"] = $det["valorUnitario"];
            $row_det[$key]["total_entrada_otros"] = $stockMap[$det["cod_articulo"]]['total_entrada_otros'] ?? 0;
            $row_det[$key]["total_salida"] = $stockMap[$det["cod_articulo"]]['total_salida'] ?? 0;
        }

        $sql_consecs = "SELECT id FROM alm_registro_no_contable WHERE tipo_mov = 1";
        $row_consecs = $this->select_all($sql_consecs);
        return ["data_cab"=>$row_cab, "data_det" => $row_det, "consecs" => $row_consecs];
    }

    public function getDataSearch(int $pagina_actual, int $limite_pagina, string $fecha_ini, string $fecha_fin, string $txt_search, string $searchEstado, int $searchRp) {
        $limit = $fecha = $search = $inicio = $filtroEstado = $filtroRp = "";

        $inicio = ($pagina_actual - 1) * $limite_pagina;

        if ($limite_pagina != 0) {
            $limit = "LIMIT $inicio, $limite_pagina";
        }

        if ($fecha_ini != "" && $fecha_fin != "") {
            $fecha = "AND alm.fecha BETWEEN '$fecha_ini' AND '$fecha_fin' ";
        }

        if ($txt_search != "") {
            $search = "AND (alm.consecutivo = '$txt_search' OR alm.observaciones LIKE '%$txt_search%')";
        }

        if (!empty($searchEstado)) {
            $filtroEstado = " AND alm.estado LIKE '$searchEstado'";
        }

        if (!empty($searchRp)) {
            $filtroRp = " AND alm.rp = $searchRp";
        }

        $sql_cab = "SELECT alm.consecutivo, alm.fecha, alm.rp, alm.vig_rp, alm.valor_total, alm.observaciones, alm.estado, rp.detalle as objeto, alm.id
        FROM alm_registro_no_contable AS alm
        LEFT JOIN ccpetrp AS rp ON rp.vigencia = alm.vig_rp AND rp.consvigencia = alm.rp
        WHERE alm.tipo_mov = 1 $fecha $search $filtroEstado $filtroRp
        ORDER BY alm.id DESC $limit";
        $row_cab = $this->select_all($sql_cab);

        foreach ($row_cab as $key => $cab) {
            $row_cab[$key]["objeto"] = ucfirst(mb_strtolower($cab["objeto"], 'UTF-8'));
        }
        
        $sql_total = "SELECT COUNT(*) AS total_row
        FROM alm_registro_no_contable AS alm
        LEFT JOIN ccpetrp AS rp ON rp.vigencia = alm.vig_rp AND rp.consvigencia = alm.rp
        WHERE alm.tipo_mov = 1 $fecha $search $filtroEstado $filtroRp";
        $total_registros = $this->select($sql_total)["total_row"];
        $totalPages = intval($total_registros > 0 && (float) $limite_pagina != 0 ? ceil($total_registros/$limite_pagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return ["data"=>$row_cab,"total"=>$totalPages];
    }

    public function validaAnular($id) {
        $sql_det = "SELECT cod_articulo FROM alm_registro_no_contable_det WHERE registro_id = $id";
        $row_det = $this->select_all($sql_det);
        foreach ($row_det as $key => $det) {
            $sql_total = "SELECT SUM(det.cantidad_entrada) AS total_entrada, SUM(det.cantidad_salida) AS total_salida 
            FROM alm_registro_no_contable_det AS det
            JOIN alm_registro_no_contable AS cab
            ON det.registro_id = cab.id
            WHERE det.registro_id != $id AND det.cod_articulo = '$det[cod_articulo]' AND cab.estado = 'S'";
            $row_total = $this->select($sql_total);

            $total_saldo = $row_total["total_entrada"] - $row_total["total_salida"];
            if ($total_saldo < 0) {
                return false;
            }
        }

        return true;
    }

    public function anularRegistroNoContable($id) {
        $sql = "UPDATE alm_registro_no_contable SET estado = ? WHERE id = $id";
        $this->update($sql, ["N"]);
        return true;
    }

    public function getArticulosRegistroContrato($vigencia, $codigoCdp, $codigoRp) {
        $codigoCdp = (int)$codigoCdp;
        $codigoRp = (int)$codigoRp;

        $sql = "
            SELECT
                codigo,
                ingresa_almacen
            FROM    
                ccp_registro_contrato
            WHERE
                vigencia = '$vigencia'
                AND cdp = $codigoCdp
        ";

        $result = $this->select($sql);

        if (!$result || $result['ingresa_almacen'] !== 'S') {
            return false;
        }

        $codigoRegistroContrato = (int)$result['codigo'];

        $sql = "
            SELECT
                cod_articulo,
                descripcion,
                unidad,
                cantidad,
                valor_unitario,
                valor_total
            FROM
                ccp_registro_contrato_det
            WHERE
                codigo = $codigoRegistroContrato
                AND vigencia = '$vigencia'
                AND LENGTH(cod_articulo) = 9
        ";

        $rows = $this->select_all($sql);

        if (empty($rows)) {
            return [];
        }

        $articulos = [];

        $sqlArticulosIngresados = "
            SELECT
                det.cod_articulo,
                SUM(det.cantidad_entrada) AS cantidad_entrada
            FROM
                alm_registro_no_contable cab
            JOIN
                alm_registro_no_contable_det det
                ON cab.id = det.registro_id
            WHERE
                cab.tipo_mov = 1
                AND cab.rp = $codigoRp
                AND cab.vig_rp = $vigencia
                AND cab.estado = 'S'
            GROUP BY
                det.cod_articulo
        ";
        $rowArticulosIngresados = $this->select_all($sqlArticulosIngresados);

        $cantidadesIngresadas = [];
        foreach ($rowArticulosIngresados as $articuloIngresado) {
            $cantidadesIngresadas[$articuloIngresado['cod_articulo']] = (float)$articuloIngresado['cantidad_entrada'];
        }

        foreach ($rows as $item) {
            $cantidadIngresada = $cantidadesIngresadas[$item['cod_articulo']] ?? 0;
            $cantidadPendiente = (float)$item['cantidad'] - $cantidadIngresada;

            if ($cantidadPendiente <= 0) {
                continue;
            }

            $nombre = ucfirst(mb_strtolower($item['descripcion'], 'UTF-8'));

            $articulos[] = [
                "codigo"        => $item['cod_articulo'],
                "nombre"        => $nombre,
                "unidad"        => $item['unidad'],
                "marca"         => "",
                "modelo"        => "",
                "serie"         => "",
                "codigoBodega"  => "01",
                "nombreBodega"  => "BODEGA GENERAL",
                "cantidad"      => $cantidadPendiente,
                "valorUnitario" => $item['valor_unitario'],
                "valorSubTotal" => $cantidadPendiente * (float)$item['valor_unitario']
            ];
        }

        return $articulos;
    }

}
