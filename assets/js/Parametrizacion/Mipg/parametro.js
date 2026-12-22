/**
 * What the simple settings of Parametrización > MIPG share: crear
 * (tipo_pagina 1), ver (2), which also edits, and buscar (3) with the switch
 * of the status. The data comes from ParametroMipgController (see
 * docs/es/mipg/parametros-mipg.md). Each screen's script calls
 * montarParametro() with its route, its form and what it still needs.
 */
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

/** Lower case and without accents, to compare what is searched. */
export const normal = (texto) => String(texto ?? "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();

/**
 * @param {object} pantalla
 * @param {string} pantalla.ruta  the route's folder, e.g. "areas"
 * @param {string[]} pantalla.busca  the fields of a row the filter looks in
 * @param {() => object} pantalla.vacio  the form of a new record
 * @param {(registro: object) => object} pantalla.desde  the form of a saved record
 * @param {(form: object) => object} [pantalla.enviar]  what is posted; the form itself by default
 * @param {(form: object) => string[]} pantalla.faltan  the required fields still empty
 * @param {(registro: object, opciones: object) => [string, string][]} pantalla.consulta  what a user who cannot edit reads, title and value
 * @param {object} [pantalla.extra]  more data, computed and methods for the screen
 */
export function montarParametro(pantalla) {
    const urlBase = `${base_url}/parametrizacion/mipg/${pantalla.ruta}/`;
    const extra = pantalla.extra ?? {};

    const app = {
        data() {
            return {
                isLoading: false,
                intTipoPagina: 0,

                // Buscar
                arrData: [],
                strBuscar: "",
                /** The record the user comes back from. */
                strMarcado: new URLSearchParams(window.location.search).get("codigo"),

                // Crear y ver
                objForm: pantalla.vacio(),
                objOpciones: {},
                objRegistro: null,
                objVecinos: { previous: null, next: null },
                strCodigo: "",
                strGuardado: "",
                strError: "",
                blnListo: false,
                ...(extra.data?.() ?? {}),
            };
        },
        computed: {
            arrFiltrados() {
                const buscado = normal(this.strBuscar.trim());
                return this.arrData.filter((fila) => pantalla.busca.some((campo) => normal(fila[campo]).includes(buscado)));
            },
            hayCambios() {
                return this.strGuardado !== "" && huella(this.objForm) !== this.strGuardado;
            },
            datosConsulta() {
                return this.objRegistro ? pantalla.consulta(this.objRegistro, this.objOpciones) : [];
            },
            ...extra.computed,
        },
        mounted() {
            this.intTipoPagina = Number(this.$refs.pageType.value);
            protegerSalida(() => this.hayCambios);
            if (this.intTipoPagina === 3) {
                this.getListado();
            } else if (this.intTipoPagina === 2) {
                this.getDatos(this.$refs.intConsecutivo.value);
            } else {
                this.getOpciones();
            }
        },
        methods: {
            async post(metodo, datos = {}) {
                const formData = new FormData();
                Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
                this.isLoading = true;
                try {
                    const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
                    const objData = await response.json();
                    return objData.status === undefined ? { status: false, msg: objData.message ?? "Datos no válidos." } : objData;
                } catch (error) {
                    return { status: false, msg: "No se pudo comunicar con el servidor." };
                } finally {
                    this.isLoading = false;
                }
            },

            alerta(texto) {
                Swal.fire({ icon: "error", title: "Error!", text: texto, confirmButtonText: "Continuar" });
            },

            async confirmar(titulo) {
                const result = await Swal.fire({ icon: "warning", title: titulo, showCancelButton: true, confirmButtonText: "Sí", cancelButtonText: "No, cancelar" });
                return result.isConfirmed;
            },

            // Buscar

            async getListado() {
                const objData = await this.post("listado");
                if (!objData.status) {
                    this.alerta(objData.msg);
                    return;
                }
                this.arrData = objData.data;
                await this.$nextTick();
                [this.$refs.filaMarcada].flat()[0]?.scrollIntoView({ block: "center" });
            },

            abrir(codigo) {
                window.location.href = urlBase + "ver/" + encodeURIComponent(codigo);
            },

            async cambiarEstado(fila) {
                if (this.isLoading || !(await this.confirmar(`¿${fila.active ? "Desactivar" : "Activar"} el código ${fila.code}?`))) {
                    return;
                }
                const objData = await this.post("estado", { codigo: fila.code, activo: fila.active ? 0 : 1 });
                if (!objData.status) {
                    this.alerta(objData.msg);
                    return;
                }
                fila.active = !fila.active;
                Swal.fire({ icon: "success", title: objData.msg, timer: 1200, showConfirmButton: false });
            },

            // Crear y ver

            async getOpciones() {
                const objData = await this.post("opciones");
                if (!objData.status) {
                    this.strError = objData.msg;
                    return;
                }
                this.mostrar(pantalla.vacio(), objData.opciones);
            },

            async getDatos(codigo) {
                const objData = await this.post("datos", { codigo });
                if (!objData.status) {
                    this.strError = objData.msg;
                    return;
                }
                this.objRegistro = objData.registro;
                this.objVecinos = objData.vecinos;
                this.strCodigo = objData.registro.code;
                this.mostrar(pantalla.desde(objData.registro), objData.opciones);
            },

            mostrar(form, opciones) {
                this.objForm = form;
                this.objOpciones = opciones;
                this.strGuardado = huella(form);
                this.blnListo = true;
            },

            async irA(codigo) {
                const destino = String(codigo ?? "").trim();
                if (destino === "" || destino === this.objRegistro.code || !(await confirmarDescartar(this.hayCambios))) {
                    this.strCodigo = this.objRegistro.code;
                    return;
                }
                permitirSalida();
                this.abrir(destino);
            },

            async save() {
                if (this.isLoading || !this.blnListo) {
                    return;
                }
                const faltan = pantalla.faltan(this.objForm);
                if (faltan.length) {
                    this.alerta(`Falta ${faltan.join(", ")}.`);
                    return;
                }
                if (!(await this.confirmar(this.objRegistro ? "¿Está seguro de guardar los cambios?" : "¿Está seguro de guardar?"))) {
                    return;
                }
                const datos = pantalla.enviar?.(this.objForm) ?? this.objForm;
                const objData = await this.post("guardar", { ...datos, codigo: this.objRegistro?.code ?? "" });
                if (!objData.status) {
                    this.alerta(objData.msg);
                    return;
                }
                await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
                permitirSalida();
                this.abrir(objData.codigo);
            },
            ...extra.methods,
        },
    };

    const App = Vue.createApp(app);
    App.component("estado-formulario", EstadoFormulario);
    App.mount("#myapp");
}
