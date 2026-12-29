/**
 * CHIP > Importar cuentas CGN. Data:
 * app/Http/Controllers/Informes/Contabilidad/ImportacionesChipController.php.
 */
import { cargaChip, montar, urlChip } from "./chip_comun.js";

montar({
    mixins: [cargaChip(urlChip + "importar-cuentas/")],
    mounted() {
        this.listar();
    },
    methods: {
        aviso: () => "el catálogo de cuentas CGN",
    },
});
