<?php

class CargueLecturasModel extends Mysql {
    private $corteActual;
    private $corteProximo;

    public function __construct(){
        parent::__construct();
        $this->corteActual = $this->selectCorteActual();
        $this->corteProximo = $this->corteActual + 1;
    }

    public function selectCorteActual() {
        $sql = "SELECT numero_corte FROM srvcortes WHERE estado = 'S'";
        $row = $this->select($sql);
        $corteActual = $row['numero_corte'] == null ? 0 : $row['numero_corte'];
        return $corteActual;
    }

    public function selectUsuariosRuta($rutaId) {
        $sqlUsuarios = "
            SELECT DISTINCT
                cliente.id,
                cliente.cod_usuario,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE razonsocial END AS nombre,
                direccion.direccion,
                cliente.codigo_ruta
            FROM
                srvclientes cliente
            INNER JOIN
                terceros tercero
            ON
                cliente.id_tercero = tercero.id_tercero
            INNER JOIN
                srvdireccion_cliente direccion
            ON
                cliente.id = direccion.id_cliente
            WHERE
                cliente.id_ruta = $rutaId
                AND cliente.estado = 'S'
            ORDER BY
                CAST(cliente.codigo_ruta AS UNSIGNED) ASC,
                cliente.id ASC

        ";
        $rowUsuarios = $this->select_all($sqlUsuarios);
    
        $arrDatos = [];

        foreach ($rowUsuarios as &$usuario) {
            $sqlServiciosCliente = "SELECT id_medidor, id_servicio FROM srvasignacion_servicio WHERE id_clientes = $usuario[id] AND (id_servicio LIKE '1' OR id_servicio LIKE '2') AND consumo = 'S' AND estado = 'S'";
            $rowServiciosCliente = $this->select($sqlServiciosCliente);

            if ($rowServiciosCliente['id_servicio'] != '') {
                $usuario['nombre'] = preg_replace("/\s+/", " ", trim($usuario['nombre']));

                $sqlLecturaAnt = "
                    SELECT
                        lectura_medidor,
                        consumo
                    FROM
                        srvlectura
                    WHERE
                        corte = $this->corteActual
                        AND id_cliente = $usuario[id]
                        AND id_servicio = 1
                        AND estado = 'S'
                ";
                $rowLecturaAnt = $this->select($sqlLecturaAnt);
                
                $lecturaAnterior = $rowLecturaAnt['lectura_medidor'] == NULL ? 0 : $rowLecturaAnt['lectura_medidor'];
                $consumoAnterior = $rowLecturaAnt['consumo'] == NULL ? 0 : $rowLecturaAnt['consumo'];

                $sqlLecturaAct = "
                    SELECT
                        lectura_medidor,
                        consumo
                    FROM
                        srvlectura
                    WHERE
                        corte = $this->corteProximo
                        AND id_cliente = $usuario[id]
                        AND id_servicio = 1
                        AND estado = 'S'
                ";
                $rowLecturaAct = $this->select($sqlLecturaAct);
                $lecturaActual = $rowLecturaAct['lectura_medidor'] == NULL ? 0 : $rowLecturaAct['lectura_medidor'];
                $consumoActual = $rowLecturaAct['consumo'] == NULL ? 0 : $rowLecturaAct['consumo'];

                $arrDatos[] = [
                    "id" => $usuario["id"],
                    "cod_usuario" => $usuario["cod_usuario"],
                    "nombre" => $usuario["nombre"],
                    "direccion" => $usuario["direccion"],
                    "codigo_ruta" => $usuario["codigo_ruta"],
                    "numero_medidor" => $rowServiciosCliente["id_medidor"],
                    "lectura_anterior" => $lecturaAnterior,
                    "consumo_anterior" => $consumoAnterior,
                    "lectura_actual" => $lecturaActual,
                    "consumo_actual" => $consumoActual
                ];
            }
        }

        return $arrDatos;
    }

