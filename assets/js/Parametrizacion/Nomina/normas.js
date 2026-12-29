/**
 * Parametrización > Nómina > Normas de nómina: las normas que muestra el botón
 * Norma. Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Nomina/NormasController.php. Reglas:
 * docs/es/gestion-humana/normas.md.
 */
import { montarParametro } from "../parametro_comun.js";

const lleno = (texto) => texto.trim() !== "";

/** Solo para abrirlo y para la lista de requisitos: qué sitios son oficiales lo revisa el servidor. */
const esEnlace = (texto) => /^https?:\/\/\S+\.\S+$/i.test(texto.trim());

montarParametro({
    modulo: "nomina",
    ruta: "normas",
    nombre: "la norma",
    filtros: { concepto: "", vigencia: "" },
    vacio: () => ({ concepto: "", vigencia: "", norma: "", articulo: "", dice: "", enlace: "" }),
    alAbrir: ({ concepto, vigencia, norma, articulo, dice, enlace }) => ({ concepto, vigencia: String(vigencia ?? ""), norma, articulo, dice, enlace }),
    requisitos: (form) => [
        { nombre: "Concepto", listo: form.concepto !== "" },
        { nombre: "Norma y artículo", listo: lleno(form.norma) && lleno(form.articulo) },
        { nombre: "Qué dice", listo: lleno(form.dice) },
        { nombre: "Enlace a la página oficial", listo: esEnlace(form.enlace) },
    ],
    extra: {
        computed: {
            objConcepto() {
                return this.objOpciones.conceptos?.find((concepto) => concepto.clave === this.objForm.concepto) ?? null;
            },

            strEnlace() {
                return esEnlace(this.objForm.enlace) ? this.objForm.enlace.trim() : "";
            },
        },
        methods: {
            /** Lo que no cambia cada año no lleva vigencia. */
            cambiarConcepto() {
                if (this.objConcepto && !this.objConcepto.cambia_cada_anio) {
                    this.objForm.vigencia = "";
                }
                this.limpiarError("concepto");
                this.limpiarError("vigencia");
            },

            escribirVigencia(evento) {
                evento.target.value = evento.target.value.replace(/\D/g, "");
                this.objForm.vigencia = evento.target.value;
                this.limpiarError("vigencia");
            },
        },
    },
});
