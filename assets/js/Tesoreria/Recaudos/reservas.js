/**
 * Tesorería > Recaudo > Reservas: Crear, Buscar y Ver. Los datos vienen
 * de ReservasController (ver docs/es/tesoreria/reservas.md).
 */
import { enMiles, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { documentoComun, montar, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/recaudos/reservas/";
const urlActos = base_url + "/presupuesto/procesos/modificacion-programacion-presupuestal/buscar/1/";
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const hoy = new Date();

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "reserva",
        articulo: "la reserva",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "Deja de sumar en la ejecución presupuestal de ingresos, y los ingresos de su acto quedan otra vez por recaudar.",
        plural: "reservas",
        filtros: { acto: "", fuente: "" },
        sinFechas: ["acto"],
    })],
    data() {
        return {
            isEditable: false,
            arrActos: [],
            isModalActos: false,
            strBuscarActo: "",

            objActo: null,
            strFecha: ymd(hoy),
            /** Empieza con el nombre del acto. */
            strConcepto: "",
            /** Los ingresos: `ceiling` es hasta dónde puede subir y `typed` lo escrito, con comas. */
            arrLineas: [],
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            /** Por qué la fecha no sirve. */
            strErrorFecha: "",
            isRevisando: false,
            intRevision: 0,
        };
    },
    computed: {
        huellaActual() {
            return huella([this.strFecha, this.strConcepto.trim(), this.arrLineas.map((linea) => [linea.id, parseNumber(linea.typed)])]);
        },
        hayCambios() {
            return this.objDocumento === null ? this.objActo !== null : this.isEditable && this.huellaActual !== this.strOriginal;
        },
        actosFiltrados() {
            const texto = sinTildes(this.strBuscarActo.trim());
            return this.arrActos.filter((acto) => sinTildes(acto.label + " " + acto.name).includes(texto));
        },
        urlActo() {
            return urlActos + this.objActo.id;
        },
        dblTotal() {
            return round2(this.arrLineas.reduce((total, linea) => total + parseNumber(linea.typed), 0));
        },
        dblTope() {
            return round2(this.arrLineas.reduce((total, linea) => total + linea.ceiling, 0));
        },
        /** Los que no son de reservas y llevan valor. */
        intFueraDeReservas() {
            return this.arrLineas.filter((linea) => !linea.is_reserve && parseNumber(linea.typed) > 0).length;
        },
        /** Las reservas viejas cuyo total no es la suma de sus líneas. */
        isDescuadrado() {
            return Math.abs(this.objDocumento.total - this.objDocumento.lines_total) >= 0.01;
        },
        textoSinIngresos() {
            if (this.objDocumento !== null) {
                return "Esta reserva se guardó sin ingresos: no suma en la ejecución presupuestal.";
            }
            if (this.objActo === null) {
                return "Elija el acto administrativo en el paso 1.";
            }
            return this.isLoading ? "Cargando…" : "El acto no adicionó ingresos.";
        },
        objNotaPresupuesto() {
            if (this.objDocumento === null || this.hayCambios) {
                return { isAlerta: false, texto: "Al guardar, estos valores quedan en la ejecución presupuestal de ingresos, con la fecha de la reserva. No se hace comprobante contable." };
            }
            if (this.objDocumento.status !== "S") {
                return { isAlerta: true, texto: "La reserva no está activa: no suma en la ejecución presupuestal de ingresos." };
            }
            return { isAlerta: false, texto: "Ya se ve en la ejecución presupuestal de ingresos, con la fecha de la reserva." };
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Acto administrativo", listo: this.objActo !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
            ];
            // En Ver, una vieja sin líneas puede cambiar la fecha y el concepto.
            if (this.objDocumento === null || this.arrLineas.length) {
                lista.push({ nombre: "Valor mayor que 0", listo: this.dblTotal > 0 });
            }
            if (this.arrLineas.some((linea) => this.isPasada(linea))) {
                lista.push({ nombre: "Valores que no pasen de lo que se puede recaudar", listo: false });
            }
            if (this.strErrorFecha !== "") {
                lista.push({ nombre: "Corregir la fecha", listo: false });
            }
            return lista;
        },
        /** Entre cuáles tiene que estar: la vigencia del acto, desde la fecha del acto. En Ver se acepta la que ya tenía. */
        objLimites() {
            if (this.objActo === null || this.strFecha === this.objDocumento?.date) {
                return { minima: "", maxima: "" };
            }
            const { date, fiscal_year: vigencia } = this.objActo;
            const inicio = vigencia + "-01-01";
            return { minima: date > inicio ? date : inicio, maxima: vigencia + "-12-31" };
        },
        paraRevisar() {
            return huella([this.objActo?.id ?? "", this.strFecha]);
        },
    },
    watch: {
        paraRevisar() {
            this.revisarFecha();
        },
        /** Al cambiar de estado (se anuló) cambian los botones y el formulario: se carga la página otra vez. */
        objDocumento(nuevo, anterior) {
            if (anterior !== null && nuevo.status !== anterior.status) {
                permitirSalida();
                setTimeout(() => window.location.reload(), 1500);
                return;
            }
            this.objActo = { id: nuevo.agreement, label: nuevo.agreement_label, name: nuevo.agreement_name, date: nuevo.agreement_date, fiscal_year: nuevo.fiscal_year };
            this.strFecha = nuevo.date;
            this.strConcepto = nuevo.concept;
            this.arrLineas = nuevo.lines.map((linea) => ({ ...linea, typed: this.$formatNumber(linea.value) }));
            this.strOriginal = this.huellaActual;
        },
    },
    mounted() {
        this.isEditable = this.$refs.editable?.value === "1";
        if (this.isEditable) {
            protegerSalida(() => this.hayCambios);
        }
    },
    methods: {
        async iniciarCrear() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrActos = objData.actos;
        },

        abrirActos() {
            this.isModalActos = true;
            this.strBuscarActo = "";
            this.$nextTick(() => this.$refs.buscarActo?.focus());
        },

        /** Trae sus ingresos con lo que les falta por recaudar. Si el acto adicionó reservas y otros recursos, los otros empiezan en 0. */
        async elegirActo(acto) {
            this.isModalActos = false;
            if (acto.id === this.objActo?.id) {
                return;
            }
            this.objActo = acto;
            this.strConcepto = acto.name.trim();
            this.arrLineas = [];
            this.isLoading = true;
            const objData = await this.post("ingresos", { acuerdo: acto.id });
            // Mientras llegaban se pudo escoger otro acto.
            if (acto.id !== this.objActo?.id) {
                return;
            }
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            const hayReservas = objData.ingresos.some((ingreso) => ingreso.is_reserve && ingreso.pending > 0);
            this.arrLineas = objData.ingresos.map((ingreso) => ({ ...ingreso, ceiling: ingreso.pending, typed: this.$formatNumber(hayReservas && !ingreso.is_reserve ? 0 : ingreso.pending) }));
        },

        isPasada(linea) {
            return parseNumber(linea.typed) > linea.ceiling;
        },

        escribirValor(linea, evento) {
            linea.typed = enMiles(evento);
        },

        dejarSoloReservas() {
            this.arrLineas.filter((linea) => !linea.is_reserve).forEach((linea) => {
                linea.typed = "0.00";
            });
        },

        async revisarFecha() {
            const revision = ++this.intRevision;
            this.strErrorFecha = "";
            this.isRevisando = false;
            if (this.objActo === null || this.strFecha === "" || this.strFecha === this.objDocumento?.date) {
                return;
            }
            this.isRevisando = true;
            const objData = await this.post("revisar-fecha", { fecha: this.strFecha, acuerdo: this.objActo.id, reserva: this.objDocumento?.number ?? 0 });
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.strErrorFecha = objData.status ? objData.error : objData.msg;
        },

        datos() {
            return {
                fecha: this.strFecha,
                acuerdo: this.objActo?.id ?? "",
                concepto: this.strConcepto,
                valores: JSON.stringify(Object.fromEntries(this.arrLineas.map((linea) => [linea.id, parseNumber(linea.typed)]))),
            };
        },

        async save() {
            if (this.isLoading || this.isRevisando) {
                return;
            }
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datos());
                return;
            }
            if (!this.hayCambios) {
                this.alerta("No hay cambios para guardar.", "warning");
                return;
            }
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (faltantes.length > 0) {
                this.alerta("Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") + ".", "warning");
                return;
            }
            const result = await Swal.fire({ icon: "question", title: "¿Está seguro de guardar los cambios?", showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("actualizar", { reserva: this.objDocumento.number, ...this.datos() });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            await this.getDatos(this.objDocumento.number);
        },
    },
});
