/**
 * La búsqueda estándar de las pantallas Buscar nuevas, como mixin. Va con
 * Vistas/Templates/Buscar/filtros.php y paginacion.php, y con
 * App\Search\SearchInput en el servidor:
 *
 * - el número exacto busca solo ese documento, sin los demás filtros;
 * - el texto y el número de un documento relacionado buscan en todas las fechas;
 * - el valor es exacto y se combina con los demás;
 * - los estados muestran cuántos hay en cada uno.
 *
 * Los filtros quedan guardados en la pestaña: al volver de Ver con
 * `?documento=N` se repite la última búsqueda y N sale resaltado.
 *
 * `busqueda` responde {status, data, total, paginas, estados}, con estados
 * como {S: {count, amount}}; si la pantalla tiene el método alBuscar(objData),
 * lo llama con ella; `excel` recibe los mismos filtros.
 */
import { enMiles } from "../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";

/** Y-m-d en hora local (toISOString() la pasaría a UTC). */
export const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/**
 * @param {{urlBase: string, desde: string, articulo: string, plural: string, filtros?: Object<string, string>, sinFechas?: string[]}} opciones
 *   urlBase termina en "/"; desde es la fecha inicial con que abre; articulo
 *   ("la devolución") y plural ("devoluciones") arman los mensajes; filtros son
 *   los propios de la pantalla con su valor inicial; sinFechas, cuáles de
 *   ellos buscan en todas las fechas.
 */
export const buscador = ({ urlBase, desde, articulo, plural, filtros = {}, sinFechas = [] }) => {
    const clave = "buscar:" + urlBase;
    const iniciales = () => ({ numero: "", texto: "", valor: "", estado: "", fecha_inicial: desde, fecha_final: ymd(new Date()), ...filtros });
    return {
        data() {
            const marcado = new URLSearchParams(window.location.search).get("documento") ?? "";
            let guardado = null;
            try {
                guardado = marcado === "" ? null : JSON.parse(sessionStorage.getItem(clave));
            } catch (error) {
                guardado = null;
            }
            return {
                isLoading: false,
                strMarcado: marcado,
                objBuscar: { ...iniciales(), ...guardado?.filtros },
                strPorPagina: guardado?.porPagina ?? "25",
                intPagina: guardado?.pagina ?? 1,
                intPaginas: 1,
                intTotal: 0,
                /** estado => {count, amount}, con los demás filtros de la búsqueda. */
                objEstados: {},
                /** Los filtros de lo que está en la tabla. */
                objBuscado: null,
                isBuscado: false,
                arrData: [],
            };
        },
        computed: {
            isNumeroExacto() {
                return this.objBuscar.numero !== "";
            },
            isSinFechas() {
                return ["numero", "texto", ...sinFechas].some((campo) => this.objBuscar[campo].trim() !== "");
            },
            intTodos() {
                return Object.values(this.objEstados).reduce((total, estado) => total + estado.count, 0);
            },
            /** Dice qué no se encontró y, si se aplicaron, en qué fechas. */
            textoSinResultados() {
                const buscado = this.objBuscado ?? {};
                if (buscado.numero) {
                    return `No se encontró ${articulo} ${buscado.numero}.`;
                }
                const isEnFechas = !["texto", ...sinFechas].some((campo) => (buscado[campo] ?? "").trim() !== "");
                const fechas = [
                    isEnFechas && buscado.fecha_inicial && "desde el " + this.fechaCorta(buscado.fecha_inicial),
                    isEnFechas && buscado.fecha_final && "hasta el " + this.fechaCorta(buscado.fecha_final),
                ].filter(Boolean);
                return ["No se encontraron " + plural, ...fechas].join(" ") + ".";
            },
            /** Hasta cinco páginas alrededor de la actual. */
            botonesPagina() {
                const inicio = Math.max(1, Math.min(this.intPagina - 2, this.intPaginas - 4));
                const fin = Math.min(this.intPaginas, inicio + 4);
                return Array.from({ length: fin - inicio + 1 }, (_, i) => inicio + i);
            },
        },
        methods: {
            async post(metodo, datos = {}) {
                const formData = new FormData();
                Object.entries(datos).forEach(([nombre, valor]) => formData.append(nombre, valor));
                try {
                    const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
                    const objData = await response.json();
                    if (!response.ok && objData.status === undefined) {
                        return { status: false, msg: objData.message ?? "Datos no válidos." };
                    }
                    return objData;
                } catch (error) {
                    return { status: false, msg: "No se pudo comunicar con el servidor." };
                }
            },

            alerta(texto, icono = "error") {
                return Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });
            },

            /** Y-m-d → d/m/Y. */
            fechaCorta(fecha) {
                return String(fecha ?? "").replace(/^(\d{4})-(\d{2})-(\d{2})$/, "$3/$2/$1");
            },

            enviarFormulario(metodo, datos) {
                const form = document.createElement("form");
                form.method = "post";
                form.target = "_blank";
                form.action = urlBase + metodo;
                Object.entries(datos).forEach(([nombre, valor]) => {
                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = nombre;
                    input.value = valor;
                    form.appendChild(input);
                });
                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
            },

            escribirNumero(evento, campo) {
                evento.target.value = evento.target.value.replace(/\D/g, "");
                this.objBuscar[campo] = evento.target.value;
            },

            escribirValorBuscado(evento) {
                this.objBuscar.valor = enMiles(evento);
            },

            elegirEstado(estado) {
                this.objBuscar.estado = estado;
                this.getBusqueda(1);
            },

            limpiarBusqueda() {
                this.objBuscar = iniciales();
                this.getBusqueda(1);
            },

            async getBusqueda(pagina) {
                const { fecha_inicial: inicial, fecha_final: final } = this.objBuscar;
                if (!this.isSinFechas && inicial !== "" && final !== "" && inicial > final) {
                    this.alerta("La fecha inicial no puede ser mayor que la final.", "warning");
                    return;
                }
                const buscado = { ...this.objBuscar };
                this.isLoading = true;
                const objData = await this.post("busqueda", { ...buscado, pagina, por_pagina: this.strPorPagina });
                this.isLoading = false;
                this.isBuscado = true;
                if (!objData.status) {
                    this.alerta(objData.msg);
                    return;
                }
                this.objBuscado = buscado;
                this.arrData = objData.data;
                this.intTotal = objData.total;
                this.objEstados = objData.estados;
                this.intPagina = pagina;
                this.intPaginas = objData.paginas;
                // Lo propio de la pantalla que venga en la respuesta.
                this.alBuscar?.(objData);
                sessionStorage.setItem(clave, JSON.stringify({ filtros: buscado, porPagina: this.strPorPagina, pagina }));
            },

            abrir(numero) {
                window.location.href = urlBase + "ver/" + encodeURIComponent(numero);
            },

            /** Repite en el servidor la última búsqueda, con todas las páginas. */
            excel() {
                if (!this.arrData.length) {
                    this.alerta("No puede exportar sin datos.", "warning");
                    return;
                }
                this.enviarFormulario("excel", this.objBuscado);
            },
        },
    };
};
