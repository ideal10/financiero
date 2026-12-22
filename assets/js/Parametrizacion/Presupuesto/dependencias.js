/**
 * Parametrización > Presupuesto > Dependencias: crear, ver y buscar.
 * Datos y reglas: DependenciasController y docs/es/presupuesto/dependencias.md.
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlBase = `${base_url}/parametrizacion/presupuesto/dependencias/`;
const PAGINA_VER = 2;
const PAGINA_BUSCAR = 3;

const app = {
    data() {
        return {
            isLoading: false,
            isCargado: false,
            objEstados: { S: "Activa", N: "Inactiva" },
            objListas: { secciones: [], entidades: [], vigencias: [] },

            // Crear y ver
            intId: 0,
            objForm: { codigo: "", nombre: "", seccion: "", vigencia: String(new Date().getFullYear()), entidad: "", estado: "S" },
            objGuardado: {},
            strGuardado: "",
            objErrores: {},
            objVecinos: { anterior: 0, siguiente: 0 },
            arrMovimientos: [],

            // Buscar
            objFiltros: { texto: "", seccion: "", vigencia: "", estado: "", por_pagina: "25" },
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
                { nombre: "Código de una o dos letras o números", listo: /^[0-9a-z]{1,2}$/i.test(this.objForm.codigo) },
                { nombre: "Vigencia", listo: /^20\d{2}$/.test(String(this.objForm.vigencia)) },
                { nombre: "Nombre", listo: this.objForm.nombre.trim() !== "" },
                { nombre: "Sección presupuestal", listo: this.objForm.seccion !== "" },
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
        const objData = await this.post("getDatosIniciales");
        if (objData.status) {
            this.objListas = objData.data;
        } else {
            Swal.fire("Error", objData.msg, "error");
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
            const objData = await this.post("getDatos", { id: this.intId });
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            this.objListas = objData.data.listas;
            this.objVecinos = objData.data.vecinos;
            this.arrMovimientos = objData.data.movimientos;
            this.objGuardado = objData.data.dependencia;
            this.objForm = { ...objData.data.dependencia };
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
                title: this.intId > 0 ? "¿Está seguro de guardar los cambios?" : "¿Está seguro de crear la dependencia?",
                text: seInactiva && this.arrMovimientos.length > 0
                    ? `Tiene movimientos en ${this.objGuardado.vigencia}. Inactiva, deja de salir en las listas y en el reporte del presupuesto inicial.`
                    : "",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "No, cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }

            const objData = await this.post("guardar", { id: this.intId, ...this.objForm });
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

        nombreDe(lista, codigo) {
            const opcion = lista.find((e) => e.codigo === codigo);
            return opcion ? `${opcion.codigo} - ${opcion.nombre}` : codigo || "—";
        },

        irA(id) {
            window.location.href = `${urlBase}ver/${id}`;
        },
    },
};

const vueApp = Vue.createApp(app);
vueApp.component("estado-formulario", EstadoFormulario);
vueApp.mount("#myapp");
