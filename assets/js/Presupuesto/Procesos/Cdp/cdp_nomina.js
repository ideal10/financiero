/**
 * Presupuesto > Gestión CDP > CDP nómina: hace el CDP (201) de una
 * solicitud de nómina pendiente. Los datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpNominaController.php.
 * Aquí solo se escogen la fuente, la fecha, quién solicita y el objeto: el
 * servidor vuelve a leer la nómina al guardar y revisa todas las reglas
 * (ver docs/es/presupuesto/cdp-nomina.md).
 */
import { ElegirFecha } from "../../../Components/elegir_fecha.js";
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/presupuesto/procesos/cdp/nomina/";
const urlVer = base_url + "/presupuesto/procesos/cdp/ver/";

/** Y-m-d de una fecha, en hora local. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** d/m/Y de una fecha Y-m-d, el formato que lee el servidor. */
const dmy = (fecha) => (fecha ? fecha.split("-").reverse().join("/") : "");

/** Dos decimales y miles con coma. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Suma en centavos, para no arrastrar decimales. */
const sumar = (lineas) => Math.round(lineas.reduce((total, linea) => total + Number(linea.value) * 100, 0)) / 100;

const contiene = (texto, ...valores) => valores.some((valor) => String(valor ?? "").toLowerCase().includes(texto.trim().toLowerCase()));

