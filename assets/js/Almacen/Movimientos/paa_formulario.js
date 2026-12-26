/**
 * What the plan's screens (plan_adquisiciones.js) and its requests
 * (solicitud_paa.js) share, as Vue mixins: comunPaa(), how they talk to the
 * server and to the user, and formularioPaa, the form of an entry
 * (Vistas/Almacen/Movimientos/PlanAdquisiciones/_formulario.php).
 */
import { enMiles, parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";

/** A stored amount as the money field shows it, with decimals only when it has them. */
export const enCampo = (valor) => Number(valor || 0).toLocaleString("en-US", { maximumFractionDigits: 2 });

const formularioVacio = () => ({
    registered_on: "", start_date: "", months: "", days: "", description: "", method: "", source: "", total: "", current_year: "",
    future_years: "No", future_status: "NA", responsible_name: "", responsible_position: "",
});

/** @param {string} urlBase the screen's path, ending in "/" */
export const comunPaa = (urlBase) => ({
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
                return await response.json();
            } catch {
                return { status: false, msg: "No fue posible comunicarse con el servidor. Intente de nuevo." };
            }
        },
        alerta(texto) {
            return Swal.fire({ icon: "warning", title: "Atención", text: texto, confirmButtonText: "Aceptar" });
        },
        async confirmar(titulo, texto = "", si = "Sí") {
            const respuesta = await Swal.fire({ icon: "question", title: titulo, text: texto, showCancelButton: true, confirmButtonText: si, cancelButtonText: "Cancelar" });
            return respuesta.isConfirmed;
        },
        /** Opens a PDF or downloads a file in another tab. */
        enviarFormulario(metodo, datos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + metodo;
            Object.entries(datos).forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
});

/** Uses post() and alerta(), and the screen's "productos" endpoint. */
export const formularioPaa = {
    data() {
        return {
            arrModalidades: [],
            arrFuentes: [],
            arrEstados: [],
            objForm: formularioVacio(),
            arrCodigos: [],
            blnModal: false,
            strBuscar: "",
            blnBuscando: false,
            arrProductos: [],
        };
    },
    computed: {
        faltanFormulario() {
            const form = this.objForm;
            return Object.entries({
                "la fecha de creación": !form.registered_on,
                "la fecha de inicio": !form.start_date,
                "la duración": !Number(form.months) && !Number(form.days),
                "la modalidad": !form.method,
                "la fuente": !form.source,
                "la descripción": !form.description.trim(),
                "el valor total": !parseNumber(form.total),
                "el valor en la vigencia": !parseNumber(form.current_year),
                "el estado de las vigencias futuras": !form.future_status,
                "el responsable": !form.responsible_name.trim(),
                "un código UNSPSC": !this.arrCodigos.length,
            }).filter(([, falta]) => falta).map(([nombre]) => nombre);
        },
    },
    methods: {
        enMiles,

        cargarOpciones(objData) {
            this.arrModalidades = objData.modalidades;
            this.arrFuentes = objData.fuentes;
            this.arrEstados = objData.estados;
        },
        /** @param paa an entry as Paa::toArray() gives it, with its codes */
        cargarFormulario(paa) {
            Object.keys(this.objForm).forEach((campo) => { this.objForm[campo] = paa[campo]; });
            this.objForm.total = enCampo(paa.total);
            this.objForm.current_year = enCampo(paa.current_year);
            this.arrCodigos = [...paa.codes];
        },
        /** The fields DatosPaa::fromInput() reads. */
        envioFormulario(aceptaRepetido) {
            return {
                ...this.objForm,
                total: parseNumber(this.objForm.total),
                current_year: parseNumber(this.objForm.current_year),
                codes: this.arrCodigos.map((producto) => producto.code).join(" "),
                accepts_existing: aceptaRepetido ? 1 : 0,
            };
        },
        elegirFuturas(opcion) {
            if (this.objForm.future_years !== opcion) {
                this.objForm.future_years = opcion;
                this.objForm.future_status = opcion === "Si" ? "" : "NA";
            }
        },

        abrirProductos() {
            this.strBuscar = "";
            this.blnModal = true;
            this.getProductos();
            this.$nextTick(() => this.$refs.buscarModal.focus());
        },
        buscarConPausa() {
            clearTimeout(this.intPausa);
            this.intPausa = setTimeout(() => this.getProductos(), 300);
        },
        async getProductos() {
            const buscar = this.strBuscar;
            this.blnBuscando = true;
            const objData = await this.post("productos", { buscar });
            if (buscar !== this.strBuscar) {
                return; // A newer search is on its way.
            }
            this.blnBuscando = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrProductos = objData.data;
        },
        tieneCodigo(codigo) {
            return this.arrCodigos.some((producto) => producto.code === codigo);
        },
        agregarCodigo(producto) {
            if (!this.tieneCodigo(producto.code)) {
                this.arrCodigos.push(producto);
            }
        },
    },
};
