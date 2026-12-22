/**
 * Almacén > Plan anual de adquisiciones > Cargue masivo: reads a plan file,
 * shows its lines with their errors to correct them, and saves them. The
 * rules are the server's (CarguePaaValidator): every correction is sent to
 * app/Http/Controllers/Almacen/Movimientos/CarguePaaController.php, which
 * answers what is still wrong (see docs/es/almacen/cargue-paa.md).
 */
import { EstadoFormulario, confirmarDescartar, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { enMiles } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import Button from "../../Components/button.js";
const urlBase = base_url + "/almacen/movimientos/plan-adquisiciones/cargue";

const MESES = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];

const normal = (texto) => String(texto ?? "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();

const app = {
    data() {
        return {
            isLoading: false,
            arrMeses: MESES,
            arrVigencias: [],
            arrModalidades: [],
            arrFuentes: [],
            arrEstados: [],
            strVigencia: "",
            strFecha: "",
            objArchivo: null,

            /** The file's lines, as LineaPaa::toArray() gives them, with errors, warning, existing_number and editing. */
            arrLineas: [],
            intNecesidades: 0,
            strPanel: "todas",
            strBuscar: "",
        };
    },
    computed: {
        hayCambios() {
            return this.arrLineas.length > 0;
        },
        incorrectas() {
            return this.arrLineas.filter((linea) => !linea.excluded && this.tieneErrores(linea));
        },
        correctas() {
            return this.arrLineas.filter((linea) => !linea.excluded && !this.tieneErrores(linea));
        },
        excluidas() {
            return this.arrLineas.filter((linea) => linea.excluded);
        },
        paneles() {
            return [
                { id: "todas", nombre: "Todas", total: this.arrLineas.length },
                { id: "correctas", nombre: "Correctas", total: this.correctas.length },
                { id: "incorrectas", nombre: "Incorrectas", total: this.incorrectas.length },
                { id: "excluidas", nombre: "Excluidas", total: this.excluidas.length },
            ];
        },
        lineasVisibles() {
            const lineas = { todas: this.arrLineas, correctas: this.correctas, incorrectas: this.incorrectas, excluidas: this.excluidas }[this.strPanel];
            const buscado = normal(this.strBuscar.trim());
            return buscado === "" ? lineas : lineas.filter((linea) => normal(`${linea.row} ${linea.codes} ${linea.description} ${linea.responsible}`).includes(buscado));
        },
        sumaFilas() {
            return this.sumar(this.arrLineas);
        },
        sumaCargar() {
            return this.sumar(this.arrLineas.filter((linea) => !linea.excluded));
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        this.cargarDatos();
    },
    methods: {
        async post(accion, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(`${urlBase}/${accion}`, { method: "POST", body: formData });
                return await response.json();
            } catch {
                return { status: false, msg: "No fue posible comunicarse con el servidor. Intente de nuevo." };
            }
        },
        alerta(texto, titulo = "Atención") {
            return Swal.fire({ icon: "warning", title: titulo, text: texto, confirmButtonText: "Aceptar" });
        },
        async confirmar(titulo, texto, si = "Sí", no = "No") {
            const respuesta = await Swal.fire({ icon: "question", title: titulo, text: texto, showCancelButton: true, confirmButtonText: si, cancelButtonText: no });
            return respuesta.isConfirmed;
        },
        sumar(lineas) {
            return lineas.reduce((suma, linea) => suma + (Number(linea.total) || 0), 0);
        },
        urlPlantilla(tipo) {
            return `${urlBase}/plantilla/${tipo}`;
        },

        async cargarDatos() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrVigencias = objData.vigencias;
            this.arrModalidades = objData.modalidades;
            this.arrFuentes = objData.fuentes;
            this.arrEstados = objData.estados;
            this.strFecha = objData.fecha;
            const actual = objData.fecha.slice(0, 4);
            this.strVigencia = objData.vigencias.includes(actual) ? actual : "";
        },
        elegirArchivo(evento) {
            this.objArchivo = evento.target.files[0] ?? null;
        },
        async leer() {
            if (this.isLoading) {
                return;
            }
            if (!this.strVigencia || !this.strFecha || !this.objArchivo) {
                this.alerta("Elija la vigencia, la fecha de creación y el archivo.");
                return;
            }
            this.isLoading = true;
            const objData = await this.post("leer", { vigencia: this.strVigencia, archivo: this.objArchivo });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.intNecesidades = objData.necesidades;
            this.strBuscar = "";
            this.arrLineas = objData.lineas.map((linea) => ({ ...linea, editing: false }));
            this.strPanel = this.incorrectas.length ? "incorrectas" : "todas";
        },
        async otroArchivo() {
            if (await confirmarDescartar(this.hayCambios)) {
                this.arrLineas = [];
                this.objArchivo = null;
            }
        },

        tieneErrores(linea) {
            return Object.keys(linea.errors).length > 0;
        },
        error(linea, campo) {
            return linea.excluded ? "" : linea.errors[campo] ?? "";
        },
        editable(linea, campo) {
            return !linea.excluded && (linea.editing || Boolean(linea.errors[campo]));
        },
        claseCelda(linea, campo) {
            return { "cargue-paa__celda-error": this.error(linea, campo) !== "" };
        },
        nombre(catalogo, codigo) {
            return catalogo.find((item) => item.code === codigo)?.label ?? "";
        },
        duracion(linea) {
            const partes = [];
            if (Number(linea.months)) {
                partes.push(`${linea.months} ${Number(linea.months) === 1 ? "mes" : "meses"}`);
            }
            if (Number(linea.days)) {
                partes.push(`${linea.days} ${Number(linea.days) === 1 ? "día" : "días"}`);
            }
            return partes.join(" y ");
        },

        /**
         * Formats the amount while it is typed; the line keeps the plain
         * number. The field is checked on blur: the browser may skip
         * "change" after a script writes the value.
         */
        escribirValor(linea, campo, evento) {
            linea[campo] = enMiles(evento).replace(/,/g, "");
        },
        /** The plain number of the line with its thousands commas. */
        conMiles(valor) {
            return formatNumber(valor);
        },

        paraEnviar(lineas) {
            return JSON.stringify(lineas.map(({ errors, warning, existing_number, editing, ...linea }) => linea));
        },
        /** Asks the server what is still wrong with the lines just changed. */
        async revisar(lineas) {
            const objData = await this.post("validar", { vigencia: this.strVigencia, lineas: this.paraEnviar(lineas) });
            if (!objData.status) {
                this.alerta(objData.msg);
                return false;
            }
            const porFila = new Map(objData.lineas.map((linea) => [linea.row, linea]));
            lineas.forEach((linea) => Object.assign(linea, porFila.get(linea.row)));
            return true;
        },
        /** A month, method or source chosen for a text the catalog lacks may go to every line with that text. */
        async elegirEquivalente(linea, campo) {
            const texto = linea[`${campo}_text`];
            const iguales = !linea.errors[campo] || texto === "" ? [] : this.arrLineas.filter((otra) => otra !== linea && otra[`${campo}_text`] === texto && otra.errors[campo]);
            if (iguales.length && await this.confirmar("¿Aplicar a las demás líneas?", `${iguales.length === 1 ? "Otra línea también dice" : `Otras ${iguales.length} líneas también dicen`} «${texto}».`, "Aplicar a todas", "Solo a esta")) {
                iguales.forEach((otra) => { otra[campo] = linea[campo]; });
                await this.revisar([linea, ...iguales]);
                return;
            }
            await this.revisar([linea]);
        },
        /** Including a line the plan already has means accepting it twice. */
        async cambiarExclusion(linea) {
            if (!linea.excluded) {
                linea.excluded = true;
                linea.editing = false;
                return;
            }
            if (linea.existing_number && !(await this.confirmar("Esta línea ya existe", `El PAA ${linea.existing_number} tiene la misma descripción y el mismo valor. ¿Cargarla de todas formas?`, "Sí, incluir", "No"))) {
                return;
            }
            linea.accepts_existing = Boolean(linea.existing_number);
            linea.excluded = false;
            await this.revisar([linea]);
        },

        async save() {
            if (this.isLoading) {
                return;
            }
            if (!this.arrLineas.length) {
                this.alerta("Primero elija el archivo y presione «Revisar archivo».");
                return;
            }
            if (this.incorrectas.length) {
                this.strPanel = "incorrectas";
                this.strBuscar = "";
                this.alerta(this.incorrectas.length === 1 ? "Queda una línea por corregir o excluir." : `Quedan ${this.incorrectas.length} líneas por corregir o excluir.`);
                return;
            }
            if (!this.correctas.length) {
                this.alerta("Todas las líneas están excluidas.");
                return;
            }
            const excluidas = this.excluidas.length ? ` Por fuera quedan ${this.excluidas.length}.` : "";
            if (!(await this.confirmar(`¿Cargar ${this.correctas.length} ${this.correctas.length === 1 ? "línea" : "líneas"} a la vigencia ${this.strVigencia}?`, `Suman ${this.$formatNumber(this.sumaCargar)}.${excluidas}`, "Sí, cargar", "Cancelar"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", {
                vigencia: this.strVigencia,
                fecha: this.strFecha,
                archivo: this.objArchivo.name,
                lineas: this.paraEnviar(this.arrLineas),
            });
            this.isLoading = false;
            if (!objData.status) {
                await this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Plan cargado", text: objData.msg, confirmButtonText: "Ver el plan" });
            permitirSalida();
            window.location.href = base_url + "/almacen/movimientos/plan-adquisiciones/buscar";
        },
    },
};

const App = Vue.createApp(app);
/* viewFormatNumber() shows the number 0 as blank; here a zero is written. */
App.config.globalProperties.$formatNumber = (valor) => viewFormatNumber(Number(valor) || "0");
App.component("estado-formulario", EstadoFormulario);
App.component("app-button", Button);
App.mount("#myapp");
