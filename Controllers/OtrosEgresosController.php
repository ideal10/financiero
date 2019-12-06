<?php
require_once ('/../Models/Tesopagotercerosvigant.php');
require_once ('/../conexion.php');

class OtrosEgresosController
{
    public $numeroPago = 0;
    public function __construct()
    {
        $this->numeroPago = $this->generarConsecutivo() + 1;
    }
    public function generarConsecutivo()
    {
        return Tesopagotercerosvigant::max('id_pago');
    }
}