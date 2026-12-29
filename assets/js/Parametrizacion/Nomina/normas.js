/**
 * Parametrización > Nómina > Normas de nómina: las normas que muestra el botón
 * Norma, solo para consultarlas. Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Nomina/NormasController.php. Reglas:
 * docs/es/gestion-humana/normas.md.
 */
import { montarParametro } from "../parametro_comun.js";

montarParametro({
    modulo: "nomina",
    ruta: "normas",
    nombre: "la norma",
    filtros: { concepto: "", vigencia: "" },
    vacio: () => ({}),
    requisitos: () => [],
    extra: {
        computed: {
            objConcepto() {
                return this.objOpciones.conceptos?.find((concepto) => concepto.clave === this.objGuardado.concepto) ?? null;
            },
        },
    },
});