const app = {
    data() {
        return {
            isLoading: false,
            arrSolicitudes: [],
            objSolicitud: null,
            strFechaMinima: "",
            arrLineas: [],
            objRubros: {},
            strFecha: ymd(new Date()),
            strSolicita: "",
            strObjeto: "",

            // Ventana: "solicitud", "funcionarios" o "fuente"
            strModal: "",
            strBuscar: "",
            strRubroModal: "",
            arrLineasFuente: [],
            volverAFuncionarios: false,
        };
    },
    computed: {
        hayCambios() {
            return this.objSolicitud !== null || this.strSolicita.trim() !== "" || this.strObjeto.trim() !== "";
        },
        strFechaMaxima() {
            return this.objSolicitud ? this.objSolicitud.fiscalYear + "-12-31" : "";
        },
        fechaPermitida() {
            return this.objSolicitud !== null && this.strFecha !== "" && this.strFecha >= this.strFechaMinima && this.strFecha <= this.strFechaMaxima;
        },
        totalLineas() {
            return sumar(this.arrLineas);
        },
        /** La solicitud guarda pesos enteros: se acepta un peso de diferencia, como el servidor. */
        coincideTotal() {
            return this.objSolicitud !== null && Math.abs(this.totalLineas - this.objSolicitud.total) <= 1;
        },
        hayInversion() {
            return this.arrLineas.some((linea) => linea.project !== "");
        },
        /** Lo que gastan todas las líneas de cada saldo (el rubro con su fuente). */
        usadoPorSaldo() {
            const usado = {};
            this.arrLineas.filter((linea) => linea.source !== "").forEach((linea) => {
                const clave = linea.balanceKey + "|" + linea.source;
                (usado[clave] ??= []).push(linea);
            });
            return Object.fromEntries(Object.entries(usado).map(([clave, lineas]) => [clave, sumar(lineas)]));
        },
        /** Las líneas juntas por rubro y fuente, como quedan en el CDP. */
        arrGrupos() {
            const grupos = new Map();
            this.arrLineas.forEach((linea) => {
                const clave = linea.rubro + "|" + linea.source;
                if (!grupos.has(clave)) {
                    grupos.set(clave, []);
                }
                grupos.get(clave).push(linea);
            });
            return [...grupos].map(([clave, lineas]) => {
                const [linea] = lineas;
                const rubro = this.objRubros[linea.rubro];
                const fuente = rubro.sources.find((opcion) => opcion.code === linea.source);
                const saldo = fuente?.balance ?? 0;
                const usado = this.usadoPorSaldo[linea.balanceKey + "|" + linea.source] ?? 0;
                return {
                    clave,
                    rubro: linea.rubro,
                    account: linea.account,
                    project: linea.project,
                    program: linea.program,
                    budgetSection: linea.budgetSection,
                    source: linea.source,
                    nombres: rubro,
                    nombreFuente: fuente?.name ?? "",
                    lineas,
                    funcionarios: new Set(lineas.map((una) => una.contractId)).size,
                    valor: sumar(lineas),
                    saldo,
                    faltante: linea.source === "" ? 0 : Math.max(0, Math.round((usado - saldo) * 100) / 100),
                };
            });
        },
        /** Lo que la nómina trae mal, una vez por concepto y motivo. */
        arrProblemas() {
            const problemas = new Map();
            this.arrLineas.filter((linea) => linea.problem !== "").forEach((linea) => {
                const clave = linea.paymentName + "|" + linea.problem;
                if (!problemas.has(clave)) {
                    problemas.set(clave, { clave, concepto: linea.paymentName, motivo: linea.problem, nombres: new Set() });
                }
                problemas.get(clave).nombres.add(linea.employeeName || linea.document);
            });
            return [...problemas.values()].map((problema) => ({ ...problema, funcionarios: [...problema.nombres] }));
        },
        /** Lo mismo que save() exige, para que el resumen muestre qué falta. */
        requisitos() {
            const hayLineas = this.arrLineas.length > 0;
            return [
                { nombre: "Solicitud con los valores de su nómina", listo: hayLineas && this.coincideTotal && !this.arrProblemas.length },
                { nombre: this.objSolicitud ? "Fecha entre el " + dmy(this.strFechaMinima) + " y el " + dmy(this.strFechaMaxima) : "Fecha del CDP", listo: this.fechaPermitida },
                { nombre: "Quién solicita", listo: this.strSolicita.trim() !== "" },
                { nombre: "Objeto", listo: this.strObjeto.trim() !== "" },
                { nombre: "Fuente de todos los rubros", listo: hayLineas && this.arrLineas.every((linea) => linea.source !== "") },
                { nombre: "Saldo suficiente en cada rubro", listo: hayLineas && this.arrGrupos.every((grupo) => grupo.source !== "" && grupo.faltante === 0) },
            ];
        },

        // ---------- Ventana ----------

        tituloModal() {
            if (this.strModal === "funcionarios") {
                return "Funcionarios de la cuenta " + (this.arrLineas.find((linea) => linea.rubro === this.strRubroModal)?.account ?? "");
            }
            if (this.strModal === "fuente") {
                return "Fuentes para certificar $" + formatNumber(sumar(this.arrLineasFuente)) + " de la cuenta " + (this.arrLineasFuente[0]?.account ?? "");
            }
            return "Solicitudes de nómina pendientes";
        },
        ayudaBuscar() {
            return { funcionarios: "Nombre, documento o concepto", fuente: "Código o nombre de la fuente" }[this.strModal] ?? "Número, nómina o descripción de la solicitud";
        },
        solicitudesFiltradas() {
            return this.arrSolicitudes.filter((solicitud) => contiene(this.strBuscar, solicitud.number, solicitud.payrollId, solicitud.purpose));
        },
        funcionariosFiltrados() {
            return this.arrLineas.filter((linea) => linea.rubro === this.strRubroModal && contiene(this.strBuscar, linea.employeeName, linea.document, linea.paymentName));
        },
        /** Las fuentes del rubro con lo que les queda sin contar las líneas que se están cambiando. */
        fuentesFiltradas() {
            const [linea] = this.arrLineasFuente;
            if (!linea) {
                return [];
            }
            const valor = sumar(this.arrLineasFuente);
            return this.objRubros[linea.rubro].sources
                .filter((fuente) => contiene(this.strBuscar, fuente.code, fuente.name))
                .map((fuente) => {
                    const propio = sumar(this.arrLineasFuente.filter((una) => una.source === fuente.code));
                    const deOtras = (this.usadoPorSaldo[linea.balanceKey + "|" + fuente.code] ?? 0) - propio;
                    const disponible = Math.round((fuente.balance - deOtras) * 100) / 100;
                    return { ...fuente, disponible, alcanza: disponible >= valor };
                });
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
    },
    methods: {
        async post(url, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            try {
                const response = await fetch(url, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
        },

        fechaDmy(fecha) {
            return dmy(fecha);
        },

        abrirModal(nombre) {
            this.strModal = nombre;
            this.strBuscar = "";
            this.$nextTick(() => this.$refs.buscar?.focus());
        },

        /** Al cerrar las fuentes que se abrieron desde los funcionarios, vuelve a ellos. */
        cerrarModal() {
            const volver = this.strModal === "fuente" && this.volverAFuncionarios;
            this.arrLineasFuente = [];
            this.volverAFuncionarios = false;
            if (volver) {
                this.abrirModal("funcionarios");
                return;
            }
            this.strModal = "";
        },

        // ---------- Solicitud ----------

        async abrirSolicitudes() {
            this.arrSolicitudes = [];
            this.abrirModal("solicitud");
            this.isLoading = true;
            const objData = await this.post(urlBase + "solicitudes");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrSolicitudes = objData.data;
        },

        /** Trae los rubros de la nómina; el objeto empieza con la descripción de la solicitud. */
        async elegirSolicitud(solicitud) {
            this.cerrarModal();
            this.objSolicitud = null;
            this.arrLineas = [];
            this.objRubros = {};
            this.isLoading = true;
            const objData = await this.post(urlBase + "solicitud", { request_id: solicitud.id });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objRubros = objData.rubros;
            this.arrLineas = objData.lineas;
            this.objSolicitud = objData.solicitud;
            this.strFechaMinima = objData.fecha_minima;
            this.strObjeto = objData.solicitud.purpose.slice(0, 800);
            const hoy = ymd(new Date());
            this.strFecha = hoy < this.strFechaMinima ? this.strFechaMinima : hoy > this.strFechaMaxima ? this.strFechaMaxima : hoy;
        },

        // ---------- Fuentes ----------

        abrirFuncionarios(grupo) {
            this.strRubroModal = grupo.rubro;
            this.abrirModal("funcionarios");
        },

        abrirFuentes(lineas) {
            this.volverAFuncionarios = this.strModal === "funcionarios";
            this.arrLineasFuente = lineas;
            this.abrirModal("fuente");
        },

        elegirFuente(fuente) {
            if (!fuente.alcanza) {
                const consejo = this.arrLineasFuente.length > 1 ? " Para repartir el rubro entre varias fuentes, escoja la de cada funcionario en «Ver»." : "";
                this.alerta("La fuente " + fuente.code + " tiene disponibles $" + formatNumber(fuente.disponible) + " y no alcanza." + consejo, "warning");
                return;
            }
            this.arrLineasFuente.forEach((linea) => {
                linea.source = fuente.code;
            });
            this.cerrarModal();
        },

        // ---------- Guardar ----------

        async save() {
            if (this.isLoading) {
                return;
            }
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (faltantes.length) {
                this.alerta("Para guardar falta: " + faltantes.map((requisito) => requisito.nombre.toLowerCase()).join("; ") + ".", "warning");
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Está seguro de guardar?",
                text: "Se hará el CDP de la solicitud " + this.objSolicitud.number + " por $" + formatNumber(this.totalLineas) + ".",
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }

            this.isLoading = true;
            const objData = await this.post(urlBase + "guardar", {
                request_id: this.objSolicitud.id,
                date: dmy(this.strFecha),
                requested_by: this.strSolicita,
                purpose: this.strObjeto,
                sources: JSON.stringify(Object.fromEntries(this.arrLineas.map((linea) => [linea.key, linea.source]))),
            });
            if (!objData.status) {
                this.isLoading = false;
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            permitirSalida();
            window.location.href = urlVer + objData.consecutivo + "?vigencia=" + this.strFecha.slice(0, 4);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.component("elegir-fecha", ElegirFecha);
App.mount("#myapp");
