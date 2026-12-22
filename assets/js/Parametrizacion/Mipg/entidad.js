/**
 * Parametrización > MIPG > Entidad: one form in three parts, saved together.
 * Data and rules: EntidadController and docs/es/mipg/entidad.md.
 */
import { EstadoFormulario, huella, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlBase = `${base_url}/parametrizacion/mipg/entidad/`;

/** The required fields: name in the form => as the message names it. */
const OBLIGATORIOS = {
    razon_social: "la razón social",
    nit: "el NIT",
    sigla: "la sigla",
    direccion: "la dirección",
    departamento: "el departamento",
    municipio: "el municipio",
};

const app = {
    data() {
        return {
            isLoading: false,
            blnListo: false,
            strError: "",
            strParte: "entidad",
            objForm: {},
            strGuardado: "",
            arrDepartamentos: [],
            arrMunicipios: [],
            arrModulos: [],
            blnAmsResponde: true,

            /** Which third party the search window is choosing; "" when closed. */
            strTercero: "",
            strBuscar: "",
            arrTerceros: [],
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
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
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

        alerta(texto) {
            Swal.fire({ icon: "error", title: "Error!", text: texto, confirmButtonText: "Continuar" });
        },

        nombreDe(lista, codigo) {
            return lista.find((opcion) => opcion.code === codigo)?.name ?? "—";
        },

        async getDatos() {
            const objData = await this.post("datos");
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const { entidad } = objData;
            this.arrDepartamentos = objData.departamentos;
            this.arrMunicipios = objData.municipios;
            this.arrModulos = entidad.emails;
            this.blnAmsResponde = objData.ams_responde;
            this.objForm = {
                ...entidad.texts,
                ...entidad.choices,
                departamento: entidad.department,
                municipio: entidad.municipality,
                terceros: entidad.third_parties,
                correos: Object.fromEntries(entidad.emails.map((modulo) => [modulo.id, modulo.email])),
                operador: objData.operador,
            };
            this.strGuardado = huella(this.objForm);
            this.blnListo = true;
        },

        async cambiarDepartamento() {
            this.objForm.municipio = "";
            this.arrMunicipios = [];
            const departamento = this.objForm.departamento;
            const objData = await this.post("municipios", { departamento });
            if (!objData.status) {
                this.alerta(objData.msg);
            } else if (departamento === this.objForm.departamento) {
                this.arrMunicipios = objData.data;
            }
        },

        abrirTerceros(nombre) {
            this.strTercero = nombre;
            this.strBuscar = "";
            this.arrTerceros = [];
            this.buscarTerceros();
            this.$nextTick(() => this.$refs.buscarTercero.focus());
        },

        async buscarTerceros() {
            const buscar = this.strBuscar.trim();
            const objData = await this.post("terceros", { buscar });
            if (!objData.status) {
                this.alerta(objData.msg);
            } else if (buscar === this.strBuscar.trim()) {
                this.arrTerceros = objData.data;
            }
        },

        elegirTercero(tercero) {
            this.objForm.terceros[this.strTercero] = { ...tercero };
            this.strTercero = "";
        },

        async save() {
            if (this.isLoading || !this.blnListo) {
                return;
            }
            const faltan = Object.keys(OBLIGATORIOS).filter((campo) => this.objForm[campo].trim() === "");
            if (faltan.length) {
                this.strParte = "entidad";
                this.alerta(`Falta ${faltan.map((campo) => OBLIGATORIOS[campo]).join(", ")}.`);
                return;
            }
            const result = await Swal.fire({ icon: "warning", title: "¿Está seguro de guardar los cambios?", showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "No, cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            const { terceros, correos, ...campos } = this.objForm;
            const documentos = Object.fromEntries(Object.entries(terceros).map(([nombre, tercero]) => [nombre, tercero.document]));
            const enviado = huella(this.objForm);
            const objData = await this.post("guardar", { ...campos, ...documentos, correos: JSON.stringify(correos) });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.strGuardado = enviado;
            Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
