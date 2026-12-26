/**
 * Tesorería > Traslados > Consignaciones: Crear, Buscar y Ver. Los datos vienen
 * de app/Http/Controllers/Tesoreria/Traslados/ConsignacionesController.php (ver
 * docs/es/tesoreria/consignaciones.md).
 *
 * El comprobante y el total en letras los calcula el servidor en
 * `previsualizar`, con las mismas reglas con que guarda.
 */
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { CREAR, documentoComun, montar, VER, ymd } from "../documento_comun.js";

const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const hoy = new Date();

montar({
    mixins: [documentoComun({
        urlBase: base_url + "/tesoreria/traslados/consignaciones/",
        parametro: "consignacion",
        articulo: "la consignación",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "También se anula su comprobante contable.",
        plural: "consignaciones",
        filtros: { cuenta: "" },
    })],
    data() {
        return {
            isEditable: false,
            arrCentros: [],
            arrCuentas: [],

            strFecha: ymd(hoy),
            strConcepto: "",
            /** {transaction, account, number, holder_name, cost_center, cost_center_name, value}; account vacía si la cuenta ya no está activa. */
            arrLineas: [],
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            // La línea que se escribe en el paso 2
            /** La posición de la que se cambia; null al agregar una. */
            intLinea: null,
            objCuenta: null,
            strTransaccion: "",
            strCentro: "",
            strValor: "",

            // Lo que respondió `previsualizar`
            arrComprobante: [],
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            isRevisando: false,
            intRevision: 0,
            intEsperaRevision: null,

            isModalCuentas: false,
            strBuscarCuenta: "",
        };
    },
    computed: {
        lineasEnviadas() {
            return this.arrLineas.map((linea) => ({ transaccion: linea.transaction, cuenta: linea.account, cc: linea.cost_center, valor: linea.value }));
        },
        /** El número de la cuenta también cuenta: una que ya no está activa no tiene contable. */
        huellaActual() {
            return huella([this.strFecha, this.strConcepto.trim(), this.lineasEnviadas, this.arrLineas.map((linea) => linea.number)]);
        },
        /** Si hay algo escrito en el paso 2 que no se ha agregado. */
        isLineaPendiente() {
            return this.intLinea !== null || this.objCuenta !== null || this.strTransaccion.trim() !== "" || this.strValor !== "";
        },
        hayCambios() {
            if (this.objDocumento !== null) {
                return this.isEditable && (this.isLineaPendiente || this.huellaActual !== this.strOriginal);
            }
            return this.isLineaPendiente || this.strConcepto.trim() !== "" || this.arrLineas.length > 0;
        },
        /** En Ver, sin cambios se muestra el comprobante guardado. */
        isVistaPrevia() {
            return this.objDocumento === null || this.hayCambios;
        },
        total() {
            return suma(this.arrLineas, "value");
        },
        cuentasFiltradas() {
            const texto = sinTildes(this.strBuscarCuenta.trim());
            return this.arrCuentas.filter((cuenta) => sinTildes([cuenta.number, cuenta.holder, cuenta.holder_name, cuenta.account, cuenta.account_name].join(" ")).includes(texto));
        },
        textoSinComprobante() {
            if (!this.arrLineas.length) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            return this.isRevisando ? "Calculando…" : "No se puede armar el comprobante: el motivo está en el resumen.";
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
                { nombre: "Al menos una consignación", listo: this.arrLineas.length > 0 },
            ];
            if (this.strFecha !== "" && !this.isPeriodoAbierto) {
                lista.push({ nombre: "Fecha en un periodo que usted tenga abierto", listo: false });
            }
            if (this.strErrorRevision !== "") {
                lista.push({ nombre: "Corregir lo que dice el aviso", listo: false });
            }
            return lista;
        },
        /** Todo lo que cambia el comprobante. */
        paraRevisar() {
            return huella([this.strFecha, this.strConcepto.trim(), this.lineasEnviadas]);
        },
    },
    watch: {
        paraRevisar() {
            if (Number(this.$refs.pageType.value) === VER && !this.isEditable) {
                return;
            }
            clearTimeout(this.intEsperaRevision);
            this.isRevisando = true;
            this.intEsperaRevision = setTimeout(() => this.revisar(), 350);
        },
        /** Al anular cambian los botones y el formulario: se carga la página otra vez. */
        objDocumento(nuevo, anterior) {
            if (anterior !== null && nuevo.status !== anterior.status) {
                permitirSalida();
                setTimeout(() => window.location.reload(), 1500);
                return;
            }
            if (this.isEditable) {
                this.llenarFormulario(nuevo);
            }
        },
    },
    mounted() {
        const pagina = Number(this.$refs.pageType.value);
        this.isEditable = this.$refs.editable?.value === "1";
        if (pagina === VER) {
            protegerSalida(() => this.hayCambios);
        }
        if (pagina === CREAR || this.isEditable) {
            this.cargarCatalogos();
        }
        if (pagina === CREAR) {
            this.revisar();
        }
    },
    methods: {
        enMiles,
        suma,

        // Los catálogos los carga mounted(), que sirve también a Ver.
        iniciarCrear() {},

        async cargarCatalogos() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCentros = objData.centros;
            this.arrCuentas = objData.cuentas;
            if (this.arrCentros.length === 1) {
                this.strCentro = this.arrCentros[0].code;
            }
        },

        llenarFormulario(documento) {
            this.strFecha = documento.date;
            this.strConcepto = documento.concept;
            this.arrLineas = documento.lines.map((linea) => ({
                transaction: linea.transaction,
                account: linea.account,
                number: linea.account_number,
                holder_name: linea.holder_name,
                cost_center: linea.cost_center,
                cost_center_name: linea.cost_center_name,
                value: linea.value,
            }));
            this.limpiarLinea();
            this.strOriginal = this.huellaActual;
        },

        // ---------- Las consignaciones ----------

        agregarLinea() {
            const valor = parseNumber(this.strValor);
            const faltantes = [
                [this.objCuenta === null, "la cuenta bancaria"],
                [this.strTransaccion.trim() === "", "el número de la consignación"],
                [this.strCentro === "", "el centro de costo"],
                [!(valor > 0), "un valor mayor que cero"],
            ].filter(([isFalta]) => isFalta).map(([, nombre]) => nombre);
            if (faltantes.length) {
                this.alerta("Falta: " + faltantes.join(", ") + ".", "warning");
                return;
            }
            const linea = {
                transaction: this.strTransaccion.trim(),
                account: this.objCuenta.account,
                number: this.objCuenta.number,
                holder_name: this.objCuenta.holder_name,
                cost_center: this.strCentro,
                cost_center_name: this.arrCentros.find((centro) => centro.code === this.strCentro)?.name ?? "",
                value: valor,
            };
            this.arrLineas.splice(this.intLinea ?? this.arrLineas.length, this.intLinea === null ? 0 : 1, linea);
            this.limpiarLinea();
        },

        /** Deja listo el paso 2 para otra; conserva el centro de costo, que suele repetirse. */
        limpiarLinea() {
            this.intLinea = null;
            this.objCuenta = null;
            this.strTransaccion = "";
            this.strValor = "";
        },

        editarLinea(index) {
            const linea = this.arrLineas[index];
            this.intLinea = index;
            this.objCuenta = this.arrCuentas.find((cuenta) => cuenta.account === linea.account) ?? null;
            this.strTransaccion = linea.transaction;
            this.strCentro = this.arrCentros.some((centro) => centro.code === linea.cost_center) ? linea.cost_center : "";
            this.strValor = formatNumber(linea.value);
            this.$nextTick(() => this.$refs.transaccion?.focus());
        },

        quitarLinea(index) {
            this.arrLineas.splice(index, 1);
            if (this.intLinea === index) {
                this.limpiarLinea();
            } else if (this.intLinea !== null && this.intLinea > index) {
                this.intLinea--;
            }
        },

        abrirCuentas() {
            this.strBuscarCuenta = "";
            this.isModalCuentas = true;
            this.$nextTick(() => this.$refs.buscarCuenta?.focus());
        },

        elegirCuenta(cuenta) {
            this.objCuenta = cuenta;
            this.isModalCuentas = false;
            this.$nextTick(() => this.$refs.transaccion?.focus());
        },

        textoCuenta(cuenta) {
            return [cuenta.number, cuenta.holder_name, cuenta.account_name, "cuenta contable " + cuenta.account].filter((parte) => parte).join(" · ");
        },

        // ---------- Lo que calcula el servidor ----------

        datos() {
            return { fecha: this.strFecha, concepto: this.strConcepto.trim(), lineas: JSON.stringify(this.lineasEnviadas) };
        },

        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            const objData = this.strFecha === "" ? { status: false, msg: "Escriba la fecha." } : await this.post("previsualizar", this.datos());
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            if (objData.status) {
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
            }
        },

        // ---------- Guardar ----------

        save() {
            if (this.isLineaPendiente) {
                this.alerta(this.intLinea === null ? "Tiene una consignación sin agregar: agréguela a la lista antes de guardar." : "Termine de cambiar la consignación antes de guardar.", "warning");
                return;
            }
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datos());
                return;
            }
            this.actualizar();
        },

        async actualizar() {
            if (this.isLoading) {
                return;
            }
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (!this.hayCambios || faltantes.length > 0) {
                this.alerta(this.hayCambios ? "Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") + "." : "No hay cambios para guardar.", "warning");
                return;
            }
            const result = await Swal.fire({ icon: "question", title: "¿Está seguro de guardar los cambios?", text: "Se vuelve a escribir su comprobante contable.", showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const numero = this.objDocumento.number;
            const objData = await this.post("actualizar", { consignacion: numero, ...this.datos() });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            await this.getDatos(numero);
        },
    },
});
