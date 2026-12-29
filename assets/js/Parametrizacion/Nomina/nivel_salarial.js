/**
 * Parametrización > Nómina > Nivel salarial. Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Nomina/NivelSalarialController.php. Reglas:
 * docs/es/gestion-humana/nivel-salarial.md.
 */
import { NormaConsulta } from "../../Components/norma_consulta.js";
import { enMiles, parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { montarParametro } from "../parametro_comun.js";

const pesos = (valor) => Number(valor || 0).toLocaleString("en-US", { maximumFractionDigits: 2 });

const anioActual = () => String(new Date().getFullYear());

const isLineaCompleta = (linea) => /^20\d{2}$/.test(linea.vigencia) && parseNumber(linea.valor) > 0;

montarParametro({
    modulo: "nomina",
    ruta: "nivel-salarial",
    nombre: "el nivel salarial",
    filtros: { vigencia: anioActual() },
    vacio: () => ({ nombre: "", valores: [{ vigencia: anioActual(), valor: "" }] }),
    alAbrir: (registro) => ({ nombre: registro.nombre, valores: registro.valores.map(({ vigencia, valor }) => ({ vigencia: String(vigencia), valor: pesos(valor) })) }),
    requisitos: (form) => [
        { nombre: "Nombre", listo: form.nombre.trim() !== "" },
        { nombre: "Año y salario de cada fila", listo: form.valores.length > 0 && form.valores.every(isLineaCompleta) },
    ],
    enviar: (form) => ({ nombre: form.nombre, valores: JSON.stringify(form.valores.map(({ vigencia, valor }) => ({ vigencia, valor: parseNumber(valor) }))) }),
    componentes: { "norma-consulta": NormaConsulta },
    extra: {
        methods: {
            pesos,

            escribirAnio(evento, linea) {
                evento.target.value = evento.target.value.replace(/\D/g, "");
                linea.vigencia = evento.target.value;
                this.limpiarError("valores");
            },

            escribirSalario(evento, linea) {
                linea.valor = enMiles(evento);
                this.limpiarError("valores");
            },

            /** El que sigue al último registrado. */
            agregarAnio() {
                const ultimo = Math.max(0, ...this.objForm.valores.map((linea) => Number(linea.vigencia)));
                this.objForm.valores.push({ vigencia: ultimo > 0 ? String(ultimo + 1) : anioActual(), valor: "" });
            },

            quitarAnio(indice) {
                this.objForm.valores.splice(indice, 1);
                this.limpiarError("valores");
            },
        },
    },
});
