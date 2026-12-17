<?php
HelperVarios::getFile("/Modelos/Tesoreria/Pagos/Obligaciones/ObligacionesModel");
require_once __DIR__ . '/Traits/EgresosConsultasTrait.php';
require_once __DIR__ . '/Traits/EgresosOrdenTrait.php';
require_once __DIR__ . '/Traits/EgresosRegistroTrait.php';
require_once __DIR__ . '/Traits/EgresosPdfTrait.php';

class EgresosModel extends Mysql
{
    use EgresosConsultasTrait;
    use EgresosOrdenTrait;
    use EgresosRegistroTrait;
    use EgresosPdfTrait;

    protected ObligacionesModel $obligacionesModel;
    protected int $tipoComprobante = 6;
    protected int $idEgreso = 0;
    protected $comprobante = 0;

    public function __construct()
    {
        parent::__construct();
        $this->obligacionesModel = new ObligacionesModel();
    }

    public function selectNotificacionEmbargo(string $tercero)
    {
        return $this->obligacionesModel->selectNotificacionEmbargo($tercero);
    }

    public function selectComisionesTercero(string $tercero)
    {
        return $this->obligacionesModel->selectComisionesTercero($tercero);
    }
}
