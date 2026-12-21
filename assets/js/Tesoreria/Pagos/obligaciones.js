import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import { formatNumber, cleanFormatNumber, parseDecimal, exportarPost } from "../../utils/generales.js?v=1.0.1";
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const app = {
    components: {
        "multiselect": Multiselect,
        "multiselect-option": MultiselectOption,
        "app-button": Button
    },

    data() {
        // Primer día del mes actual
        const fechaInicial = new Date();
        fechaInicial.setDate(1);
        const strFechaInicial = fechaInicial.toISOString().split("T")[0];

        // Último día del mes actual
        const fechaFinal = new Date(fechaInicial.getFullYear(), fechaInicial.getMonth() + 1, 0);
        const strFechaFinal = fechaFinal.toISOString().split("T")[0];

        return {
            currentController: null,
            intTipoPagina: 0,
            strGuardado: "",

            isLoading: false,
            isModalTercero: false,
            isModalRps:false,
            isModalCuentasContables: false,

            //Paginación
            intPagina: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            intTotalResultados: 0,
            selectPorPagina: 25,
            arrBotones: [],
            arrData: [],

            //Filtros
            strBuscar: "",
            strFechaFinal: new Date().toISOString().split("T")[0],
            strFechaInicial: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strCodigo: "",
            strCodigoCdp:"",
            strRp: "",
            strTercero: "",
            strEstado: "",

            //Variables
            selectRetencion: "",
            arrRetenciones: [],
            tipoCuenta:"",
            intAuto:true,
            intPorcentaje:0,
            arrTiposMovimiento: [],
            redondeoMiles: false,
            arrConsecutivos: [],
            alertas:[],
            rpCargado: "",
            indexCuenta:"",
            objRetencion:{
                codigo:"",
                id:"",
                nombre:"",
                porcentaje:0,
                valor:0,
                base:0,
                base_formato:"$0",
                valor_formato:"$0",
                auto:true,
            },

            errores: {},
            objForm: {
                consecutivo: "",
                fecha_inicial:strFechaInicial,
                fecha_final:strFechaFinal,
                fecha: new Date().toISOString().split("T")[0],
                tercero: { cedulanit: "", nombre: "" },
                concepto: "",
                retenciones: [],

                tipo_movimiento: "",
                medio_pago: "",
                anticipo: false,
                comision: false,
                rp:"",
                cdp:"",
                objeto:"",
                detalle:[],
                pagos_anteriores:[],
                descuentos:[],
                pagos_vigencia_formato:"$0",
                iva_formato: "$0",
                pagos_vigencia:0,
                iva: "",
                valor_rp: 0,
                saldo_rp: 0,
                valor: 0,
                base: 0,
                iva_descontable: "1",
                iva_cuenta_descontable: "",
                estado: "",
            },
        }
    },

    async mounted() {
        const intPageVal = this.$refs.pageType.value;
        this.intTipoPagina = Number(intPageVal);
        protegerSalida(() => this.hayCambios);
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

            if (!vue.validarRubrosDetalle()) {
                vue.showTab(1);
                Swal.fire("Error", "Por favor, revise los valores de los rubros en la pestaña de orden de pago.", "error");
                return;
            }

            if (!vue.validarPagosAnteriores()) {
                vue.showTab(2);
                Swal.fire("Error", "Por favor, revise los montos en la pestaña de pagos anteriores.", "error");
                return;
            }

            const esEdicion = Boolean(vue.objForm.consecutivo);
            Swal.fire({
                title: esEdicion ? "¿Estás segur@ de actualizar?" : "¿Estás segur@ de guardar?",
                text: "",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: esEdicion ? "Sí, actualizar" : "Sí, guardar",
                cancelButtonText: "No, cancelar"
            }).then(async function (result) {
                if (result.isConfirmed) {
                    vue.objForm["total_base"] = vue.totalBase;
                    vue.isLoading = true;
                    const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/guardar", { method: "POST", body: JSON.stringify(vue.objForm) });
                    const objData = await response.json();
                    vue.isLoading = false;

                    if (objData.status) {
                        vue.errores = {};
                        Swal.fire(esEdicion ? "Actualizado" : "Guardado", objData.msg, "success");
                        if (esEdicion) {
                            vue.getDatos();
                        } else if (objData.id) {
                            permitirSalida();
                            setTimeout(function () {                                window.location.href = base_url + "/tesoreria/pagos/obligaciones/ver/" + objData.id;
                            }, 1500);
                        }
                    } else {
                        vue.errores = objData.errores ? objData.errores : {};
                        if (objData.errores && objData.errores.orden_pago) {
                            vue.objForm.detalle = objData.errores.orden_pago;
                        }
                        if (objData.errores && objData.errores.pagos_anteriores_detalle) {
                            vue.objForm.pagos_anteriores = objData.errores.pagos_anteriores_detalle;
                        }
                        Swal.fire("Error", objData.msg, "error");
                    }
                }
            });
        },

        getDatos: async function () {
            const codigo = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("codigo", codigo);
            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getDatos", { method: "POST", body: formData });
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                this.objForm = objData.data;
                this.rpCargado = String(objData.data.rp || "");
                this.arrRetenciones = objData.retenciones || [];
                this.redondeoMiles = Boolean(objData.redondeoMiles);
                this.alertas = objData.alertas || [];
                this.arrConsecutivos = objData.consecutivos || [];
                this.strGuardado = this.huellaFormulario;
            } else if (objData.consecutivo) {
                window.location.href = base_url + "/tesoreria/pagos/obligaciones/ver/" + objData.consecutivo;
            } else {
                window.location.href = base_url + "/tesoreria/pagos/obligaciones/buscar";
            }
        },

        getDatosIniciales: async function () {
            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getDatosIniciales");
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                this.arrRetenciones = objData.retenciones;
                this.redondeoMiles = Boolean(objData.redondeoMiles);
                this.objForm.cuentapagar = objData.cuentapagar;
                this.objForm.idcomp = objData.idcomp;
                this.objForm.vigencia = objData.vigencia;
                this.objForm.fecha = objData.fecha;
                const tipo201 = this.arrTiposMovimiento.find(e => e.codigo == "201");
                this.objForm.tipomovimiento = tipo201 ? "201" : (this.arrTiposMovimiento[0] ? this.arrTiposMovimiento[0].codigo : "");
            }
        },

        cargarRp: async function (rpValor) {
            const rpStr = String(rpValor || "").trim();
            if (!rpStr) return;

            // Loading another RP replaces what was already entered for the loaded one.
            if (this.rpCargado !== "" && this.strGuardado !== "" && this.huellaFormulario !== this.strGuardado && !(await confirmarDescartar(true))) {
                this.objForm.rp = this.rpCargado;
                return;
            }

            const formData = new FormData();
            formData.append("rp", rpStr);
            if (this.objForm.consecutivo) {
                formData.append("id_orden", this.objForm.consecutivo);
            }

            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getRp", { method: "POST", body: formData });
            const objData = await response.json();
            this.isLoading = false;

            if (!objData.status) {
                this.objForm.rp = this.rpCargado;
                Swal.fire("Atención!", objData.msg || "No se encontró el RP.", "warning");
                return;
            }

            this.errores = {};
            this.alertas = objData.alertas || [];
            this.rpCargado = String(objData.data.rp || rpStr);

            if (this.objForm.consecutivo) {
                this.objForm = {
                    ...objData.data,
                    consecutivo: this.objForm.consecutivo,
                    fecha: this.objForm.fecha,
                    estado: this.objForm.estado,
                    medio_pago: this.objForm.medio_pago,
                    anticipo: this.objForm.anticipo,
                    comision: this.objForm.comision,
                    objeto_orden: this.objForm.objeto_orden || objData.data.objeto_orden,
                };
            } else {
                let medioPagoRp = String(objData.data.medio_pago || "").trim();
                if (!medioPagoRp && Array.isArray(objData.data.detalle) && objData.data.detalle.length > 0) {
                    const mpRaw = String(objData.data.detalle[0].medio_pago || "").trim().toUpperCase();
                    if (mpRaw === "CSF" || mpRaw === "1") {
                        medioPagoRp = "1";
                    } else if (mpRaw === "SSF" || mpRaw === "2") {
                        medioPagoRp = "2";
                    }
                }

                this.objForm = {
                    ...objData.data,
                    consecutivo: "",
                    fecha: this.objForm.fecha || objData.data.fecha,
                    medio_pago: medioPagoRp || this.objForm.medio_pago || "",
                    anticipo: Boolean(this.objForm.anticipo),
                    comision: Boolean(this.objForm.comision),
                    estado: "",
                };
            }
            this.strGuardado = this.huellaFormulario;
        },

        buscarRp: async function () {
            if (this.isLoading) {
                return;
            }
            const rpStr = String(this.objForm.rp || "").trim();
            if (!rpStr || rpStr === this.rpCargado) {
                return;
            }
            await this.cargarRp(rpStr);
        },

        selectItem: async function (data, type = "") {
            if (type == "tercero") {
                this.objForm.tercero = data;

                const formData = new FormData();
                formData.append("tercero",this.objForm.tercero.cedulanit);

                this.isLoading = true;
                const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getAlertas", { method: "POST", body: formData });
                const objData = await response.json();
                this.isLoading = false;

                this.alertas = objData;

                this.isModalTercero = false;
            } else if (type == "rps") {
                await this.cargarRp(data.rp);
                this.isModalRps = false;
            } else if(type == "cuentas_contables"){
                this.isModalCuentasContables = false;

                if(this.tipoCuenta == "descontable"){
                    this.objForm.iva_cuenta_descontable = data.cuenta;
                }else{
                    const detalle = this.objForm.detalle;
                    const index = this.indexCuenta;
                    const tipoCuenta = "cuenta_"+this.tipoCuenta;
                    
                    detalle[index].cuenta_destino[tipoCuenta] = data.cuenta;
                }
            }
        },

        getSearch: async function (intPagina = 1, tipoBusqueda = "buscar", inputBusqueda = "") {

            if (this.currentController) {
                this.currentController.abort();
            }

            this.currentController = new AbortController();
            const { signal } = this.currentController;

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("fecha_inicial", this.strFechaInicial);
            formData.append("fecha_final", this.strFechaFinal);
            formData.append("codigo", this.strCodigo);
            formData.append("codigo_cdp", this.strCodigoCdp);
            formData.append("rp", this.strRp);
            formData.append("estado", this.strEstado);
            formData.append("tercero", this.strTercero);
            formData.append("tipo", tipoBusqueda);
            formData.append("buscar", strBuscar);

            this.isLoading = true;
            try {
                const response = await fetch(
                    base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/getBuscar", { 
                    method: "POST", 
                    body: formData,
                    signal 
                });
                const objData = await response.json();
                this.isLoading = false;

                this.arrData = objData.data || [];
                this.intInicioPagina = objData.start_page || 1;
                this.intTotalBotones = objData.limit_page || 1;
                this.intTotalPaginas = objData.total_pages || 1;
                this.intTotalResultados = objData.total_records || 0;

                this.getBotones();
            } catch (error) {
                if (error.name !== "AbortError") {
                    this.isLoading = false;
                }
            }
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        addItem: function () {
            if(this.selectRetencion == ""){
                Swal.fire("Atención!","Debe seleccionar una retención / descuento","warning")
                return false;
            }
            
            const retenciones = this.objForm.descuentos;
            const id = this.objRetencion.id;
            const valid = retenciones.filter(function(e){return e.id == id}).length > 0;

            if(valid){
                Swal.fire("Atención!","La retención / descuento ya fue agregada, intente con otra.","warning");
                return false;
            }

            this.calcularRetencion("auto",this.objRetencion);
            this.objForm.descuentos.push({...this.objRetencion});
        },

        aplicaBaseIva: function (retencion) {
            if (!retencion) return false;
            if (retencion.iva !== undefined && retencion.iva !== null && retencion.iva !== "") {
                return String(retencion.iva) === "1" || retencion.iva === true;
            }
            const encontrada = (this.arrRetenciones || []).find(
                (e) => String(e.id) === String(retencion.id)
            );
            return encontrada ? String(encontrada.iva) === "1" : false;
        },

        getBaseRetencion: function (retencion) {
            if (this.aplicaBaseIva(retencion)) {
                return parseFloat(parseDecimal(this.objForm.iva)) || 0;
            }
            return parseFloat(parseDecimal(this.totalBase)) || 0;
        },

        onSelectRetencion:function(){
            const codigo = this.selectRetencion;
            if (!codigo) {
                this.objRetencion = {};
                return;
            }

            const encontrada = this.arrRetenciones.find((e) => String(e.id) === String(codigo));
            if (!encontrada) return;

            this.objRetencion = {
                ...encontrada,
                nombre: `${encontrada.codigo} - ${encontrada.nombre}`,
                base: this.getBaseRetencion(encontrada),
                valor: 0
            };

            this.calcularRetencion("auto",this.objRetencion);
        },

        redondearRetencion: function (valor) {
            if (!valor || valor <= 0) return 0;
            const valorEntero = Math.round(valor);
            return this.redondeoMiles ? Math.round(valorEntero / 1000) * 1000 : valorEntero;
        },

        calcularRetencion: function (tipo, data) {
            if (!data || data.id === "" || data.valor < 0) return;

            const porcentaje = (parseFloat(data.porcentaje) || 0) / 100;

            let base = parseFloat(parseDecimal(data.base)) || 0;
            let valor = parseFloat(parseDecimal(data.valor)) || 0;

            if (tipo === "base") {
                base = parseFloat(parseDecimal(data.base_formato)) || 0;
                valor = this.redondearRetencion(porcentaje * base);

                data.base = base;
                data.valor = valor;
                data.valor_formato = formatNumber(valor);
            } 
            else if (tipo === "valor") {
                valor = parseFloat(parseDecimal(data.valor_formato)) || 0;
                base = porcentaje > 0 ? valor / porcentaje : 0;

                data.valor = valor;
                data.base = base;
                data.base_formato = formatNumber(base);
            } 
            else if (tipo === "auto") {
                if (data.auto) {
                    base = this.getBaseRetencion(data);
                    valor = this.redondearRetencion(porcentaje * base);
                } else {
                    valor = parseFloat(parseDecimal(data.valor)) || 0;
                    base = porcentaje > 0 ? valor / porcentaje : 0;
                }

                data.base = base;
                data.valor = valor;
                data.base_formato = formatNumber(base);
                data.valor_formato = formatNumber(valor);
            }
        },

        updateBaseRete:function(){
            const descuentos = this.objForm.descuentos || [];

            for(let i=0;i < descuentos.length;i++){
                const data = descuentos[i];
                if(data["auto"]){
                    const base = this.getBaseRetencion(data);
                    const porcentaje = (parseFloat(data.porcentaje) || 0) / 100;
                    const valor = this.redondearRetencion(porcentaje * base);

                    data.base = base;
                    data.valor = valor;
                    data.base_formato = formatNumber(base);
                    data.valor_formato = formatNumber(valor);
                    descuentos[i] = data;
                }
            }

            if (this.objRetencion && this.objRetencion.id && this.objRetencion.auto) {
                this.calcularRetencion("auto", this.objRetencion);
            }
        },

        delItem: function (id) {
            let index = this.objForm.descuentos.findIndex(e => e.id == id);
            this.objForm.descuentos.splice(index, 1);
        },

        onChangeCuentaDebito: function (data) {
            if (!data || !data.cuenta_destino) return;
            const seleccionada = String(data.cuenta_destino.debito_seleccionada || "");
            const cuentas = Array.isArray(data.cuenta_destino.cuentas) ? data.cuenta_destino.cuentas : [];
            const match = cuentas.find((c) => String(c.cuenta_debito || "") === seleccionada);
            if (match && match.cuenta_credito !== undefined) {
                data.cuenta_destino.credito_seleccionada = match.cuenta_credito;
            } else if (!seleccionada && cuentas.length > 0) {
                data.cuenta_destino.credito_seleccionada = cuentas[0].cuenta_credito || "";
            }
        },

        formatInputNumber:function(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
        },

        validarRubroSaldo: function (data) {
            if (!data) return true;

            if (!data.errores || typeof data.errores !== "object") {
                data.errores = { debito: [], credito: [], saldo: [] };
            }

            const errores = [];
            const valor = parseFloat(parseDecimal(data.saldo));
            const saldoActual = parseFloat(parseDecimal(
                data.saldo_actual !== undefined ? data.saldo_actual : data.saldo
            ));
            const esUnicoRubro = Array.isArray(this.objForm.detalle) && this.objForm.detalle.length === 1;

            if (isNaN(valor) || valor < 0) {
                errores.push("El valor no puede ser menor a cero.");
            } else if (esUnicoRubro && valor <= 0) {
                errores.push("El valor debe ser mayor a cero.");
            } else if (!isNaN(saldoActual) && valor > saldoActual) {
                errores.push(`El valor debe ser menor o igual al saldo actual (${formatNumber(parseDecimal(saldoActual))}).`);
            }

            data.errores.saldo = errores;
            this.actualizarErroresDetalle();
            return errores.length === 0;
        },

        actualizarErroresDetalle: function () {
            const detalle = this.objForm.detalle || [];
            const tieneErroresSaldo = detalle.some(
                (item) => item && item.errores && Array.isArray(item.errores.saldo) && item.errores.saldo.length > 0
            );
            const totalInvalido = detalle.length > 0 && parseFloat(parseDecimal(this.totalOrden)) <= 0;

            const mensajesExistentes = this.errores && this.errores.detalle
                ? Object.values(this.errores.detalle).filter(
                    (msg) =>
                        msg &&
                        msg !== "Algunos valores de los rubros son mayores a su saldo." &&
                        msg !== "Algunos valores de los rubros no son válidos." &&
                        msg !== "Algunos valores de los rubros superan el saldo actual o no son válidos." &&
                        msg !== "El valor total de la orden de pago debe ser mayor a cero."
                )
                : [];

            if (tieneErroresSaldo) {
                mensajesExistentes.push("Algunos valores de los rubros superan el saldo actual o no son válidos.");
            }
            if (totalInvalido) {
                mensajesExistentes.push("El valor total de la orden de pago debe ser mayor a cero.");
            }

            if (mensajesExistentes.length > 0 || (this.errores && this.errores.detalle)) {
                this.errores = {
                    ...this.errores,
                    detalle: mensajesExistentes
                };
            }
        },

        validarRubrosDetalle: function () {
            const detalle = this.objForm.detalle || [];
            let esValido = true;

            for (let i = 0; i < detalle.length; i++) {
                if (!this.validarRubroSaldo(detalle[i])) {
                    esValido = false;
                }
            }

            if (detalle.length > 0 && parseFloat(parseDecimal(this.totalOrden)) <= 0) {
                esValido = false;
            }

            this.actualizarErroresDetalle();
            return esValido;
        },

        puedeAmortizarPagoAnterior: function (data) {
            if (!data) return false;
            return !this.objForm.anticipo || Boolean(data.anticipo);
        },

        onChangeAnticipo: function () {
            if (this.objForm.anticipo && Array.isArray(this.objForm.pagos_anteriores)) {
                for (let i = 0; i < this.objForm.pagos_anteriores.length; i++) {
                    const pago = this.objForm.pagos_anteriores[i];
                    if (!pago.anticipo) {
                        pago.pagos = false;
                        pago.errores = [];
                        if (pago.valor_maximo !== undefined) {
                            pago.valor = pago.valor_maximo;
                            pago.valor_formato = formatNumber(parseDecimal(pago.valor_maximo));
                        }
                    }
                }
                this.actualizarErroresPagosAnteriores();
                this.updateBaseRete();
            }
        },

        validarPagoAnterior: function (data) {
            if (!data) return true;

            if (!data.pagos) {
                data.errores = [];
                this.actualizarErroresPagosAnteriores();
                return true;
            }

            if (!this.puedeAmortizarPagoAnterior(data)) {
                data.errores = ["Solo se pueden amortizar pagos anteriores marcados como anticipo."];
                this.actualizarErroresPagosAnteriores();
                return false;
            }

            const errores = [];
            const valor = parseFloat(parseDecimal(data.valor));
            const valorMaximo = parseFloat(parseDecimal(
                data.valor_maximo !== undefined ? data.valor_maximo : data.valor
            ));

            if (isNaN(valor) || valor <= 0) {
                errores.push("El monto debe ser mayor a cero.");
            }

            if (!isNaN(valor) && !isNaN(valorMaximo) && valor > valorMaximo) {
                errores.push(`El monto no puede superar el total de ${formatNumber(parseDecimal(valorMaximo))}.`);
            }

            data.errores = errores;
            this.actualizarErroresPagosAnteriores();
            return errores.length === 0;
        },

        actualizarErroresPagosAnteriores: function () {
            const pagos = this.objForm.pagos_anteriores || [];
            const tieneErrores = pagos.some(
                (pago) => pago.pagos && Array.isArray(pago.errores) && pago.errores.length > 0
            );

            if (!tieneErrores && this.errores && this.errores.pagos_anteriores) {
                this.errores.pagos_anteriores = [];
            }
        },

        validarPagosAnteriores: function () {
            const pagos = this.objForm.pagos_anteriores || [];
            let esValido = true;

            for (let i = 0; i < pagos.length; i++) {
                const validoItem = this.validarPagoAnterior(pagos[i]);
                if (!validoItem) {
                    esValido = false;
                }
            }

            if (!esValido) {
                this.errores = {
                    ...this.errores,
                    pagos_anteriores: ["Algunos valores de pagos anteriores no son válidos."]
                };
            } else if (this.errores && this.errores.pagos_anteriores) {
                this.errores.pagos_anteriores = [];
            }

            return esValido;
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

        nextItem: async function (type = "") {
            let id = this.objForm.consecutivo;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next") {
                if (index >= 0 && this.arrConsecutivos[index + 1]) {
                    id = this.arrConsecutivos[index + 1].id;
                } else {
                    return;
                }
            } else if (type == "prev") {
                if (index > 0 && this.arrConsecutivos[index - 1]) {
                    id = this.arrConsecutivos[index - 1].id;
                } else {
                    return;
                }
            }

            if (!id) return;
            if (!(await confirmarDescartar(this.hayCambios))) {
                this.objForm.consecutivo = this.$refs.intConsecutivo.value;
                return;
            }
            permitirSalida();
            window.location.href = base_url + '/tesoreria/pagos/obligaciones/ver/' + id;
        },

        exportData: function (tipo = "excel") {
            if (this.intTotalResultados === 0 || this.arrData.length === 0) {
                Swal.fire("Atención!", "No puede exportar sin datos.", "warning");
                return false;
            }

            const filtros = {
                buscar: this.strBuscar,
                rp: this.strRp,
                tercero: this.strTercero,
                fecha_inicial: this.strFechaInicial,
                fecha_final: this.strFechaFinal,
                estado: this.strEstado
            };

            const url = tipo === "pdf"
                ? base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/pdfBuscar"
                : base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/excelBuscar";

            exportarPost(url, filtros);
        },

        pdf: function (id) {
            window.open(base_url + "/tesoreria/pagos/obligaciones/pdf/" + id, '_blank');
        },

        view: function (id) {
            window.location.href = base_url + '/tesoreria/pagos/obligaciones/ver/' + id;
        },

        del: function (id) {
            const vueObj = this;
            Swal.fire({
                title: "¿Estás segur@ de anular?",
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
                    const response = await fetch(base_url + "/Tesoreria/Pagos/Obligaciones/Obligaciones/delDatos", { method: "POST", body: formData });
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if (objData.status) {
                        Swal.fire("Estado actualizado", objData.msg, "success");
                        if (vueObj.$refs.pageType && vueObj.$refs.pageType.value == 2) {
                            vueObj.objForm.estado = "N";
                        } else {
                            vueObj.getSearch(vueObj.intPagina, "buscar");
                        }
                    } else {
                        Swal.fire("Error", objData.msg, "error");
                    }
                }
            });
        },
    },

    computed:{
        /** Everything the user can change in the form (not the RP, which loads the rest). */
        huellaFormulario: function () {
            const f = this.objForm;
            return huella({
                fecha: f.fecha,
                medio_pago: f.medio_pago,
                anticipo: f.anticipo,
                comision: f.comision,
                tercero: f.tercero ? f.tercero.cedulanit : "",
                objeto_orden: f.objeto_orden,
                pagos_vigencia: f.pagos_vigencia,
                iva: f.iva,
                iva_descontable: f.iva_descontable,
                iva_cuenta_descontable: f.iva_cuenta_descontable,
                detalle: (f.detalle || []).map((d) => [d.saldo, d.cuenta_destino]),
                pagos_anteriores: (f.pagos_anteriores || []).map((p) => [p.pagos, p.valor]),
                descuentos: (f.descuentos || []).map((d) => [d.id, d.base, d.valor, d.auto]),
            });
        },

        /**
         * Create: an RP, third party or withholding was entered. View: an active order differs from
         * the last load or save. Search and a non-active order have nothing to lose.
         */
        hayCambios: function () {
            const f = this.objForm;
            if (this.intTipoPagina === 1) {
                return String(f.rp || "").trim() !== "" || String(f.tercero ? f.tercero.cedulanit : "").trim() !== "" || f.descuentos.length > 0 || f.anticipo || f.comision;
            }
            return this.intTipoPagina === 2 && f.estado === "S" && this.strGuardado !== "" && this.huellaFormulario !== this.strGuardado;
        },

        totalPagosAnteriores:function(){
            let total = 0;
            const datos = this.objForm.pagos_anteriores;
            
            for(let i=0; i < datos.length;i++){
                let e = datos[i];
                if(e.pagos) total += parseFloat(e.valor);
            }

            return total;
        },

        totalSaldoActual:function(){
            let total = 0;
            const datos = this.objForm.detalle || [];

            for(let i=0; i < datos.length; i++){
                let e = datos[i];
                const saldoActual = e.saldo_actual !== undefined ? e.saldo_actual : e.saldo;
                total += parseFloat(parseDecimal(saldoActual)) || 0;
            }

            return total;
        },

        totalOrden:function(){
            let total = 0;
            const datos = this.objForm.detalle || [];
            
            for(let i=0; i < datos.length;i++){
                let e = datos[i];
                total += parseFloat(parseDecimal(e.saldo)) || 0;
            }

            return total;
        },

        totalBase:function(){
            let total = 
            ((parseFloat(parseDecimal(this.totalPagosAnteriores)) || 0) +
            (parseFloat(parseDecimal(this.totalOrden)) || 0) +
            (parseFloat(parseDecimal(this.objForm.pagos_vigencia)) || 0)) - 
            (parseFloat(parseDecimal(this.objForm.iva)) || 0);
            return total;
        },

        totalPago:function(){
            let total = parseFloat(this.totalOrden)-(parseFloat(this.totalRetenciones));
            return total
        },
        

        totalRetenciones:function(){
            let total = 0;
            const datos = this.objForm.descuentos;
            
            for(let i=0; i < datos.length;i++){
                let e = datos[i];
                total += parseFloat(e.valor);
            }

            return total;
        }
    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.config.globalProperties.$parseDecimal = parseDecimal;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
