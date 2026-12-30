/**
 * Lo que comparten las pantallas de Parametrización de Planeación (periodos de
 * gobierno, plan de desarrollo y líneas estratégicas) y de Nómina (generales, normas,
 * pagos, parafiscales, variables de descuentos, parámetros, nivel salarial, periodos): crear (tipo_pagina 1), ver (2), que también edita, y buscar (3).
 * Los datos vienen de PantallaParametroController y sus hijos.
 */
import Button from "../Components/button.js";
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../utils/cambios_sin_guardar.js";
import { idEscrito } from "../Planeacion/Procesos/formulario_comun.js";

const PAGINA_VER = 2;
const PAGINA_BUSCAR = 3;

/**
 * @param {object} pantalla
 * @param {string} [pantalla.modulo]  la carpeta del módulo en la ruta; "planeacion" si no se dice
 * @param {string} pantalla.ruta  la carpeta de la ruta, p. ej. "plan-desarrollo"
 * @param {string} pantalla.nombre  cómo se llama el registro, con artículo: "el periodo"
 * @param {object} pantalla.filtros  los filtros propios de Buscar, con su valor inicial
 * @param {() => object} pantalla.vacio  el formulario de un registro nuevo
 * @param {(form: object, opciones: object) => {nombre: string, listo: boolean}[]} pantalla.requisitos  lo que hace falta para guardar
 * @param {(form: object, opciones: object) => object} [pantalla.alCrear]  el formulario nuevo con los valores propuestos
 * @param {(registro: object) => object} [pantalla.alAbrir]  el formulario a partir del registro guardado; el registro, si no se dice
 * @param {(form: object) => object} [pantalla.enviar]  lo que se envía; el formulario, si no se dice
 * @param {string} [pantalla.prefijo]  lo que va antes del código al mostrarlo: "LE-"
 * @param {object} [pantalla.extra]  más data, computed y methods
 * @param {Object<string, object>} [pantalla.componentes]  los componentes de la vista, además de los comunes
 */
