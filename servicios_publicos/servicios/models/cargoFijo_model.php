<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    
    class serviciosModel extends Mysql {

        public function servicios() {
            $sql = "SELECT id as servicioId, nombre FROM srvservicios WHERE estado = 'S'";
            $servicios = $this->select_all($sql);
            return $servicios;
        }

        /**
         * Obtiene todas las ubicaciones activas desde la base de datos.
         *
         * Esta función realiza una consulta a la tabla `srv_ubicacion` para recuperar
         * todas las ubicaciones cuyo estado sea 'S' (activo). 
         * Devuelve un arreglo asociativo con los campos:
         * - `id`: Identificador de la ubicación (`id_ubicacion`).
         * - `nombre`: Nombre de la ubicación (`nombre_ubicacion`).
         *
         * @return array Retorna un arreglo de ubicaciones activas con sus respectivos id y nombre.
         */
        public function selectAllUbicaciones() {
            $sqlUbicacion = "
                SELECT
                    id_ubicacion AS id,
                    nombre_ubicacion AS nombre
                FROM
                    srv_ubicacion
                WHERE
                    estado = 'S'
            ";
            $resultUbicaciones = $this->select_all($sqlUbicacion);
            return $resultUbicaciones;
        }

        public function validaCrearTarifas(int $version, int $servicioId, int $ubicacionId) {
            $request = false;
            $sql = "SELECT COUNT(*) as valor FROM srvcargo_fijo WHERE version = $version AND id_servicio = $servicioId AND zona_uso = $ubicacionId AND estado = 'S'";
            $valCantidad = $this->select($sql);
            $validacion = intval($valCantidad["valor"]);
            if ($validacion == 0) {
                $request = true;
            }
            
            return $request;
        }

        public function clasesDeUso() {
            $sql = "SELECT id_clase as claseId, nombre_clase FROM srv_clases WHERE estado = 'S' ORDER BY id_clase";
            $clases = $this->select_all($sql);

            foreach ($clases as $key => $clase) {
                $clases[$key]["valor"] = 0;
                $clases[$key]["subsidio"] = 0;
                $clases[$key]["contribucion"] = 0;
            }

            return $clases;
        }

        public function buscarTarifas(int $codigoVersion, int $servicioId, int $ubicacionId) {
            $sql = "SELECT SC.id_clase as claseId, 
            SC.nombre_clase,
            CF.costo_unidad as valor,
            CF.subsidio,
            CF.contribucion
            FROM srv_clases as SC
            INNER JOIN srvcargo_fijo as CF ON SC.id_clase = CF.id_estrato
            WHERE CF.version = $codigoVersion AND CF.id_servicio = $servicioId AND CF.zona_uso = $ubicacionId AND CF.estado = 'S'
            ORDER BY SC.id_clase";
            $tarifas = $this->select_all($sql);

            return $tarifas;
        }

        public function insertaCargoFijos(int $codigoVersion, int $servicioId, int $ubicacionId, array $datos) {
            $sqlUpdate = "UPDATE srvcargo_fijo SET estado = ? WHERE version = $codigoVersion AND id_servicio = $servicioId AND zona_uso = $ubicacionId AND estado = 'S'";
            $this->update($sqlUpdate, ['N']);

            foreach ($datos as $dato) {
                if ($dato["subsidio"] )
                $sql = "INSERT INTO srvcargo_fijo (id_servicio, id_estrato, zona_uso, costo_unidad, subsidio, contribucion, estado, version) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $values = [
                    $servicioId,
                    $dato["claseId"],
                    $ubicacionId,
                    round($dato["valor"], 2),
                    intval($dato["subsidio"]),
                    intval($dato["contribucion"]),
                    'S',
                    $codigoVersion
                ];

                $request = $this->insert($sql, $values);

                if ($request == 0) {
                    $sqlDelete = "DELETE FROM srvcargo_fijo WHERE version = $codigoVersion AND id_servicio = $servicioId AND estado = 'S'";
                    $this->delete($sqlDelete);
                    break;
                }
            }

            return $request;
        }
        
        public function versiones() {
            $sql = "SELECT DISTINCT version as versionId FROM srvcargo_fijo WHERE estado = 'S'";
            $versiones = $this->select_all($sql);

            return $versiones;
        }
    }
?>