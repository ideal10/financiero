/**
 * Lo que comparten Horas mensuales y Periodos: un número y, en los periodos, su
 * nombre. Los datos vienen de
 * app/Http/Controllers/Parametrizacion/Nomina/ListaNominaController.php. Reglas:
 * docs/es/gestion-humana/horas-y-periodos.md.
 */
import { NormaConsulta } from "../../Components/norma_consulta.js";
import { montarParametro } from "../parametro_comun.js";

/**
 * @param {object} lista
 * @param {string} lista.ruta
 * @param {string} lista.nombre  con artículo: "el periodo"
 * @param {string} lista.etiqueta  lo que es el número
 * @param {boolean} lista.conNombre
 */
export function montarLista({ ruta, nombre, etiqueta, conNombre }) {
    montarParametro({
        modulo: "nomina",
        ruta,
        nombre,
        filtros: { estado: "" },
        vacio: () => ({ nombre: "", numero: "" }),
        requisitos: (form) => [
            { nombre: "Nombre", listo: !conNombre || form.nombre.trim() !== "" },
            { nombre: etiqueta, listo: Number(form.numero) > 0 },
        ],
        enviar: (form) => ({ nombre: form.nombre, numero: form.numero }),
        componentes: { "norma-consulta": NormaConsulta },
        extra: {
            methods: {
                escribirNumero(evento) {
                    evento.target.value = evento.target.value.replace(/\D/g, "");
                    this.objForm.numero = evento.target.value;
                    this.limpiarError("numero");
                },
            },
        },
    });
}
