/**
 * Parametrización > Presupuesto > Parámetros: la configuración de rubros.
 * Datos y reglas: ParametrosController y docs/es/presupuesto/parametros-rubro.md.
 */
import { EstadoFormulario, huella, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlBase = `${base_url}/parametrizacion/presupuesto/parametros/rubro/`;

/** Un rubro de cada clase para el ejemplo, con sus partes en orden. */
const EJEMPLOS = {
    ingreso: { cuenta: "1.1.01.01.200.01", fuente: "1.2.1.0.00", dependencia: "16", vigencia: "1", medio_pago: "CSF" },
    funcionamiento: { cuenta: "2.1.1.01.01.001.01", fuente: "1.2.1.0.00", dependencia: "16", vigencia: "1", medio_pago: "CSF" },
    inversion: { indicador: "17.02.010.00", bpin: "202500000039031", meta: "5", fuente: "1.2.1.0.00", dependencia: "16", vigencia: "1", medio_pago: "CSF" },
};
const INDICADOR_CON_SUBPROGRAMA = "17.02.1100.010.00";

const app = {
    data() {
        return {
            isLoading: false,
            strError: "",
            objForm: null,
            strGuardado: "",
        };
    },
    computed: {
        hayCambios() {
            return this.strGuardado !== "" && huella(this.objForm) !== this.strGuardado;
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        this.getDatos();
    },
    methods: {
        async post(metodo, formData = new FormData()) {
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
            const objData = await this.post("datos");
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objForm = objData.data;
            this.strGuardado = huella(this.objForm);
        },

        /** El código de ejemplo con las partes activas, como lo escribe CatalogoRubros. */
        ejemplo(clase) {
            const partes = this.objForm.clases[clase];
            return Object.entries(EJEMPLOS[clase])
                .filter(([parte]) => partes[parte] && (parte !== "meta" || this.objForm.usa_meta))
                .map(([parte, valor]) => (parte === "indicador" && partes.subprograma ? INDICADOR_CON_SUBPROGRAMA : valor))
                .join("-");
        },

        async save() {
            if (this.isLoading || !this.objForm) {
                return;
            }
            const cambiaMeta = this.objForm.usa_meta !== JSON.parse(this.strGuardado).usa_meta;
            const result = await Swal.fire({
                icon: "warning",
                title: "¿Está seguro de guardar los cambios?",
                text: cambiaMeta ? "Cambia el manejo de los proyectos de inversión: afecta los saldos por rubro de toda la entidad." : "",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "No, cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }

            const formData = new FormData();
            formData.append("usa_meta", this.objForm.usa_meta ? "1" : "0");
            Object.entries(this.objForm.clases).forEach(([clase, partes]) => {
                // El subprograma se escribe dentro del indicador: sin él, se apaga.
                Object.entries(partes).forEach(([parte, activa]) => {
                    const valor = activa && (parte !== "subprograma" || partes.indicador);
                    formData.append(`clases[${clase}][${parte}]`, valor ? "1" : "0");
                });
            });
            const objData = await this.post("guardar", formData);
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            await this.getDatos();
            Swal.fire("Guardado", objData.msg, "success");
        },
    },
};

const vueApp = Vue.createApp(app);
vueApp.component("estado-formulario", EstadoFormulario);
vueApp.mount("#myapp");
