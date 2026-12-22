/**
 * Parametrización > Presupuesto > Sección Presupuestal: crear, ver y buscar.
 * Datos y reglas: SeccionesPresupuestalesController y
 * docs/es/presupuesto/secciones-presupuestales.md.
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlBase = `${base_url}/parametrizacion/presupuesto/secciones-presupuestales/`;
const PAGINA_VER = 2;
const PAGINA_BUSCAR = 3;

const app = {
    data() {
        return {
            isLoading: false,
            isCargado: false,
            objEstados: { S: "Activa", N: "Inactiva" },
            objTipos: { S: "Interna", N: "Externa" },

            // Crear y ver
            intId: 0,
            objForm: { codigo: "", nombre: "", tipo: "", estado: "S" },
            objGuardado: {},
            strGuardado: "",
            objErrores: {},
            objVecinos: { anterior: 0, siguiente: 0 },
            arrUsos: [],

            // Buscar
            objFiltros: { texto: "", tipo: "", estado: "", por_pagina: "25" },
            arrFilas: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,
        };
    },
    computed: {
        hayCambios() {
            return this.strGuardado !== "" && huella(this.objForm) !== this.strGuardado;
        },

        /** Lo que hace falta para guardar; lo revisa de nuevo el servidor. */
        requisitos() {
            return [
                { nombre: "Código CUIPO de una o dos letras o números", listo: /^[0-9a-z]{1,2}$/i.test(this.objForm.codigo) },
                { nombre: "Nombre", listo: this.objForm.nombre.trim() !== "" },
                { nombre: "Tipo de entidad", listo: this.objForm.tipo !== "" },
            ];
        },
    },
    async mounted() {
        const tipoPagina = Number(this.$refs.pageType.value);
        if (tipoPagina === PAGINA_VER) {
            protegerSalida(() => this.hayCambios);
            this.intId = Number(this.$refs.intConsecutivo.value);
            await this.getDatos();
            return;
        }
        if (tipoPagina === PAGINA_BUSCAR) {
            await this.getBusqueda(1);
            return;
        }
        protegerSalida(() => this.hayCambios);
        this.strGuardado = huella(this.objForm);
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([campo, valor]) => formData.append(campo, valor));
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

        async getDatos() {
            const objData = await this.post("getDataVer", { id: this.intId });
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            this.objVecinos = objData.data.vecinos;
            this.arrUsos = objData.data.usos;
            this.objGuardado = objData.data.seccion;
            this.objForm = { ...objData.data.seccion };
            this.strGuardado = huella(this.objForm);
            this.objErrores = {};
            this.isCargado = true;
        },

        async getBusqueda(pagina) {
            const objData = await this.post("getDataSearch", { ...this.objFiltros, pagina });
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
            if (this.isLoading) {
                return;
            }
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (faltantes.length > 0) {
                Swal.fire("Falta información", faltantes.map((requisito) => requisito.nombre).join(", ") + ".", "warning");
                return;
            }
            const seInactiva = this.intId > 0 && this.objGuardado.estado === "S" && this.objForm.estado === "N";
            const result = await Swal.fire({
                icon: "warning",
                title: this.intId > 0 ? "¿Está seguro de guardar los cambios?" : "¿Está seguro de crear la sección presupuestal?",
                text: seInactiva && this.arrUsos.length > 0
                    ? `La usan: ${this.arrUsos.join(", ")}. Inactiva, deja de salir en las listas y en el reporte de la inversión inicial.`
                    : "",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "No, cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }

            const objData = await this.post(this.intId > 0 ? "update" : "save", { id: this.intId, ...this.objForm });
            if (!objData.status) {
                this.objErrores = objData.campo ? { [objData.campo]: objData.msg } : {};
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            if (this.intId === 0) {
                permitirSalida();
                await Swal.fire("Guardado", objData.msg, "success");
                this.irA(objData.id);
                return;
            }
            await this.getDatos();
            Swal.fire("Guardado", objData.msg, "success");
        },

        limpiarError(campo) {
            delete this.objErrores[campo];
        },

        irA(id) {
            window.location.href = `${urlBase}ver/${id}`;
        },
    },
};

const vueApp = Vue.createApp(app);
vueApp.component("estado-formulario", EstadoFormulario);
vueApp.mount("#myapp");
