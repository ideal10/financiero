<?php
    /**
     * The liquidation of the fiscal years an abono settles. In v0.1 it was a
     * `factura_predials` row written straight into the AMS tenant database;
     * against AMS 0.2 it is an AMS authorized invoice made through the bridge
     * (Modules\Tesoreria\ImpuestoPredial\Acuerdos\FacturaVigenciasSaldadas), and AMS
     * mirrors it into `tesoliquidapredial*` itself.
     */
    trait LiquidacionTrait{
        /**
         * "Años liquidados: 2022 2023", the concept of the cash receipt.
         */
        public function conceptoLiquidacion(array $arrVigencias): string
        {
            $arrAnios = array_map('intval', array_column($arrVigencias, 'vigencia'));
            sort($arrAnios);

            return "Años liquidados: ".implode(" ", $arrAnios);
        }

        /**
         * The agreement's figures for the fiscal years an abono settled, in the
         * shape insertContabilidadCaja() takes.
         */
        public function selectVigenciasAbono(int $intIdAcuerdo, array $arrAbonoDet): array
        {
            $arrAnios = array_map('intval', array_column($arrAbonoDet, 'vigencia'));

            return array_values(array_filter(
                $this->selectDetalleAcuerdo($intIdAcuerdo),
                function ($e) use ($arrAnios) { return in_array((int) $e['vigencia'], $arrAnios, true); }
            ));
        }
    }
?>
