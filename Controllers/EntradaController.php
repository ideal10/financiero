<?php

class entradaController
{
    public function __construct(public $tipoMovimiento)
    {
    }
    public function inicializar()
    {
        if($this->tipoMovimiento=='')
            $this->tipoMovimiento = 1;
    }
}