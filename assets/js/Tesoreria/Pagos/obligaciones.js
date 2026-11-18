import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import { formatNumber, cleanFormatNumber, parseDecimal } from "../../utils/generales.js?v=1.0.1";
const app = {
    components: {
        "multiselect": Multiselect,
        "multiselect-option": MultiselectOption,
        "app-button": Button
    },

    data() {

        let vigenciaActual = new Date().getFullYear();
        let vigencias = [vigenciaActual, vigenciaActual - 1];

        // Primer día del mes actual
        const fechaInicial = new Date();
        fechaInicial.setDate(1);
        const strFechaInicial = fechaInicial.toISOString().split("T")[0];

        // Último día del mes actual
        const fechaFinal = new Date(fechaInicial.getFullYear(), fechaInicial.getMonth() + 1, 0);
        const strFechaFinal = fechaFinal.toISOString().split("T")[0];

        return {
            currentController: null,

            isLoading: false,
            isModalTercero: false,
            isModalRps:false,
            isModalCuentasBancarias: false,
            isModalCuentaIva: false,
            isModalCuentaContable: false,
            indexCuenta: null,
            tipoCuenta: "",

            //Paginación
            intPagina: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            intTotalResultados: 0,
            selectPorPagina: 25,
            arrData: [],
            arrVigencias: vigencias,

            //Filtros
            strBuscar: "",
            strFechaFinal: new Date().toISOString().split("T")[0],
            strFechaInicial: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strCodigo: "",
            strCodigoCdp:"",
            strTercero: "",

            //Variables
            selectDestino: "",
            selectTipo: "T",
            selectRetenciones: "",
            arrMeses: [],
            arrRetenciones: [],
            arrTiposMovimiento: [],
            redondeoMiles: false,
            arrConsecutivos: [],
            errores: {},
            objForm: {
                consecutivo: "",
                fecha_inicial:strFechaInicial,
                fecha_final:strFechaFinal,
                fecha: new Date().toISOString().split("T")[0],
                forma: "transferencia",
                banco: { cuenta_banco: "", nombre: "" },
                tercero: { cedulanit: "", nombre: "" },
                concepto: "",
                retenciones: [],
                mes: new Date().getMonth() + 1,
                vigencia: new Date().getFullYear(),
                ajustes:false,
                total_pago:0,
                total_diferencia:0,

                //Obligaciones - cabecera
                tipo_movimiento: "",
                id_comprobante: "",
                medio_pago: "-1",
                anticipo: false,
                comision: false,
                selectipo: "rp",
                rp: "",
                servicio: "",
                cdp: "",
                detalle_cdp: "",
                detalle_egreso: "",
                valor_rp: 0,
                saldo_rp: 0,
                pagos_anteriores: 0,
                valor: 0,
                base: 0,
                iva: 0,
                iva_descontable: "1",
                iva_cuenta_descontable: "",

                //Obligaciones - detalle y pestañas
                detalle: [],
                totalc: 0,
                letras: "",
                retencion: "",
                nretencion: "",
                variableBase: 0,
                idDestinoCompra: "",
                manual: true,
                porcentaje: 0,
                vporcentaje: 0,
                vporcentajeBloqueado: false,
                descuentos: [],
                totaldes: 0,
                cuentapagar: "",
                valorretencion: 0,
                valoregreso: 0,
                valorcheque: 0,
                pagosAutorizados: [],
                sumarauto: 0,
                saldoauto: 0,
                pagosAnteriores: [],
                sumarbase: 0,
            },
        }
    },

    async mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 2) {
            this.getDatos();
        } else if (intPageVal == 3) {
            this.getSearch(1, "buscar");
        } else {
            this.getDatosIniciales();
        }
    },

    methods: {
        save: async function () {
            const vue = this;
            Swal.fire({
                title: "¿Estás segur@ de guardar?",
                text: "",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "No, cancelar"
            }).then(async function (result) {
                if (result.isConfirmed) {

                    vue.isLoading = true;
                    const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/guardar", { method: "POST", body: JSON.stringify(vue.objForm) });
                    const objData = await response.json();
                    vue.isLoading = false;

                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        if(objData.id){
                            setTimeout(function () {
                                window.location.reload();
                            }, 1500);
                        }
                    } else {
                        vue.errores = objData.errores ? objData.errores : [];
                        Swal.fire("Error", objData.msg, "error");
                    }
                }
            });
        },

        getDatos: async function () {
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo", codigo);
            formData.append("tipo_egreso", this.intTipoEgreso);
            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/getDatos", { method: "POST", body: formData });
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                this.objForm = objData.data;
                this.objForm.total_pago = this.objForm.valor;
                this.objForm.ajustes = this.objForm.ajustes == 1 ? true : false;
                this.arrMeses = objData.meses;
                this.arrConsecutivos = objData.consecutivos;
            } else {
                window.location.href = base_url + "/tesoreria/pagos/terceros/ver/" + objData.consecutivo;
            }
        },

        getDatosIniciales: async function () {
            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getDatosIniciales");
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                this.arrTiposMovimiento = objData.tiposMovimiento;
                this.arrRetenciones = objData.retenciones;
                this.redondeoMiles = objData.redondeoMiles;
                this.objForm.cuentapagar = objData.cuentapagar;
                this.objForm.idcomp = objData.idcomp;
                this.objForm.vigencia = objData.vigencia;
                this.objForm.fecha = objData.fecha;
                const tipo201 = this.arrTiposMovimiento.find(e => e.codigo == "201");
                this.objForm.tipomovimiento = tipo201 ? "201" : (this.arrTiposMovimiento[0] ? this.arrTiposMovimiento[0].codigo : "");
            }
        },

        selectItem: async function (data, type = "") {
            if (type == "tercero") {
                this.objForm.tercero = data;
                this.isModalTercero = false;
            } else if (type == "rps") {
                const formData = new FormData();
                formData.append("rp",data.rp);

                this.isLoading = true;
                const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getRp", { method: "POST", body: formData });
                const objData = await response.json();
                this.isLoading = false;

                console.log(objData);
                /* this.objForm.rp = data; */
                this.isModalRps = false;
            }
        },

        getSearch: async function (intPagina = 1, tipoBusqueda = "buscar", inputBusqueda = "") {

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("fecha_inicial", this.strFechaInicial);
            formData.append("fecha_final", this.strFechaFinal);
            formData.append("codigo", this.strCodigo);
            formData.append("codigo_cdp", this.strCodigoCdp);
            formData.append("tercero", this.strTercero);
            formData.append("tipo", tipoBusqueda);
            formData.append("buscar", strBuscar);

            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getBuscar", { method: "POST", body: formData });
            const objData = await response.json();
            this.isLoading = false;

            this.arrData = objData.data;
            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;

            this.getBotones();
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        addItem: function () {
            const vueContext = this;
            const arrSelectRet = this.selectRetenciones.split("-");
            if (this.selectRetenciones == "") {
                this.objForm.retenciones = JSON.parse(JSON.stringify(this.filterRetenciones));
            } else {
                if (vueContext.objForm.retenciones.length > 0) {
                    let flag = true;
                    for (let i = 0; i < vueContext.objForm.retenciones.length; i++) {
                        const element = vueContext.objForm.retenciones[i];

                        if (element.codigo == arrSelectRet[1] && element.sigla == arrSelectRet[0]) {
                            flag = false;
                            break;
                        }
                    }
                    if (flag) {
                        vueContext.objForm.retenciones.push(
                            vueContext.filterRetenciones.filter(e => e.codigo == arrSelectRet[1] && e.sigla == arrSelectRet[0])[0]
                        );
                    }
                } else {
                    vueContext.objForm.retenciones.push(
                        vueContext.filterRetenciones.filter(e => e.codigo == arrSelectRet[1] && e.sigla == arrSelectRet[0])[0]
                    );
                }
            }

            this.calcular();
        },

        delItem: function (codigo) {
            let index = this.objForm.retenciones.findIndex(e => e.codigo == codigo);
            this.objForm.retenciones.splice(index, 1);
            this.calcular();
        },

        calcular: async function () {
            if (this.currentController) {
                this.currentController.abort();
            }

            this.currentController = new AbortController();
            const { signal } = this.currentController;

            this.isLoading = true;
            //Solo se envían los datos necesarios para calcular; el detalle de cálculos anteriores no se necesita
            //y reenviarlo hacía crecer la petición con cada ítem agregado.
            const objPayload = {
                ...this.objForm,
                retenciones: this.objForm.retenciones.map(({ detalle, total, valor, cuenta, cc, consecutivo, ...item }) => item)
            };
            try {
                const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/calcular", { method: "POST", body: JSON.stringify(objPayload), signal });
                const objData = await response.json();
                this.isLoading = false;

                this.objForm.retenciones = objData.info;
                this.objForm.total_pago = objData.total_pago;
                this.objForm.total_diferencia = objData.total_diferencia;
            } catch (error) {
                //Una petición cancelada por un cálculo más reciente no debe quitar el estado de carga
                if (error.name !== "AbortError") {
                    this.isLoading = false;
                    console.error(error);
                }
            }
        },

        //Métodos del formulario de egreso CCPET
        validar: async function () {
            if (this.objForm.anticipo) {
                this.objForm.iva = 0;
                this.calcularpago();
            }
            if (this.objForm.retencion != "") {
                await this.calcularRetencion();
            }
        },

        cambiaFecha: function () {
            const anio = parseInt(this.objForm.fecha.split("-")[0]);
            if (anio) {
                this.objForm.vigencia = anio;
            }
        },

        resetRp: function () {
            Object.assign(this.objForm, {
                rp: "",
                servicio: "",
                cdp: "",
                detallecdp: "",
                detallegreso: "",
                tercero: { cedulanit: "", nombre: "" },
                valorrp: 0,
                saldorp: 0,
                valor: 0,
                base: 0,
                detalle: [],
                totalc: 0,
                letras: "",
                descuentos: [],
                totaldes: 0,
                valoregreso: 0,
                valorretencion: 0,
                valorcheque: 0,
                pagosAutorizados: [],
                sumarauto: 0,
                saldoauto: 0,
                pagosAnteriores: [],
                sumarbase: 0,
                idDestinoCompra: ""
            });
        },

        refrescar: function () {
            this.resetRp();
            this.errores = {};
        },

        buscarp: async function () {
            const intRp = parseInt(this.objForm.rp);
            if (!intRp) {
                return;
            }
            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getRp", {
                method: "POST",
                body: JSON.stringify({
                    rp: intRp,
                    vigencia: this.objForm.vigencia,
                    selectipo: this.objForm.selectipo,
                    servicio: this.objForm.servicio,
                    iva: this.objForm.iva
                })
            });
            const objData = await response.json();
            this.isLoading = false;

            if (objData.status) {
                Object.assign(this.objForm, objData.data);
                this.errores = {};
                if (objData.alertas && objData.alertas.length > 0) {
                    Swal.fire("Atención", objData.alertas.join("\n"), "warning");
                }
            } else {
                this.resetRp();
                Swal.fire("Error", objData.msg, "error");
            }
        },

        calcularRetencion: async function () {
            if (this.objForm.retencion == "") {
                this.objForm.porcentaje = 0;
                this.objForm.vporcentaje = 0;
                this.objForm.vporcentajeBloqueado = false;
                return;
            }
            const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/calcularRetencion", {
                method: "POST",
                body: JSON.stringify({
                    retencion: this.objForm.retencion,
                    manual: this.objForm.manual,
                    base: this.objForm.base,
                    iva: this.objForm.iva,
                    vporcentaje: this.objForm.vporcentaje
                })
            });
            const objData = await response.json();
            if (objData.status) {
                this.objForm.nretencion = objData.nretencion;
                this.objForm.porcentaje = objData.porcentaje;
                this.objForm.vporcentaje = objData.vporcentaje;
                this.objForm.variableBase = objData.variableBase;
                this.objForm.vporcentajeBloqueado = objData.bloqueado;
            } else {
                Swal.fire("Error", objData.msg, "error");
            }
        },

        agregardetalled: function () {
            const objForm = this.objForm;
            if (objForm.retencion == "") {
                Swal.fire("Error", "Seleccione una retención o descuento.", "error");
                return;
            }
            objForm.descuentos.push({
                ddescuentos: objForm.retencion,
                dndescuentos: objForm.nretencion,
                dporcentajes: objForm.porcentaje,
                ddesvalores: objForm.vporcentaje,
                dbases: objForm.variableBase,
                dmanual: objForm.manual ? objForm.variableBase : ""
            });
            objForm.retencion = "";
            objForm.porcentaje = 0;
            objForm.vporcentaje = 0;
            objForm.vporcentajeBloqueado = false;
            this.actualizarTotalesRetencion();
        },

        actualizarTotalesRetencion: function () {
            const objForm = this.objForm;
            objForm.totaldes = objForm.descuentos.reduce((total, e) => total + parseDecimal(e.ddesvalores), 0);
            objForm.valorretencion = objForm.totaldes;
            objForm.valorcheque = parseDecimal(objForm.valoregreso) - objForm.totaldes;
        },

        calcularpago: function () {
            const valor = parseDecimal(this.objForm.valor);
            const iva = parseDecimal(this.objForm.iva);
            this.objForm.base = valor - iva;
        },

        calcularValor: function (index) {
            const item = this.objForm.descuentos[index];
            let valor = Math.round(parseDecimal(item.dbases) * parseDecimal(item.dporcentajes) / 100);
            item.ddesvalores = this.redondeoMiles ? Math.round(valor / 1000) * 1000 : valor;
            this.actualizarTotalesRetencion();
        },

        eliminard: function (index) {
            this.objForm.descuentos.splice(index, 1);
            this.actualizarTotalesRetencion();
        },

        sumatotal: function () {
            const lista = this.objForm.pagosAutorizados.filter(e => e.agrega);
            this.objForm.sumarauto = lista.reduce((total, e) => total + parseDecimal(e.valauto), 0);
            this.objForm.saldoauto = lista.reduce((total, e) => total + parseDecimal(e.salauto), 0);
        },

        sumapagosant: function () {
            const lista = this.objForm.pagosAnteriores.filter(e => e.pagos);
            this.objForm.sumarbase = lista.reduce((total, e) => total + parseDecimal(e.pvalores), 0);
        },

        showTab: function (tab) {
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab - 1].classList.add("active");
            tabsContent[tab - 1].classList.add("active")
        },

        nextItem: function (type,tipo="") {
            let id = this.objForm.consecutivo;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next" && this.arrConsecutivos[++index]) {
                id = this.arrConsecutivos[index++].id;
            } else if (type == "prev" && this.arrConsecutivos[--index]) {
                id = this.arrConsecutivos[index--].id;
            }

            if(tipo == "contabilidad"){
                window.location.href = base_url + '/contabilidad/herramientas/pago-recaudo-terceros/ver/' + id;
            }else{
                window.location.href = base_url + '/tesoreria/pagos/terceros/ver/' + id;
            }
        },

        pdf: function (id) {
            window.open(base_url + "/tesoreria/pagos/terceros/pdf/" + id, '_blank');
        },

        view: function (id,tipo="") {
            if(tipo == "contabilidad"){
                window.location.href = base_url + '/contabilidad/herramientas/pago-recaudo-terceros/ver/' + id;
            }else{
                window.location.href = base_url + '/tesoreria/pagos/terceros/ver/' + id;
            }
        },

        del: function (id) {
            const vueObj = this;
            Swal.fire({
                title: "¿Esta seguro de anular?",
                text: "",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "Sí, anular",
                cancelButtonText: "No, cancelar"
            }).then(async function (result) {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append("id", id);
                    vueObj.isLoading = true;
                    const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/delDatos", { method: "POST", body: formData });
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        vueObj.getSearch(vueObj.intPagina, "buscar");
                    }
                }
            });
        },
    },
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.config.globalProperties.$parseDecimal = parseDecimal;
App.mount("#myapp");
