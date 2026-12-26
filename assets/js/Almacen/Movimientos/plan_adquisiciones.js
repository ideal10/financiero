/**
 * Almacén > Plan anual de adquisiciones: crear (tipo_pagina 1), ver (2),
 * which also edits and annuls an entry nothing uses yet, and buscar (3). The
 * data comes from
 * app/Http/Controllers/Almacen/Movimientos/PlanAdquisicionesController.php
 * and the rules are the server's (see docs/es/almacen/plan-adquisiciones.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { dmy } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { comunPaa, formularioPaa } from "./paa_formulario.js";
import Button from "../../Components/button.js";
const urlBase = base_url + "/almacen/movimientos/plan-adquisiciones/";

const app = {
    mixins: [comunPaa(urlBase), formularioPaa],
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,
            arrVigencias: [],

            // Crear y ver
            strVigencia: "",
            strGuardado: "",

            // Ver
            isEditable: false,
            objPaa: null,
            objUso: { certificates: [], requests: [] },
            objVecinos: { previous: null, next: null },
            strMotivo: "",
            strMotivoEdicion: "",
            strNumero: "",
            strError: "",

            // Buscar
            objBuscar: { vigencia: "", texto: "", modalidad: "", fuente: "", responsable: "", estado: "S" },
            strPorPagina: "25",
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            fltEstimado: 0,
            fltVigente: 0,
            intPagina: 1,
            intPaginas: 1,
        };
    },
    computed: {
        huellaFormulario() {
            return huella([this.strVigencia, this.objForm, this.arrCodigos.map((producto) => producto.code)]);
        },
        hayCambios() {
            const editando = this.intTipoPagina === 1 || (this.intTipoPagina === 2 && this.isEditable);
            return editando && this.strGuardado !== "" && this.huellaFormulario !== this.strGuardado;
        },
        /** What is still missing. The server checks it all again. */
        faltan() {
            return [...(this.intTipoPagina === 1 && !this.strVigencia ? ["la vigencia"] : []), ...this.faltanFormulario];
        },
        botonesPagina() {
            const inicio = Math.max(1, Math.min(this.intPagina - 2, this.intPaginas - 4));
            const fin = Math.min(this.intPaginas, inicio + 4);
            return Array.from({ length: fin - inicio + 1 }, (_, i) => inicio + i);
        },
    },
    mounted() {
        this.intTipoPagina = Number(this.$refs.pageType.value);
        protegerSalida(() => this.hayCambios);
        if (this.intTipoPagina === 1) {
            this.getDatosIniciales();
        } else if (this.intTipoPagina === 2) {
            this.isEditable = this.$refs.isEditable.value === "1";
            this.getDatos(this.$refs.intId.value);
        } else if (this.intTipoPagina === 3) {
            this.getFiltros();
        }
    },
    methods: {
        dmy,

        /** A full load, so the toolbar shows only the actions that entry takes. */
        ver(id) {
            window.location.href = urlBase + "ver/" + id;
        },

        // Crear y ver

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.cargarOpciones(objData);
            this.arrVigencias = objData.vigencias;
            this.objForm.registered_on = objData.fecha;
            const actual = objData.fecha.slice(0, 4);
            this.strVigencia = objData.vigencias.includes(actual) ? actual : "";
            this.strGuardado = this.huellaFormulario;
        },
        async getDatos(id) {
            this.isLoading = true;
            const objData = await this.post("datos", { id });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const paa = objData.paa;
            this.isEditable = this.isEditable && objData.puede_cambiar;
            this.objVecinos = objData.vecinos;
            this.objUso = objData.uso;
            this.strMotivo = objData.motivo;
            this.strNumero = paa.number;
            this.arrCodigos = paa.codes;
            if (this.isEditable) {
                this.cargarOpciones(objData);
                this.cargarFormulario(paa);
                this.strGuardado = this.huellaFormulario;
            }
            this.objPaa = paa;
        },
        async save() {
            const isEdicion = this.intTipoPagina === 2;
            if (this.isLoading || (isEdicion && (!this.objPaa || !this.isEditable))) {
                return;
            }
            if (this.faltan.length) {
                this.alerta(`Falta ${this.faltan.join(", ")}.`);
                return;
            }
            if (isEdicion && !this.hayCambios) {
                this.alerta("No hay cambios por guardar.");
                return;
            }
            if (isEdicion && !this.strMotivoEdicion.trim()) {
                await this.alerta("Escriba el motivo de la edición. Sin él no se pueden guardar los cambios.");
                this.$refs.motivoEdicion.focus();
                return;
            }
            if (await this.confirmar(isEdicion ? `¿Guardar los cambios del PAA ${this.objPaa.number}?` : `¿Crear el PAA en la vigencia ${this.strVigencia}?`, "", "Sí, guardar")) {
                await this.enviar(false);
            }
        },
        /** An entry the year already has is saved only when the user confirms it. */
        async enviar(aceptaRepetido) {
            this.isLoading = true;
            const objData = await this.post("guardar", {
                ...this.envioFormulario(aceptaRepetido),
                vigencia: this.strVigencia,
                id: this.objPaa?.id ?? 0,
                edit_reason: this.strMotivoEdicion,
            });
            this.isLoading = false;
            if (!objData.status) {
                if (!objData.repetido) {
                    this.alerta(objData.msg);
                } else if (await this.confirmar("Este PAA ya existe", `${objData.msg} Tiene la misma descripción y el mismo valor. ¿Guardarlo de todas formas?`, "Sí, guardar")) {
                    await this.enviar(true);
                }
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            this.ver(objData.id);
        },

        // Ver

        async irA() {
            const numero = this.strNumero.trim();
            this.strNumero = this.objPaa.number;
            if (!/^\d+$/.test(numero) || numero === this.objPaa.number) {
                return;
            }
            const objData = await this.post("numero", { vigencia: this.objPaa.year, numero });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.ver(objData.id);
        },
        async constancia() {
            if (!this.objPaa || (this.hayCambios && !(await this.confirmar("Hay cambios sin guardar", "La constancia sale con los datos guardados.", "Imprimir")))) {
                return;
            }
            this.enviarFormulario("constancia", { id: this.objPaa.id });
        },

        async anular() {
            const paa = this.objPaa;
            if (this.isLoading || !paa || !(await this.confirmar(`¿Anular el PAA ${paa.number}?`, "No se puede deshacer. Se podrá consultar entre los anulados.", "Sí, anular"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { id: paa.id });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.reload();
        },

        // Buscar

        async getFiltros() {
            const objData = await this.post("filtros");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrVigencias = objData.vigencias;
            this.arrModalidades = objData.modalidades;
            this.arrFuentes = objData.fuentes;
            this.objBuscar.vigencia = objData.vigencia;
            this.getBusqueda(1);
        },
        async getBusqueda(pagina) {
            if (this.isLoading) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("busqueda", { ...this.objBuscar, pagina, por_pagina: this.strPorPagina });
            this.isLoading = false;
            this.isBuscado = true;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrData = objData.data;
            this.intTotal = objData.total;
            this.fltEstimado = objData.estimado;
            this.fltVigente = objData.vigente;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },
        exportar(metodo) {
            if (!this.intTotal) {
                this.alerta("No hay resultados para exportar.");
                return;
            }
            this.enviarFormulario(metodo, { ...this.objBuscar });
        },
        excel() {
            this.exportar("excel");
        },
        pdfListado() {
            this.exportar("pdf-listado");
        },
    },
};

const App = Vue.createApp(app);
/* viewFormatNumber() shows the number 0 as blank; here a zero is written. */
App.config.globalProperties.$formatNumber = (valor) => viewFormatNumber(Number(valor) || "0");
App.component("estado-formulario", EstadoFormulario);
App.component("app-button", Button);
App.mount("#myapp");
