/**
 * CHIP > Código único de entidades recíprocas. Data:
 * app/Http/Controllers/Informes/Contabilidad/ImportacionesChipController.php.
 */
import { cargaChip, montar, urlChip } from "./chip_comun.js";

montar({
    mixins: [cargaChip(urlChip + "entidades-reciprocas/", ["code", "nit", "name"])],
    mounted() {
        this.listar();
    },
    methods: {
        aviso: () => "los códigos de las entidades",
    },
});
