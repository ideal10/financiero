/**
 * Parametrización > Nómina > Parafiscales. Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Nomina/ParafiscalesController.php. Reglas:
 * docs/es/gestion-humana/parafiscales.md.
 */
import { NormaConsulta } from "../../Components/norma_consulta.js";
import { montarParametro } from "../parametro_comun.js";
import { conElGuardado, textoEscogido } from "./opciones_nomina.js";

const OBLIGATORIOS = ["funcionamiento", "temp_funcionamiento", "inversion", "temp_inversion"];

const lineaVacia = (sector) => ({ sector, funcionamiento: "", temp_funcionamiento: "", inversion: "", temp_inversion: "", comercio: "", temp_comercio: "" });

montarParametro({
    modulo: "nomina",
    ruta: "parafiscales",
    nombre: "el parafiscal",
    filtros: { estado: "" },
    vacio: () => ({ nombre: "", tipo: "", porcentaje: "", lineas: [lineaVacia("N/A")] }),
    requisitos: (form) => [
        { nombre: "Nombre", listo: form.nombre.trim() !== "" },
        { nombre: "Tipo", listo: form.tipo !== "" },
        { nombre: "Porcentaje de 0 a 100", listo: form.porcentaje !== "" && Number(form.porcentaje) <= 100 },
        { nombre: "Conceptos contables de cada sector", listo: form.lineas.length > 0 && form.lineas.every((linea) => OBLIGATORIOS.every((campo) => linea[campo] !== "")) },
    ],
    enviar: (form) => ({ nombre: form.nombre, tipo: form.tipo, porcentaje: form.porcentaje, lineas: JSON.stringify(form.lineas) }),
    componentes: { "norma-consulta": NormaConsulta },
    extra: {
        computed: {
            /** El primer sector sin fila; "" si ya están todos. */
            strSectorLibre() {
                return Object.keys(this.objOpciones.sectores ?? {}).find((sector) => !this.isSectorUsado(sector)) ?? "";
            },
        },
        methods: {
            conElGuardado,

            nombreConcepto(campo, codigo) {
                return textoEscogido(this.objOpciones.conceptos?.[campo], codigo);
            },

            isSectorUsado(sector) {
                return this.objForm.lineas.some((linea) => linea.sector === sector);
            },

            /** Solo cifras y un punto, con cuatro decimales como máximo. */
            escribirPorcentaje(evento) {
                const [enteros, ...decimales] = evento.target.value.replace(",", ".").replace(/[^\d.]/g, "").split(".");
                evento.target.value = enteros.slice(0, 3) + (decimales.length ? `.${decimales.join("").slice(0, 4)}` : "");
                this.objForm.porcentaje = evento.target.value.replace(/\.$/, "");
                this.limpiarError("porcentaje");
            },

            agregarLinea() {
                this.objForm.lineas.push(lineaVacia(this.strSectorLibre));
            },

            quitarLinea(indice) {
                this.objForm.lineas.splice(indice, 1);
                this.limpiarError("lineas");
            },
        },
    },
});
