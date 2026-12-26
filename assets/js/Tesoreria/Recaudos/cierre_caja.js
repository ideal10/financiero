/**
 * Tesorería > Recaudo > Cierre Diario: Crear, Buscar y Ver. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Recaudos/CierreCajaController.php (ver
 * docs/es/tesoreria/cierre-caja.md).
 *
 * Lo recaudado lo calcula el servidor en `dia`, y otra vez al guardar: si
 * cambió desde que se mostró, no guarda y aquí se vuelve a cargar.
 */
import { enMiles, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { permitirSalida } from "../../utils/cambios_sin_guardar.js";
import { documentoComun, montar, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/recaudos/cierre-caja/";
const hoy = new Date();

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "cierre",
        articulo: "el cierre",
        plural: "cierres de caja",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "El día queda libre para cerrarlo otra vez. Los recibos no cambian.",
        filtros: { conteo: "" },
    })],
    data() {
        return {
            strHoy: ymd(hoy),
            strFecha: ymd(hoy),
            objConteo: { billetes: "", monedas: "", cheques: "", consignaciones: "" },
            strObservacion: "",

            /** Lo recaudado en el día (RecaudoDia::toArray()); null mientras carga. */
            objDia: null,
            /** El cierre activo de ese día, si ya se cerró. */
            intCierre: null,
            strErrorDia: "",
            isRevisando: false,
            intRevision: 0,

            // Ver
            isDesactualizado: false,
        };
    },
    computed: {
        hayCambios() {
            return this.objDocumento === null && (this.strObservacion.trim() !== "" || Object.values(this.objConteo).some((valor) => valor !== ""));
        },
        contadoCaja() {
            return round2(this.contado("billetes") + this.contado("monedas") + this.contado("cheques"));
        },
        contadoBancos() {
            return this.contado("consignaciones");
        },
        diferenciaCaja() {
            return round2(this.contadoCaja - (this.objDia?.cash ?? 0));
        },
        diferenciaBancos() {
            return round2(this.contadoBancos - (this.objDia?.bank ?? 0));
        },
        isConDiferencia() {
            return this.diferenciaCaja !== 0 || this.diferenciaBancos !== 0;
        },
        /** En Crear, los del día; en Ver, los que se guardaron. */
        arrIngresos() {
            return (this.objDocumento ?? this.objDia)?.incomes ?? [];
        },
        totalIngresos() {
            return round2(this.arrIngresos.reduce((total, ingreso) => total + ingreso.value, 0));
        },
        isDetalleIncompleto() {
            return Math.abs(this.objDocumento.incomes_total - this.objDocumento.collected) >= 10;
        },
        textoSinRecaudo() {
            return this.isRevisando ? "Calculando…" : "Ese día no tiene recaudos.";
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Un día con recaudos", listo: this.objDia !== null && this.objDia.receipts.some((recibo) => recibo.is_counted) },
                { nombre: "Que ese día no esté cerrado", listo: this.objDia !== null && this.intCierre === null },
            ];
            if (this.isConDiferencia) {
                lista.push({ nombre: "Explicar la diferencia en la observación", listo: this.strObservacion.trim() !== "" });
            }
            return lista;
        },
    },
    watch: {
        strFecha() {
            this.cargarDia();
        },
        /** Al anular cambian los botones: se carga la página otra vez. */
        objDocumento(nuevo, anterior) {
            if (anterior !== null && nuevo.status !== anterior.status) {
                permitirSalida();
                setTimeout(() => window.location.reload(), 1500);
            }
        },
    },
    methods: {
        enMiles,

        iniciarCrear() {
            this.cargarDia();
        },

        contado(campo) {
            return round2(parseNumber(this.objConteo[campo]) || 0);
        },

        urlVer(numero) {
            return urlBase + "ver/" + numero;
        },

        async cargarDia() {
            const revision = ++this.intRevision;
            this.isRevisando = true;
            this.objDia = null;
            this.intCierre = null;
            this.strErrorDia = "";
            const objData = this.strFecha === "" ? { status: false, msg: "Elija el día que va a cerrar." } : await this.post("dia", { fecha: this.strFecha });
            // Una respuesta que llega tarde no reemplaza la del último día elegido.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            if (!objData.status) {
                this.strErrorDia = objData.msg;
                return;
            }
            this.objDia = objData.dia;
            this.intCierre = objData.cierre;
        },

        async save() {
            const aviso = this.isConDiferencia
                ? `Lo contado no coincide con lo recaudado: hay una diferencia de $${this.$formatNumber(this.diferenciaCaja)} en caja y $${this.$formatNumber(this.diferenciaBancos)} en bancos.`
                : "Lo contado coincide con lo recaudado.";
            const rechazo = await this.guardarDocumento({
                fecha: this.strFecha,
                ...Object.fromEntries(Object.keys(this.objConteo).map((campo) => [campo, this.contado(campo)])),
                observacion: this.strObservacion.trim(),
                recaudo_visto: this.objDia?.total ?? 0,
            }, aviso);
            if (rechazo) {
                this.cargarDia();
            }
        },

        alCargarDocumento(objData) {
            this.objDia = objData.dia;
            this.isDesactualizado = objData.desactualizado;
        },

        excelCierre() {
            if (this.objDocumento) {
                this.enviarFormulario("excel-cierre", { cierre: this.objDocumento.number });
            }
        },
    },
});
