<?php
require_once __DIR__ . '/Traits/ObligacionesConsultasTrait.php';
require_once __DIR__ . '/Traits/ObligacionesRpTrait.php';
require_once __DIR__ . '/Traits/ObligacionesRegistroTrait.php';
require_once __DIR__ . '/Traits/ObligacionesPdfTrait.php';

class ObligacionesModel extends Mysql
{
    use ObligacionesConsultasTrait;
    use ObligacionesRpTrait;
    use ObligacionesRegistroTrait;
    use ObligacionesPdfTrait;

    private $data;
    private $rubro;
    private $pagosAnteriores;
    private $id;
    private $idOrden;
    private $comprobante;
    private $tipoComprobante;
    private $vigencia = "";

    public function __construct(){
        $this->vigencia = date_format(date_create("now"), "Y");
        $this->rubro = new Rubros();
        $this->tipoComprobante = 11;
        parent::__construct();
    }

    public function setRp($rp){ $this->data["rp"] = $rp; }

    public function getPagosAnteriores(){
        return $this->pagosAnteriores;
    }
}
