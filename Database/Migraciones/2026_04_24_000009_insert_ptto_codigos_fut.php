<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $codigos = [
            [
                "codigo"=>"A.3.10.1",
                "nombre"=>"ACUEDUCTO-CAPTACIÓN",
            ],
            [
                "codigo"=>"A.3.10.2",
                "nombre"=>"ACUEDUCTO-ADUCCIÓN",
            ],
            [
                "codigo"=>"A.3.10.3",
                "nombre"=>"ACUEDUCTO-ALMACENAMIENTO",
            ],
            [
                "codigo"=>"A.3.10.4",
                "nombre"=>"ACUEDUCTO-TRATAMIENTO",
            ],
            [
                "codigo"=>"A.3.10.5",
                "nombre"=>"ACUEDUCTO-CONDUCCIÓN",
            ],
            [
                "codigo"=>"A.3.10.6",
                "nombre"=>"ACUEDUCTO-MACROMEDICIÓN",
            ],
            [
                "codigo"=>"A.3.10.7",
                "nombre"=>"ACUEDUCTO-DISTRIBUCIÓN",
            ],
            [
                "codigo"=>"A.3.10.8",
                "nombre"=>"ACUEDUCTO-MICROMEDICIÓN",
            ],
            [
                "codigo"=>"A.3.10.9",
                "nombre"=>"ACUEDUCTO-INDICE DE AGUA NO CONTABILIZADA",
            ],
            [
                "codigo"=>"A.3.10.10",
                "nombre"=>"ACUEDUCTO-PREINVERSIONES, ESTUDIOS",
            ],
            [
                "codigo"=>"A.3.10.11",
                "nombre"=>"ACUEDUCTO-INTERVENTORÍA",
            ],
            [
                "codigo"=>"A.3.10.12",
                "nombre"=>"ACUEDUCTO-FORMULACIÓN, IMPLEMENTACIÓN Y ACCIONES DE FORTALECIMIENTO PARA LA ADMINISTRACIÓN Y OPERACIÓN DE LOS SERVICIOS.",
            ],
            [
                "codigo"=>"A.3.10.13",
                "nombre"=>"ACUEDUCTO-SUBSIDIOS",
            ],
            [
                "codigo"=>"A.3.11.1",
                "nombre"=>"ALCANTARILLADO-RECOLECCIÓN",
            ],
            [
                "codigo"=>"A.3.11.2",
                "nombre"=>"ALCANTARILLADO-TRANSPORTE",
            ],
            [
                "codigo"=>"A.3.11.3",
                "nombre"=>"ALCANTARILLADO-TRATAMIENTO",
            ],
            [
                "codigo"=>"A.3.11.4",
                "nombre"=>"ALCANTARILLADO-DESCARGA",
            ],
            [
                "codigo"=>"A.3.11.5",
                "nombre"=>"ALCANTARILLADO-PREINVERSIONES, ESTUDIOS",
            ],
            [
                "codigo"=>"A.3.11.6",
                "nombre"=>"ALCANTARILLADO-INTERVENTORÍA",
            ],
            [
                "codigo"=>"A.3.11.7",
                "nombre"=>"ALCANTARILLADO-FORTALECIMIENTO INSTITUCIONAL",
            ],
            [
                "codigo"=>"A.3.11.8",
                "nombre"=>"ALCANTARILLADO-SUBSIDIOS",
            ],
            [
                "codigo"=>"A.3.12.1",
                "nombre"=>"ASEO-PROYECTO DE TRATAMIENTO Y APROVECHAMIENTO DE RESIDUOS SOLIDOS",
            ],
            [
                "codigo"=>"A.3.12.2",
                "nombre"=>"ASEO-MAQUINARIA Y EQUIPOS",
            ],
            [
                "codigo"=>"A.3.12.3",
                "nombre"=>"ASEO-DISPOSICIÓN FINAL",
            ],
            [
                "codigo"=>"A.3.12.4",
                "nombre"=>"ASEO-PREINVERSIÓN Y ESTUDIOS",
            ],
            [
                "codigo"=>"A.3.12.5",
                "nombre"=>"ASEO-INTERVENTORÍA",
            ],
            [
                "codigo"=>"A.3.12.6",
                "nombre"=>"ASEO-FORTALECIMIENTO INSTITUCIONAL",
            ],
            [
                "codigo"=>"A.3.12.7",
                "nombre"=>"ASEO-SUBSIDIOS",
            ],
            [
                "codigo"=>"A.3.13",
                "nombre"=>"TRANSFERENCIA PDA INVERSIÓN",
            ],
            [
                "codigo"=>"A.3.15",
                "nombre"=>"PAGO PASIVOS LABORALES",
            ],
            [
                "codigo"=>"A.3.16",
                "nombre"=>"MUNICIPIOS DESCERTIFICADOS",
            ],
            [
                "codigo"=>"A.3.17",
                "nombre"=>"PAGO DE DÉFICIT DE INVERSIÓN EN AGUA POTABLE Y SANEAMIENTO BÁSICO",
            ],
        ];

        foreach ($codigos as $det) {
            $sql = "INSERT INTO ptto_codigos_fut (codigo,nombre) VALUES(?,?)";
            $this->con->update($sql,[$det['codigo'],$det['nombre']]);
        }
    }

    public function down(){
        $this->con->update("TRUNCATE TABLE ptto_codigos_fut",[]);
    }
};
?>