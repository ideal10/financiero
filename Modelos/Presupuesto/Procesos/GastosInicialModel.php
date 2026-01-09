<?php

class GastosInicialModel extends Mysql {
    private $dependencia;
    private $situacionFondo;
    private $vigenciaGasto;
    private $vigencia;
    private $cuenta;
    private $fuente;
    private $valorPresupuesto;
    private $detalleSectorial;
    private $destinacionEspecifica;
    private $tipoNorma;
    private $numeroNorma;
    private $fechaNorma;
    private $politicaPublica;
    private $idEntidad;

    function __construct(){
        parent::__construct();
    }

    public function getValoresCuentas(array $arrCuentas, string $codigoDependencia, string $situacionFondo, string $codigoVigenciaGasto, string $vigencia) {
        foreach ($arrCuentas as $key => $cuenta) {
            $sql = "
                SELECT
                    SUM(valor) AS valor_total
                FROM
                    ccpetinicialgastosfun
                WHERE
                    cuenta LIKE '$cuenta[codigo]%'
                    AND seccion_presupuestal = '$codigoDependencia'
                    AND vigencia_gasto = '$codigoVigenciaGasto'
                    AND medio_pago = '$situacionFondo'
                    AND vigencia = '$vigencia'
            ";
            $row = $this->select($sql);
            $arrCuentas[$key]['valor_total'] = $row['valor_total'] == null ? 0 : floatval($row['valor_total']);
        }
        return $arrCuentas;
    }

    public function getValorFuenteByCuenta(array $fuentes, string $cuenta, array $parametros) {
        $codigoDependencia = $parametros['codigo_dependencia'];
        $situacionFondo = $parametros['situacion_fondo'];
        $codigoVigenciaGasto = $parametros['codigo_vigencia_gasto'];
        $vigencia = $parametros['vigencia'];

        foreach ($fuentes as $key => $fuente) {
            $sql = "
                SELECT
                    valor
                FROM
                    ccpetinicialgastosfun
                WHERE
                    cuenta = '$cuenta'
                    AND fuente = '$fuente[codigo]'
                    AND seccion_presupuestal = '$codigoDependencia'
                    AND vigencia_gasto = '$codigoVigenciaGasto'
                    AND medio_pago = '$situacionFondo'
                    AND vigencia = '$vigencia'
            ";
            $row = $this->select($sql);

            $valorFuente = $row['valor'] == null ? 0 : floatval($row['valor']);
            $detalleSectorial = $row['detalle_sectorial'] == null ? 0 : $row['detalle_sectorial'];

            $fuentes[$key]['valor_fuente'] = $valorFuente;
            $fuentes[$key]['detalle_sectorial'] = $detalleSectorial;
        }

        return $fuentes;
    }

    public function inserGastosInicial (array $data) {
        $this->cuenta = $data['cuenta'];
        $this->fuente = $data['fuente'];
        $this->dependencia = $data['dependencia'];
        $this->vigenciaGasto = $data['vigencia_gasto'];
        $this->vigencia = $data['vigencia'];
        $this->situacionFondo = $data['situacion_fondo'];
        $this->valorPresupuesto = $data['valor_presupuesto'];

        $sqlDelete = "
            DELETE FROM 
                ccpetinicialgastosfun 
            WHERE 
                cuenta = '$this->cuenta' 
                AND fuente = '$this->fuente' 
                AND seccion_presupuestal = '$this->dependencia'
                AND vigencia_gasto = '$this->vigenciaGasto'
                AND medio_pago = '$this->situacionFondo'
                AND vigencia = '$this->vigencia'
        ";
        $this->delete($sqlDelete);

        $sql = "
            INSERT INTO 
                ccpetinicialgastosfun (
                    cuenta,
                    fuente,
                    seccion_presupuestal,
                    vigencia_gasto,
                    medio_pago,
                    vigencia,
                    producto_servicio,
                    valor
                )
            VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $request = $this->insert($sql, [
            $this->cuenta,
            $this->fuente,
            $this->dependencia,
            $this->vigenciaGasto,
            $this->situacionFondo,
            $this->vigencia,
            "",
            $this->valorPresupuesto
        ]);
        return $request;
    }
}