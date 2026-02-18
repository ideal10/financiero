<?php 
    class ActoAdministrativoModel extends Mysql {
        private $arrData;
        private $intId;
        private $intVigencia;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data){
            $consecutivo = getConsecutivoVigencia("ccpetacuerdos","consecutivo");
            $this->arrData = $data;
            $sql = "INSERT INTO ccpetacuerdos (consecutivo, numero_acuerdo, fecha, vigencia, valoradicion, 
            valorreduccion, valortraslado, valorinicial, estado, tipo, tipo_acto_adm) 
            VALUES (?,?,?,?,?,?,?,?,?,?,?)";
            $request = $this->insert($sql,[
                $consecutivo,
                $data['numero'],
                $data['fecha'],
                getVigenciaActual(),
                $data['adicion'],
                $data['reduccion'],
                $data['traslado'],
                $data['inicial'],
                $data['estado'],
                $data['tipo_acuerdo'],
                $data['tipo_acto']
            ]);

            return $consecutivo;
        }

    }

?>