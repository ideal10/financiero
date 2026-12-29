/**
 * Parametrización > Planeación > Plan de desarrollo. Reglas:
 * docs/es/planeacion/plan-desarrollo.md.
 */
import { formatNumber } from "../../utils/generales.js";
import { montarParametro } from "../parametro_comun.js";

const escritos = (objetivos) => objetivos.map((objetivo) => objetivo.trim()).filter((objetivo) => objetivo !== "");

montarParametro({
    ruta: "plan-desarrollo",
    nombre: "el plan de desarrollo",
    filtros: {},
    vacio: () => ({ nombre: "", periodo: "", mandatario: "", fecha_inicio: "", fecha_final: "", vision: "", objetivos: [""], estado: "S" }),
    alCrear: (form, opciones) => ({ ...form, mandatario: opciones.representante ?? "" }),
    requisitos: (form) => [
        { nombre: "Nombre", listo: form.nombre.trim() !== "" },
        { nombre: "Periodo de gobierno", listo: form.periodo !== "" },
        { nombre: "Mandatario electo", listo: form.mandatario.trim() !== "" },
        { nombre: "Fechas de inicio y de fin", listo: form.fecha_inicio !== "" && form.fecha_final !== "" && form.fecha_inicio <= form.fecha_final },
        { nombre: "Visión", listo: form.vision.trim() !== "" },
        { nombre: "Al menos un objetivo", listo: escritos(form.objetivos).length > 0 },
    ],
    enviar: (form) => ({ ...form, objetivos: escritos(form.objetivos) }),
    extra: {
        data: () => ({ strTab: "datos" }),
        computed: {
            pestanas() {
                const totales = this.usos?.totales ?? {};
                return {
                    datos: "Plan de desarrollo",
                    lineas: `Líneas estratégicas (${totales.lineas})`,
                    indicativos: `Planes indicativos (${totales.planes_indicativos})`,
                    proyectos: `Banco de proyectos (${totales.proyectos})`,
                };
            },
            nombrePeriodo() {
                return this.objOpciones.periodos?.find((periodo) => periodo.id === this.objForm.periodo)?.nombre ?? "";
            },
        },
        methods: {
            /** Al centavo: la suma de los proyectos llega con decimales de más. */
            dinero: (valor) => formatNumber(Math.round(valor * 100) / 100),

            fecha: (valor) => (valor ? valor.split("-").reverse().join("/") : "—"),

            /** Propone los cuatro años completos si no se han escrito las fechas. */
            cambiarPeriodo() {
                this.limpiarError("periodo");
                const periodo = this.objOpciones.periodos.find((opcion) => opcion.id === this.objForm.periodo);
                if (periodo && !this.objForm.fecha_inicio && !this.objForm.fecha_final) {
                    this.objForm.fecha_inicio = `${periodo.vigencia_inicial}-01-01`;
                    this.objForm.fecha_final = `${periodo.vigencia_final}-12-31`;
                }
            },

            async agregarObjetivo() {
                this.objForm.objetivos.push("");
                this.limpiarError("objetivos");
                await this.$nextTick();
                document.getElementById(`objetivo${this.objForm.objetivos.length - 1}`)?.focus();
            },

            moverObjetivo(indice, paso) {
                const objetivos = this.objForm.objetivos;
                [objetivos[indice], objetivos[indice + paso]] = [objetivos[indice + paso], objetivos[indice]];
            },

            quitarObjetivo(indice) {
                this.objForm.objetivos.splice(indice, 1);
            },
        },
    },
});
