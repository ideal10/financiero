/**
 * Parametrización > Planeación > Periodos de gobierno. Reglas:
 * docs/es/planeacion/periodos-gobierno.md.
 */
import { montarParametro } from "../parametro_comun.js";

const ANIOS = 4;

const vigenciaFinal = (inicial) => (/^\d{4}$/.test(String(inicial)) ? Number(inicial) + ANIOS - 1 : "");

montarParametro({
    ruta: "periodos-gobierno",
    nombre: "el periodo de gobierno",
    // Aquí Buscar siempre mostró también los inactivos.
    filtros: { estado: "" },
    vacio: () => ({ vigencia_inicial: "", vigencia_final: "", estado: "S" }),
    requisitos: (form) => [{ nombre: "Vigencia inicial entre 2000 y 2096", listo: form.vigencia_inicial >= 2000 && form.vigencia_inicial <= 2096 }],
    enviar: (form) => ({ vigencia_inicial: form.vigencia_inicial, vigencia_final: form.vigencia_final }),
    extra: {
        methods: {
            /** El periodo siempre es de cuatro años: el último sale del primero. */
            cambiarInicial() {
                this.objForm.vigencia_final = vigenciaFinal(this.objForm.vigencia_inicial);
                this.limpiarError("vigencia_inicial");
            },
        },
    },
});
