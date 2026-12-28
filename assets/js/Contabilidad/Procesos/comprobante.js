import { viewFormatNumber } from "../../utils/generales.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../Components/multiselect/multiselect.js";
import { EstadoFormulario, confirmarDescartar, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

/** The type the Crear screen opens with: the voucher made by hand. */
const TIPO_MANUAL = "16";

const hoy = () => {
    const fecha = new Date();
    return [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
};

const app = ({
    components: {
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
    },
    data() {
        return {
            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            /* Crear */     
            selectTipoComprobante: [],
            arrTipoComprobantes: [],
            intConsecutivo: '',
            txtFecha: '',
            floatValorTotalDebito: '0',
            floatValorTotalCredito: '0',
            floatDiferencia: '0',
            txtConcepto: '',
            txtNumeroCuenta: '',
            txtNombreCuenta: '',
            txtSearchCuenta: '',
            timerBusquedaCuenta: null,
            arrCuentas: [],
            isModalCuentas: false,
            posicionCuenta: null,
            txtDocumentoTercero: '',
            txtNombreTercero: '',
            arrTerceros: [],
            isModalTercero: false,
            txtSearchTercero: '',
            timerBusquedaTercero: null,
            posicionTercero: null,
            selectCentroCosto: '',
            arrCentroCostos: [],
            txtDetalle: '',
            floatValorDebito: '0',
            floatValorDebitoFormat: '',
            floatValorCredito: '0',
            floatValorCreditoFormat: '',
            arrItems: [],
            /** The filled template chosen to be loaded. */
            objArchivo: null,
            isCabeceraOculta: false,
            /** The date the form opened with, to know if it was changed. */
            txtFechaInicial: '',
            /** The required fields left empty, in red until they are written. */
            arrFaltan: [],
            /** The value of the new line is what is missing to balance, not typed. */
            isValorPropuesto: false,
            isAgregandoLinea: false,
            /** Buscar: the row to type a new line was opened with its button. */
            isNuevaAbierta: false,
            /** The line just added, highlighted for a moment. */
            intLineaAgregada: null,
            /* Vista */
            /* Buscar */
            arrCategorias: [],
            selectCategoria: [],
            bloqueoEditar: '',
            txtFijo: '',
            puedeEditar: false,
            puedeAnular: false,
            txtGuardado: '',
            txtEstado: '1',
            arrConsecutivos: [],
            txtReversion: [],
            arrReversion: [],
            conciliacionCerrada: null,
            intPagina: 0,
            /** The category, type and number on screen as last loaded, to put them back when replacing the voucher is cancelled. */
            objCargado: null,
        }
    },
    computed: {
        isEditable() {
            return this.intPagina == 1 || this.bloqueoEditar == 'N';
        },
        /** The row to type a new line: always in Crear, in Buscar once opened. */
        isFilaNueva() {
            return this.intPagina == 1 || (this.isEditable && this.isNuevaAbierta);
        },
        /** An account or a value was typed and not added; what stayed from the line before does not count. */
        isLineaPendiente() {
            return this.isFilaNueva && (this.txtNumeroCuenta !== ''
                || (!this.isValorPropuesto && (Number(this.floatValorDebito) !== 0 || Number(this.floatValorCredito) !== 0)));
        },
        /** Whether the lines balance and, if not, what is missing. */
        objCuadre() {
            const diferencia = Number(this.floatDiferencia);
            if (Math.abs(diferencia) >= 0.005) {
                return { texto: (diferencia > 0 ? 'Falta crédito ' : 'Falta débito ') + viewFormatNumber(Math.abs(diferencia)), clase: 'badge badge-warning' };
            }
            return { texto: '✓ Cuadrado', clase: 'fw-bold text-success' };
        },
        /** Buscar: what can be done here, or why the voucher is only read. */
        strAyuda() {
            if (!this.objCargado) {
                return 'Elija la categoría y el tipo: se abre el último comprobante. Puede escribir otro número o pasar de uno a otro con las flechas.';
            }
            if (this.txtEstado != '1') {
                return 'Este comprobante está anulado: solo se puede consultar.';
            }
            if (this.arrReversion != '') {
                return 'Este comprobante tiene reversión: solo se puede consultar.';
            }
            if (this.conciliacionCerrada) {
                return 'Este comprobante está en una conciliación bancaria cerrada: solo se puede consultar.';
            }
            if (this.txtFijo != 'N') {
                return 'Este tipo de comprobante lo genera otro módulo: aquí solo se puede consultar.';
            }
            return this.puedeEditar ? 'Puede cambiar la fecha, el concepto y las líneas, y guardar.' : 'No tiene permiso para cambiar comprobantes: solo se puede consultar.';
        },
        /** Buscar: the Anular button of the toolbar. */
        isAnulable() {
            return this.objCargado !== null && this.txtFijo == 'N' && this.txtEstado == '1' && this.puedeAnular && !this.conciliacionCerrada;
        },
        /**
         * Crear: something was written in the header, the lines or the line being typed.
         * Buscar: an editable voucher differs from what was loaded or last saved, or a line is being typed.
         */
        hayCambios() {
            if (this.intPagina == 1) {
                return this.txtFecha !== this.txtFechaInicial || this.txtConcepto.trim() !== '' || this.arrItems.length > 0
                    || this.txtNumeroCuenta !== '' || this.txtDocumentoTercero !== '' || this.txtDetalle.trim() !== '';
            }
            return this.intPagina == 2 && this.isEditable && (this.isLineaPendiente || this.estadoComprobante() !== this.txtGuardado);
        },
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        this.intPagina = Number(intPageVal);
        protegerSalida(() => this.hayCambios);
        this.puedeEditar = this.$refs.puedeEditar?.value === '1';
        this.puedeAnular = this.$refs.puedeAnular?.value === '1';
        if(intPageVal == 2){
            this.getInitialSearch();
        }else if(intPageVal == 3){
            
        }else{
            this.getInitialData();
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        async getInitialData() {
            const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/getInitialData",{method:"POST"});
            const objData = await response.json();
            this.arrTipoComprobantes = objData.tipo_comprobantes;
            this.arrCentroCostos = objData.centro_costos;
            this.txtFecha = this.txtFechaInicial = hoy();
            if (this.arrTipoComprobantes.some((tipo) => tipo.codigo == TIPO_MANUAL)) {
                this.selectTipoComprobante = [TIPO_MANUAL];
                this.getConsecutivo();
            }
        },

        async getConsecutivo() {
            this.quitarFalta('tipo');
            if (this.selectTipoComprobante.length == 0) {
                return false;
            }

            let formData = new FormData();
            const tipoVal = Array.isArray(this.selectTipoComprobante) ? (this.selectTipoComprobante[0] ?? "") : this.selectTipoComprobante;
            formData.append("tipo_comprobante", tipoVal);
            const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/getConsecutivo",{method:"POST",body:formData});
            const objData = await response.json();
            this.intConsecutivo = objData.consecutivo;
        },

        async despliegaModal(type, posicion = null) {
            if (type == "Cuentas") {
                await this.getCuentasContables();
                this.posicionCuenta = posicion;
                this.isModalCuentas = true;
            } else if (type == "Terceros") {
                await this.getTerceros();
                this.posicionTercero = posicion;
                this.isModalTercero = true;
            }
        },

        async searchNombre(type, campo) {
            if (campo == "") {
                return false;
            }
            
            if (type == 'Cuenta') {
                let formData = new FormData();
                let cuentaContable = campo;
                formData.append("cuenta", cuentaContable);
                const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/nombreCuentaContable",{method:"POST",body:formData});
                const objData = await response.json();

                if (objData.status) {
                    this.txtNombreCuenta = objData.nombre;
                } else {
                    this.txtNumeroCuenta = this.txtNombreCuenta = "";
                    Swal.fire(objData.msg, "", "warning");
                }
            } else if (type == 'Tercero') {
                let formData = new FormData();
                let documento = campo;
                formData.append("documento", documento);
                const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/nombreTercero",{method:"POST",body:formData});
                const objData = await response.json();
                if (objData.status) {
                    this.txtNombreTercero = objData.nombre;
                } else {
                    this.txtDocumentoTercero = this.txtNombreTercero = "";
                    Swal.fire(objData.msg, "", "warning");
                }
            }
        },

        debounceSearch(timerProp, callback, delay = 400) {
            clearTimeout(this[timerProp]);
            this[timerProp] = setTimeout(() => {
                callback();
            }, delay);
        },

        // Manejador para Cuentas
        onSearchCuenta() {
            this.debounceSearch('timerBusquedaCuenta', () => {
                this.getCuentasContables(1);
            });
        },

        // Manejador para Terceros
        onSearchTercero() {
            this.debounceSearch('timerBusquedaTercero', () => { 
                this.getTerceros(1); 
            });
        },

        async getCuentasContables(intPagina = 1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            this.isLoading = true;
            formData.append("search", this.txtSearchCuenta);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);

            try {
                const response = await fetch(base_url + "/Contabilidad/Procesos/Comprobante/cuentasContables", {
                    method: "POST",
                    body: formData
                });
                const objData = await response.json();
                this.arrCuentas = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                console.error("Error al obtener cuentas contables:", error);
            } finally {
                this.isLoading = false;
            }
        },

        async getTerceros(intPagina = 1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            this.isLoading = true;
            formData.append("search", this.txtSearchTercero);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);

            try {
                const response = await fetch(base_url + "/Contabilidad/Procesos/Comprobante/terceros", {
                    method: "POST",
                    body: formData
                });
                const objData = await response.json();
                this.arrTerceros = objData.data;
                this.intInicioPagina = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                console.error("Error al obtener terceros:", error);
            } finally {
                this.isLoading = false;
            }
        },

        async selectItem(type, data) {
            if (type == 'Cuenta') {
                let index = null;
                if (data.tipo == 'Mayor' || data.tipo == 'MAYOR') {
                    Swal.fire("Atención!","La cuenta seleccionada debe ser auxiliar","warning");
                    return false;
                }

                if (this.posicionCuenta == null) {
                    this.txtNumeroCuenta = data.cuenta;
                    this.txtNombreCuenta = data.nombre;
                    this.quitarFalta('cuenta');
                    this.$refs.tercero?.focus();
                } else {
                    index = this.posicionCuenta;
                    this.arrItems[index].numero_cuenta = data.cuenta;
                    this.arrItems[index].cuenta = data.cuenta + ' - ' + data.nombre;
                }
                this.posicionCuenta = null;
                this.isModalCuentas = false;
            } else if (type == 'Tercero') {
                let index = null;
                if (this.posicionTercero == null) {
                    this.txtNombreTercero = data.nombre;
                    this.txtDocumentoTercero = data.cedulanit;
                    this.quitarFalta('tercero');
                    this.$refs.centro?.focus();
                } else {
                    index = this.posicionTercero;
                    this.arrItems[index].documento = data.cedulanit;
                    this.arrItems[index].tercero = data.cedulanit + ' - ' + data.nombre;
                }
                this.posicionTercero = null;
                this.isModalTercero = false;
            }
        },

        /** Puts the line being typed, checked by agregarLinea(), in the voucher. */
        addItem() {
            this.arrItems.push({
                "numero_cuenta": this.txtNumeroCuenta,
                "cuenta": this.txtNumeroCuenta + ' - ' + this.txtNombreCuenta,
                "documento": this.txtDocumentoTercero,
                "tercero": this.txtDocumentoTercero + ' - ' + this.txtNombreTercero,
                "centro_costo": this.selectCentroCosto,
                "detalle": this.txtDetalle,
                "valor_debito": this.floatValorDebito,
                "valor_debito_format": formatNumber(this.floatValorDebito),
                "valor_credito": this.floatValorCredito,
                "valor_credito_format": formatNumber(this.floatValorCredito),
            });

            this.limpiarLinea();
            this.calcularTotales();
        },

        quitarFalta(campo) {
            this.arrFaltan = this.arrFaltan.filter((falta) => falta !== campo);
        },

        /**
         * Adds the line being typed. The third party, cost center and
         * detail stay for the next one, whose account is ready to be typed.
         * False when something is missing.
         */
        async agregarLinea() {
            if (this.isAgregandoLinea) {
                return false;
            }
            this.isAgregandoLinea = true;
            /* The name of a code just typed may still be on its way. */
            if (this.txtNumeroCuenta && !this.txtNombreCuenta) {
                await this.searchNombre('Cuenta', this.txtNumeroCuenta);
            }
            if (this.txtDocumentoTercero && !this.txtNombreTercero) {
                await this.searchNombre('Tercero', this.txtDocumentoTercero);
            }
            this.isAgregandoLinea = false;

            const vacios = {
                cuenta: !this.txtNumeroCuenta,
                tercero: !this.txtDocumentoTercero,
                centro: !this.selectCentroCosto,
                detalle: !this.txtDetalle.trim(),
                valor: Number(this.floatValorDebito) === 0 && Number(this.floatValorCredito) === 0,
            };
            this.arrFaltan = Object.keys(vacios).filter((campo) => vacios[campo]);
            if (this.arrFaltan.length) {
                document.getElementById(this.arrFaltan[0] === 'valor' ? 'debito' : this.arrFaltan[0]).focus();
                return false;
            }

            const tercero = [this.txtDocumentoTercero, this.txtNombreTercero];
            this.addItem();
            [this.txtDocumentoTercero, this.txtNombreTercero] = tercero;
            this.isValorPropuesto = true;
            this.proponerValor();
            this.$refs.cuenta.focus();
            this.resaltarAgregada();
            return true;
        },

        async abrirNuevaLinea() {
            this.isNuevaAbierta = true;
            this.isValorPropuesto = true;
            this.proponerValor();
            await this.$nextTick();
            this.$refs.tabla.scrollTop = this.$refs.tabla.scrollHeight;
            this.$refs.cuenta.focus();
        },

        /** Closes the row, dropping what was typed and not added. */
        cerrarNuevaLinea() {
            this.isNuevaAbierta = false;
            this.isValorPropuesto = true;
            this.arrFaltan = [];
            this.selectCentroCosto = this.txtDetalle = "";
            this.limpiarLinea();
        },

        resaltarAgregada() {
            const index = this.arrItems.length - 1;
            this.intLineaAgregada = index;
            this.$nextTick(() => { this.$refs.tabla.scrollTop = this.$refs.tabla.scrollHeight; });
            setTimeout(() => {
                if (this.intLineaAgregada === index) {
                    this.intLineaAgregada = null;
                }
            }, 1500);
        },

        /**
         * Asks what to do with a line typed and not added, before saving.
         * False when the voucher must not be saved yet.
         */
        async resolverLineaPendiente() {
            if (!this.isLineaPendiente) {
                return true;
            }
            const result = await Swal.fire({
                icon: "warning",
                title: "Hay una línea sin agregar",
                text: "Lo que escribió en la nueva línea todavía no hace parte del comprobante.",
                showCancelButton: true,
                showDenyButton: true,
                confirmButtonText: "Agregarla",
                denyButtonText: "Guardar sin ella",
                cancelButtonText: "Cancelar",
                returnFocus: false,
            });
            return result.isConfirmed ? this.agregarLinea() : result.isDenied;
        },

        /** Typing over a proposed value drops it, on either side. */
        escribirValorLinea(lado, otro) {
            if (this.isValorPropuesto) {
                this.isValorPropuesto = false;
                this['floatValor' + otro] = '0';
                this['floatValor' + otro + 'Format'] = '';
            }
            this.formatInputNumber('floatValor' + lado + 'Format', 'floatValor' + lado);
            this.quitarFalta('valor');
        },

        /** The new line offers what is missing to balance, unless a value was typed. */
        proponerValor() {
            if (!this.isFilaNueva || (!this.isValorPropuesto && (Number(this.floatValorDebito) !== 0 || Number(this.floatValorCredito) !== 0))) {
                return;
            }
            const diferencia = Number(this.floatDiferencia);
            const falta = Math.abs(diferencia) >= 0.005 ? Math.abs(diferencia).toFixed(2) : '0';
            this.isValorPropuesto = true;
            this.floatValorDebito = diferencia < 0 ? falta : '0';
            this.floatValorCredito = diferencia > 0 ? falta : '0';
            this.floatValorDebitoFormat = Number(this.floatValorDebito) ? formatNumber(falta) : '';
            this.floatValorCreditoFormat = Number(this.floatValorCredito) ? formatNumber(falta) : '';
        },

        /** The cost center and the detail stay for the next line. */
        limpiarLinea() {
            this.txtNumeroCuenta = this.txtNombreCuenta = this.txtDocumentoTercero = this.txtNombreTercero = "";
            this.floatValorDebito = this.floatValorCredito = '0';
            this.floatValorDebitoFormat = this.floatValorCreditoFormat = '';
        },

        calcularTotales() {
            this.floatValorTotalDebito = this.arrItems.reduce((acc, item) => acc + parseFloat(item.valor_debito), 0);
            this.floatValorTotalDebito = this.floatValorTotalDebito.toFixed(2);

            this.floatValorTotalCredito = this.arrItems.reduce((acc, item) => acc + parseFloat(item.valor_credito), 0);
            this.floatValorTotalCredito = this.floatValorTotalCredito.toFixed(2);

            this.floatDiferencia = this.floatValorTotalDebito - this.floatValorTotalCredito;
            this.proponerValor();
        },

        eliminarItem(index) {
            this.arrItems.splice(index, 1);
            this.calcularTotales();
        },

        async descargarFormato() {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            urlExport = base_url+"/Contabilidad/Procesos/Comprobante/excelFormato";
            form.action=urlExport;
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        capturarFormato(event){
            this.objArchivo = event.target.files[0] ?? null;
        },       

        async cargueFormato() {
            const file = this.objArchivo;

            if (!file) {
                Swal.fire("Error","Debe subir la plantilla.","error");
                return false;
            }

            let extension = file.name.split(".").pop().toLowerCase();

            if(extension != "xlsx"){
                Swal.fire("Error","El archivo es incorrecto; por favor, utiliza nuestra plantilla.","error");
                return false;
            }

            if (this.arrItems.length > 0) {
                const result = await Swal.fire({
                    icon: "warning",
                    title: "¿Reemplazar las líneas?",
                    text: "La plantilla reemplaza " + (this.arrItems.length === 1 ? "la línea que ya agregó." : "las " + this.arrItems.length + " líneas que ya agregó."),
                    showCancelButton: true,
                    confirmButtonText: "Sí, reemplazar",
                    cancelButtonText: "Cancelar",
                });
                if (!result.isConfirmed) {
                    return false;
                }
            }

            let formData = new FormData();
            formData.append("file",file);

            const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/cargueFormato",{method:"POST",body:formData});
            const objData = await response.json();

            if (objData.status) {
                this.arrItems = objData.data;
                this.calcularTotales();
            } else {
                Swal.fire(objData.msg, "", "warning");
            }

            this.objArchivo = null;
            this.$refs.archivo.value = "";
        },

        /** Marks in red the header fields left empty and goes to the first one. */
        isCabeceraIncompleta() {
            const vacios = {
                tipo: this.selectTipoComprobante.length == 0 || this.intConsecutivo == "",
                fecha: this.txtFecha == "",
                concepto: this.txtConcepto.trim() == "",
            };
            this.arrFaltan = Object.keys(vacios).filter((campo) => vacios[campo]);
            if (this.arrFaltan.length === 0) {
                return false;
            }
            this.isCabeceraOculta = false;
            this.$nextTick(() => document.getElementById(this.arrFaltan[0] === "tipo" ? "selectMultipletipo" : this.arrFaltan[0])?.focus());
            return true;
        },

        async save() {
            if (this.isCabeceraIncompleta()) {
                return false;
            }

            if (!(await this.resolverLineaPendiente())) {
                return false;
            }

            if (this.arrItems.length == 0) {
                Swal.fire("Atención!","No puedes guardar un comprobante contable sin haber agregado ningún detalle","warning");
                return false;
            }

            if (this.floatDiferencia != 0 || this.floatDiferencia != '0') {
                Swal.fire("Atención!","La diferencia del comprobante debe ser siempre 0, revisa el detalle del comprobante","warning");
                return false;
            }

            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {  
                this.isLoading = true;
                const formData = new FormData();
                const tipoVal = Array.isArray(this.selectTipoComprobante) ? (this.selectTipoComprobante[0] ?? "") : this.selectTipoComprobante;
                formData.append("tipo_comprobante", tipoVal);
                formData.append("fecha", this.txtFecha);
                formData.append("concepto", this.txtConcepto);
                formData.append("items", JSON.stringify(this.arrItems));

                const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/save",{method:"POST",body:formData});
                const objData = await response.json();
                
                this.isLoading = false;
                Swal.fire(objData.msg, "", objData.status ? "success" : "warning");

                if (objData.status) {
                    permitirSalida();
                    let categoria = objData.categoria;
                    let tipoComprobante = this.selectTipoComprobante[0];
                    let consecutivo = objData.consecutivo;
                    setTimeout(function(){
                        window.location.href=base_url+'/contabilidad/procesos/comprobantes/buscar/'+categoria+'/'+tipoComprobante+'/'+consecutivo;
                    },1500);
                }
            }
        },

        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        async getInitialSearch() {
            const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/getInitialSearch",{method:"POST"});
            const objData = await response.json();
            this.arrCategorias = objData.categorias;
            this.arrCentroCostos = objData.centro_costos;
            
            const txtParametros = this.$refs.intConsecutivo?.value;
            
            if (txtParametros && txtParametros.trim() !== "") {
                const arrParametros = txtParametros.split(',');
                
                // Verificar que al menos existan los parámetros esperados
                if (arrParametros.length >= 3) {
                    const categoria = arrParametros[0];
                    const tipoComprobante = arrParametros[1];
                    const idComprobante = arrParametros[2];

                    this.selectCategoria = [categoria];
                    
                    // Cargar los tipos de comprobantes basados en la categoría
                    await this.getTipoComprobantes();
                    
                    this.selectTipoComprobante = [tipoComprobante];
                    
                    // Si getDataComprobante es asíncrono, usa await
                    await this.getDataComprobante(idComprobante);
                }
            }
        },

        /** Asks before another voucher replaces the one on screen; on cancel the selects and number go back to the loaded voucher. */
        async descartarComprobante() {
            if (await confirmarDescartar(this.hayCambios)) {
                return true;
            }
            if (this.objCargado) {
                this.selectCategoria = [...this.objCargado.categoria];
                this.arrTipoComprobantes = this.objCargado.tipos;
                this.selectTipoComprobante = [...this.objCargado.tipo];
                this.intConsecutivo = this.objCargado.consecutivo;
            }
            return false;
        },

        /** After picking the category, its types open to pick one. */
        async elegirCategoria() {
            await this.getTipoComprobantes();
            if (this.arrTipoComprobantes.length > 0 && this.selectTipoComprobante.length == 0) {
                this.$refs.tipos.isShow = true;
            }
        },

        async getTipoComprobantes(categoria = this.selectCategoria) {
            if (!Array.isArray(categoria) || categoria.length == 0) {
                return false;
            }
            if (!(await this.descartarComprobante())) {
                return false;
            }
            this.selectCategoria = categoria;
            this.cerrarNuevaLinea();
            this.bloqueoEditar = "";
            this.arrReversion = [];
            this.floatDiferencia = '0';
            this.intConsecutivo = this.txtFecha = this.txtConcepto = "";
            this.selectTipoComprobante = [];
            this.floatValorTotalDebito = this.floatValorTotalCredito = '0';
            this.arrItems = this.arrConsecutivos = [];
            this.objCargado = null;
            this.txtGuardado = this.estadoComprobante();
            const formData = new FormData();
            const catVal = Array.isArray(this.selectCategoria) ? (this.selectCategoria[0] ?? "") : this.selectCategoria;
            formData.append("categoria", catVal);
            const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/tipoComprobantes",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrTipoComprobantes = objData.tipo_comprobantes;
        },

        async getDataComprobante(consecutivo = '', tipoComprobante = this.selectTipoComprobante) {
            if (!(await this.descartarComprobante())) {
                return false;
            }
            if (!Array.isArray(this.selectCategoria) || this.selectCategoria.length == 0 || !Array.isArray(tipoComprobante) || tipoComprobante.length == 0) {
                this.intConsecutivo = this.txtFecha = this.txtConcepto = "";
                this.selectTipoComprobante = [];
                this.floatValorTotalDebito = this.floatValorTotalCredito = '0';
                this.arrItems = this.arrConsecutivos = [];
                this.objCargado = null;
                this.txtGuardado = this.estadoComprobante();
                return false;
            }

            this.selectTipoComprobante = tipoComprobante;
            this.cerrarNuevaLinea();

            this.isLoading = true;
            const formData = new FormData();
            const tipoVal = Array.isArray(tipoComprobante) ? (tipoComprobante[0] ?? "") : tipoComprobante;
            formData.append("tipo_comprobante", tipoVal);
            formData.append("consecutivo", consecutivo);
            const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/dataComprobante",{method:"POST",body:formData});
            const objData = await response.json();

            if (objData.status) {
                this.intConsecutivo = objData.arr_cabecera.numerotipo;
                this.txtEstado = objData.arr_cabecera.estado;
                // Sin permiso de actualizar, el comprobante se muestra como no editable.
                this.txtFijo = objData.fijo;
                this.conciliacionCerrada = objData.closed_reconciliation ?? null;
                this.txtFecha = objData.arr_cabecera.fecha;
                this.txtConcepto = objData.arr_cabecera.concepto;
                this.arrItems = objData.arr_items;
                this.arrConsecutivos = objData.consecutivos;
                this.arrReversion = objData.rev_comprobante;
                // El servidor no deja cambiar uno anulado, con reversión o en una conciliación bancaria cerrada.
                this.bloqueoEditar = this.puedeEditar && !this.conciliacionCerrada && this.txtEstado == '1' && this.arrReversion == '' ? objData.fijo : "S";
                this.calcularTotales();
                this.txtGuardado = this.estadoComprobante();
                this.objCargado = {
                    categoria: [...this.selectCategoria],
                    tipos: this.arrTipoComprobantes,
                    tipo: [...this.selectTipoComprobante],
                    consecutivo: this.intConsecutivo,
                };
            } else {
                this.intConsecutivo = this.txtFecha = this.txtConcepto = "";
                this.txtEstado = "1";
                this.bloqueoEditar = "S";
                this.txtFijo = "";
                this.conciliacionCerrada = null;
                this.arrItems = this.arrConsecutivos = this.arrReversion = [];
                this.floatDiferencia = this.floatValorTotalDebito = this.floatValorTotalCredito = '0';
                this.objCargado = null;
                this.txtGuardado = this.estadoComprobante();
            }

            this.arrReversion.length
            this.isLoading = false;
        },

        viewReversion() {
            if (this.arrReversion == "") return false;
            const categoria = this.selectCategoria;
            const tipoComprobante = parseInt(this.selectTipoComprobante) + 2000;
            const consecutivo = this.intConsecutivo;
            const urlRev = base_url+"/Contabilidad/Procesos/Comprobante/buscar/"+categoria+"/"+tipoComprobante+"/"+consecutivo;
            window.open(urlRev);
        },

        async update() {
            if (this.bloqueoEditar == 'S') {
                Swal.fire("Atención!","Este comprobante no es editable!","warning");
                return false;
            }

            if (this.isCabeceraIncompleta() || !(await this.resolverLineaPendiente())) {
                return false;
            }

            if (this.arrItems.length == 0) {
                Swal.fire("Atención!","No puedes guardar un comprobante contable sin haber agregado ningún detalle","warning");
                return false;
            }

            if (this.floatDiferencia != 0 || this.floatDiferencia != '0') {
                Swal.fire("Atención!","La diferencia del comprobante debe ser siempre 0, revisa el detalle del comprobante","warning");
                return false;
            }

            if (this.txtEstado == '0' || this.arrReversion != "") {
                Swal.fire("Atención!","El comprobante ya ha sido anulado o tiene reversión","warning");
                return false;
            }

            const result = await mostrarConfirmacion("actualizar", "actualizar");

            if (result.isConfirmed) {  
                this.isLoading = true;
                const formData = new FormData();
                const tipoVal = Array.isArray(this.selectTipoComprobante) ? (this.selectTipoComprobante[0] ?? "") : this.selectTipoComprobante;
                formData.append("tipo_comprobante", tipoVal);
                formData.append("consecutivo", this.intConsecutivo);
                formData.append("fecha", this.txtFecha);
                formData.append("concepto", this.txtConcepto);
                formData.append("items", JSON.stringify(this.arrItems));

                const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/update",{method:"POST",body:formData});
                const objData = await response.json();
                
                this.isLoading = false;
                if (objData.status) {
                    this.cerrarNuevaLinea();
                    this.txtGuardado = this.estadoComprobante();
                }
                Swal.fire(objData.msg, "", objData.status ? "success" : "warning");
            }
        },

        // Lo que se guarda del comprobante, para saber si hay cambios sin guardar.
        estadoComprobante() {
            return JSON.stringify([this.txtFecha, this.txtConcepto, this.arrItems.map((item) => [
                item.numero_cuenta, item.documento, item.centro_costo, item.detalle, String(item.valor_debito), String(item.valor_credito),
            ])]);
        },

        async anular() {
            if (this.txtEstado != '1') {
                return false;
            }

            const result = await mostrarConfirmacion("anular", "anular");
        
            if (result.isConfirmed) {
                const formData = new FormData();
                const tipoVal = Array.isArray(this.selectTipoComprobante) ? (this.selectTipoComprobante[0] ?? "") : this.selectTipoComprobante;
                formData.append("tipo_comprobante", tipoVal);
                formData.append("consecutivo", this.intConsecutivo);
                formData.append("fecha", this.txtFecha);

                const response = await fetch(base_url+"/Contabilidad/Procesos/Comprobante/anular",{method:"POST",body:formData});
                const objData = await response.json();

                Swal.fire(objData.msg, "", objData.status ? "success" : "warning");

                if (objData.status) {
                    /* Lo escrito sin guardar no quedó en el comprobante anulado. */
                    this.cerrarNuevaLinea();
                    this.txtGuardado = this.estadoComprobante();
                    this.getDataComprobante(this.intConsecutivo);
                }
            }
        },
        /* --------------------------
            MÉTODOS VER
        --------------------------- */
       
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "") || "0";
        },

        formatInputNumberArray(index, conFormato, sinFormato) {
            this.arrItems[index][conFormato] = formatNumber(this.arrItems[index][conFormato]);
            this.arrItems[index][sinFormato] = this.arrItems[index][conFormato].replace(/[^0-9.]/g, "") || "0";
            this.calcularTotales();
        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            this.getDataComprobante(id);
        },

        async exportData(type) {
            const tipoComprobante = Array.isArray(this.selectTipoComprobante) ? (this.selectTipoComprobante[0] ?? "") : this.selectTipoComprobante;
            if (tipoComprobante === "" || this.intConsecutivo === "") {
                Swal.fire("Atención!","Primero busque y cargue un comprobante contable para exportarlo","warning");
                return false;
            }

            if (this.hayCambios) {
                const result = await Swal.fire({
                    title: "Hay cambios sin guardar",
                    text: "Se exportará el comprobante tal como está guardado.",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#3085d6",
                    cancelButtonColor: "#d33",
                    confirmButtonText: "Sí, exportar",
                    cancelButtonText: "No, cancelar"
                });
                if (!result.isConfirmed) {
                    return false;
                }
            }

            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = base_url + "/Contabilidad/Procesos/Comprobante/" + (type == "excel" ? "excelBuscar" : "pdfBuscar");
            const addField = (name, value) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = name;
                input.value = value;
                form.appendChild(input);
            };
            addField("tipo_comprobante", tipoComprobante);
            addField("consecutivo", this.intConsecutivo);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");