export function montarParametro(pantalla) {
    const urlBase = `${base_url}/parametrizacion/${pantalla.modulo ?? "planeacion"}/${pantalla.ruta}/`;
    const extra = pantalla.extra ?? {};

    const app = {
        data() {
            return {
                isLoading: false,
                isCargado: false,
                objOpciones: {},

                // Crear y ver
                intId: 0,
                strNumero: "",
                objForm: pantalla.vacio(),
                objGuardado: {},
                strGuardado: "",
                objErrores: {},
                objVecinos: { anterior: 0, siguiente: 0 },
                /** Por qué no se puede cambiar el dato del que dependen otros; "" si se puede. */
                strFijo: "",
                usos: null,

                // Buscar
                objFiltros: { codigo: "", texto: "", estado: "S", por_pagina: "25", ...pantalla.filtros },
                arrFilas: [],
                intTotal: 0,
                intPagina: 1,
                intPaginas: 1,
                ...(extra.data?.() ?? {}),
            };
        },
        computed: {
            hayCambios() {
                return this.strGuardado !== "" && huella(this.objForm) !== this.strGuardado;
            },

            /** Lo revisa de nuevo el servidor. */
            requisitos() {
                return pantalla.requisitos(this.objForm, this.objOpciones);
            },
            ...extra.computed,
        },
        async mounted() {
            const tipoPagina = Number(this.$refs.pageType.value);
            if (tipoPagina === PAGINA_BUSCAR) {
                await Promise.all([this.getOpciones(), this.getBusqueda(1)]);
                return;
            }
            protegerSalida(() => this.hayCambios);
            if (tipoPagina === PAGINA_VER) {
                this.intId = Number(this.$refs.intConsecutivo.value);
                await this.getDatos();
                return;
            }
            await this.getOpciones();
            this.objForm = pantalla.alCrear?.(this.objForm, this.objOpciones) ?? this.objForm;
            this.strGuardado = huella(this.objForm);
            this.isCargado = true;
        },
        methods: {
            async post(metodo, datos = {}) {
                const formData = new FormData();
                Object.entries(datos).forEach(([campo, valor]) => {
                    if (Array.isArray(valor)) {
                        valor.forEach((parte) => formData.append(`${campo}[]`, parte));
                    } else {
                        formData.append(campo, valor);
                    }
                });
                this.isLoading = true;
                try {
                    const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
                    return await response.json();
                } catch (error) {
                    return { status: false, msg: "No se pudo comunicar con el servidor." };
                } finally {
                    this.isLoading = false;
                }
            },

            async confirmar(titulo, texto = "") {
                const result = await Swal.fire({ icon: "warning", title: titulo, text: texto, showCancelButton: true, confirmButtonText: "Sí, continuar", cancelButtonText: "No, cancelar" });
                return result.isConfirmed;
            },

            async getOpciones() {
                const objData = await this.post("getDatosIniciales");
                if (!objData.status) {
                    Swal.fire("Error", objData.msg, "error");
                    return;
                }
                this.objOpciones = objData.opciones;
            },

            async getDatos() {
                const objData = await this.post("getDatos", { id: this.intId });
                if (!objData.status) {
                    Swal.fire("Error", objData.msg, "error");
                    return;
                }
                const { registro, vecinos, opciones, fijo, usos } = objData.data;
                this.objOpciones = opciones;
                this.objVecinos = vecinos;
                this.strFijo = fijo;
                this.usos = usos;
                this.objGuardado = registro;
                this.strNumero = this.codigoVisible();
                const copia = JSON.parse(JSON.stringify(registro));
                this.objForm = pantalla.alAbrir?.(copia) ?? copia;
                this.strGuardado = huella(this.objForm);
                this.objErrores = {};
                this.isCargado = true;
            },

            async getBusqueda(pagina) {
                const objData = await this.post("getBuscar", { ...this.objFiltros, pagina });
                this.isCargado = true;
                if (!objData.status) {
                    Swal.fire("Error", objData.msg, "error");
                    return;
                }
                this.arrFilas = objData.data.filas;
                this.intTotal = objData.data.total;
                this.intPagina = objData.data.pagina;
                this.intPaginas = objData.data.paginas;
            },

            async save() {
                if (this.isLoading || !this.isCargado) {
                    return;
                }
                const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
                if (faltantes.length > 0) {
                    Swal.fire("Falta información", faltantes.map((requisito) => requisito.nombre).join(", ") + ".", "warning");
                    return;
                }
                if (!(await this.confirmar(this.intId > 0 ? "¿Está seguro de guardar los cambios?" : `¿Está seguro de crear ${pantalla.nombre}?`))) {
                    return;
                }
                const objData = await this.post("guardar", { ...(pantalla.enviar?.(this.objForm) ?? this.objForm), id: this.intId });
                if (!objData.status) {
                    this.objErrores = objData.campo ? { [objData.campo]: objData.msg } : {};
                    Swal.fire("Error", objData.msg, "error");
                    return;
                }
                if (this.intId === 0) {
                    permitirSalida();
                    await Swal.fire("Guardado", objData.msg, "success");
                    this.abrir(objData.id);
                    return;
                }
                await this.getDatos();
                Swal.fire("Guardado", objData.msg, "success");
            },

            /** Inactiva o reactiva el registro abierto. */
            async cambiarEstado(id, estado) {
                if (this.isLoading) {
                    return;
                }
                const activar = estado !== "S";
                const descartar = this.hayCambios ? "Los cambios sin guardar se perderán." : "";
                if (!(await this.confirmar(`¿Está seguro de ${activar ? "reactivar" : "inactivar"} ${pantalla.nombre}?`, descartar))) {
                    return;
                }
                const objData = await this.post("cambiarEstado", { id, activo: activar ? 1 : 0 });
                if (!objData.status) {
                    Swal.fire("No se pudo cambiar el estado", objData.msg, "error");
                    return;
                }
                await this.getDatos();
                Swal.fire("Guardado", objData.msg, "success");
            },

            limpiarError(campo) {
                delete this.objErrores[campo];
            },

            abrir(id) {
                window.location.href = `${urlBase}ver/${id}`;
            },

            codigoVisible() {
                return `${pantalla.prefijo ?? ""}${this.intId}`;
            },

            /** Abre el código escrito entre las flechas; si no se puede, vuelve a mostrar el actual. */
            async irAlNumero() {
                const escrito = this.strNumero.trim();
                const id = idEscrito(escrito, pantalla.prefijo);
                this.strNumero = this.codigoVisible();
                if (escrito === "" || id === this.intId) {
                    return;
                }
                const objData = id > 0 ? await this.post("getDatos", { id }) : { status: false, msg: "Escriba un código válido." };
                if (!objData.status) {
                    Swal.fire(`No se pudo abrir ${escrito}`, objData.msg, "warning");
                    return;
                }
                await this.irA(id);
            },

            async irA(id) {
                if (!id || !(await confirmarDescartar(this.hayCambios))) {
                    return;
                }
                permitirSalida();
                this.abrir(id);
            },
            ...extra.methods,
        },
    };

    const vueApp = Vue.createApp(app);
    vueApp.component("app-button", Button);
    vueApp.component("estado-formulario", EstadoFormulario);
    Object.entries(pantalla.componentes ?? {}).forEach(([nombre, componente]) => vueApp.component(nombre, componente));
    vueApp.mount("#myapp");
}