    public function insertLecturas(array $arrData) {
        $insertLectura = "
            INSERT INTO srvlectura (
                corte,
                id_cliente,
                id_servicio,
                lectura_medidor,
                consumo,
                estado
            ) VALUES (
                ?, ?, ?, ?, ?, ?
            )
        ";

        foreach ($arrData as $item) {
            /* Elimina lectura previamente guardada si existe */
            $deleteLectura = "DELETE FROM srvlectura WHERE corte = $this->corteProximo AND id_cliente = $item[id]";
            $this->delete($deleteLectura);

            /* valores acueducto */
            $valuesAc = [
                $this->corteProximo,
                $item['id'],
                1,
                $item['lectura_actual'],
                $item['consumo_actual'],
                "S"
            ];
            /* valores alcantarillado */
            $valuesAlc = [
                $this->corteProximo,
                $item['id'],
                2,
                $item['lectura_actual'],
                $item['consumo_actual'],
                "S"
            ];

            $this->insert($insertLectura, $valuesAc);
            $this->insert($insertLectura, $valuesAlc);
        }

        return $this->corteProximo;
    }

    public function getUsuarioId($codigoUsuario) {
        $sqlUsuario = "
            SELECT
                id
            FROM
                srvclientes
            WHERE
                cod_usuario = '$codigoUsuario'
        ";
        $rowUsuario = $this->select($sqlUsuario);
        return $rowUsuario['id'];
    }

    public function getLecturaAnterior($usuarioId) {
        $sqlLecturaAnt = "
            SELECT
                lectura_medidor
            FROM
                srvlectura
            WHERE
                corte = $this->corteActual
                AND id_cliente = $usuarioId
                AND id_servicio = 1
                AND estado = 'S'
        ";
        $rowLecturaAnt = $this->select($sqlLecturaAnt);
        $lecturaAnterior = $rowLecturaAnt['lectura_medidor'] == NULL ? 0 : $rowLecturaAnt['lectura_medidor'];
        return $lecturaAnterior;
    }

    public function getLecturasPorRuta(int $periodoId, int $rutaId) {
        $searchRuta = "";

        if ($rutaId != "-1") {
            $searchRuta = " AND cliente.id_ruta = $rutaId";
        }

        $sqlLecturas = "
            SELECT
                cliente.id,
                cliente.cod_usuario,
                CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE razonsocial END AS nombre,
                ruta.nombre AS nombre_ruta,
                cliente.codigo_ruta AS secuencia_ruta,
                lectura.lectura_medidor AS lectura_actual,
                lectura.consumo AS consumo_actual
            FROM
                srvlectura lectura
            INNER JOIN
                srvclientes cliente
            ON
                lectura.id_cliente = cliente.id
            INNER JOIN
                terceros tercero
            ON
                cliente.id_tercero = tercero.id_tercero
            INNER JOIN
                srvrutas ruta
            ON
                cliente.id_ruta = ruta.id
            WHERE
                lectura.corte = $periodoId
                AND lectura.id_servicio = 1
                $searchRuta
            ORDER BY 
                cliente.id_ruta ASC,
                CAST(cliente.codigo_ruta AS UNSIGNED) ASC,
                cliente.id ASC
        ";
        $rowLecturas = $this->select_all($sqlLecturas);
        
        foreach ($rowLecturas as $key => $lectura) {
            $lectura[$key]['nombre'] = preg_replace("/\s+/", " ", trim($lectura['nombre']));
            $sqlLecturaAnt = "
                SELECT
                    lectura_medidor
                FROM
                    srvlectura
                WHERE
                    corte = $periodoId - 1
                    AND id_cliente = $lectura[id]
                    AND id_servicio = 1
                    AND estado = 'S'
            ";
            $rowLecturaAnt = $this->select($sqlLecturaAnt);
            
            $lecturaAnterior = $rowLecturaAnt['lectura_medidor'] == NULL ? 0 : $rowLecturaAnt['lectura_medidor'];

            $rowLecturas[$key]['lectura_anterior'] = $lecturaAnterior;
        }

        return $rowLecturas;
    }
}