
<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE TRASLADOS BANCOS' WHERE nombre = 'TRASLADO BANCARIO'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE NOTAS DB Y CR BANCOS' WHERE nombre = 'NOTAS BANCARIAS'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE EGRESOS CCPET' WHERE nombre = 'COMPROBANTE DE EGRESOS CCPET'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE RECIBOS DE CAJA' WHERE nombre = 'COMPROBANTE DE INGRESOS CCPET'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE APROBACIÓN DE NOMINA' WHERE nombre = 'RECONOCIMIENTO DE NOMINA'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE CONSIGNACIONES' WHERE nombre = 'CONSIGNACIONES'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE RECAUDO TRANSFERENCIAS' WHERE nombre = 'RECAUDO TRANSFERENCIAS'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE LIQUIDACIÓN INDUSTRIA Y COMERCIO' WHERE nombre = 'RECONOCIMIENTO ICA'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE LIQUIDACIÓN OTROS TRIBUTOS' WHERE nombre = 'RECONOCIMIENTO OTROS INGRESOS'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE LIQUIDACIÓN PREDIAL' WHERE nombre = 'RECONOCIMIENTO PREDIAL'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE PAGO RECAUDO TERCEROS' WHERE nombre = 'PAGO RECAUDO DE TERCEROS'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE CIERRE DIARIO' WHERE nombre = 'COMPROBANTE DE CIERRE'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE EGRESO NO PRESUPUESTAL' WHERE nombre = 'OTROS EGRESOS'",[]);
        $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE PAGO NOMINA' WHERE nombre = 'COMPROBANTE DE EGRESO NOMINA'",[]);
    }
        
    public function down(){
        
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'TRASLADO BANCARIO' WHERE nombre = 'COMPROBANTE TRASLADOS BANCOS'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'NOTAS BANCARIAS' WHERE nombre = 'COMPROBANTE NOTAS DB Y CR BANCOS'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE DE EGRESOS CCPET' WHERE nombre = 'COMPROBANTE EGRESOS CCPET'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE DE INGRESOS CCPET' WHERE nombre = 'COMPROBANTE RECIBOS DE CAJA'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'RECONOCIMIENTO DE NOMINA' WHERE nombre = 'COMPROBANTE APROBACIÓN DE NOMINA'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'CONSIGNACIONES' WHERE nombre = 'COMPROBANTE CONSIGNACIONES'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'RECAUDO TRANSFERENCIAS' WHERE nombre = 'COMPROBANTE RECAUDO TRANSFERENCIAS'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'RECONOCIMIENTO ICA' WHERE nombre = 'COMPROBANTE LIQUIDACIÓN INDUSTRIA Y COMERCIO'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'RECONOCIMIENTO OTROS INGRESOS' WHERE nombre = 'COMPROBANTE LIQUIDACIÓN OTROS TRIBUTOS'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'RECONOCIMIENTO PREDIAL' WHERE nombre = 'COMPROBANTE LIQUIDACIÓN PREDIAL'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'PAGO RECAUDO DE TERCEROS' WHERE nombre = 'COMPROBANTE PAGO RECAUDO TERCEROS'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE DE CIERRE' WHERE nombre = 'COMPROBANTE CIERRE DIARIO'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'OTROS EGRESOS' WHERE nombre = 'COMPROBANTE EGRESO NO PRESUPUESTAL'",[]);
            $this->con->update("UPDATE tipo_comprobante SET nombre = 'COMPROBANTE DE EGRESO NOMINA' WHERE nombre = 'COMPROBANTE PAGO NOMINA'",[]);
    }
};
?>