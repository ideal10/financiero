/**
 * Tesorería > Liquidación bienes y servicios > Buscar. La búsqueda es la
 * estándar (assets/js/utils/buscador.js); los datos vienen de
 * app/Http/Controllers/Tesoreria/Recaudos/LiquidacionBienesServiciosController.php
 * (ver docs/es/tesoreria/liquidacion-bienes-servicios.md). Ver está en
 * liquidacion_bienes_servicios.js y Crear en liquidacion_bienes_servicios_crear.js.
 */
import { claseLiquidacion, documentoComun, montar, ymd } from "../documento_comun.js";

montar({
    mixins: [documentoComun({
        urlBase: base_url + "/tesoreria/liquidaciones/bienes-servicios/",
        parametro: "liquidacion",
        articulo: "la liquidación",
        plural: "liquidaciones",
        desde: ymd(new Date(new Date().getFullYear(), 0, 1)),
        alAnular: "",
        filtros: { recaudo: "" },
        sinFechas: ["recaudo"],
    })],
    methods: {
        claseEstado: claseLiquidacion,
    },
});
