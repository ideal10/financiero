import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import { EstadoFormulario, confirmarDescartar, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const app = ({
    components: {
        "app-button": Button,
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
            floatValorDebitoFormat: '0',
            floatValorCredito: '0',
            floatValorCreditoFormat: '0',
            arrItems: [],
            inputFile: "",
            isCabeceraOculta: false,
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
        /**
         * Crear: something was written in the header, the lines or the line being typed.
         * Buscar: an editable, active voucher differs from what was loaded or last saved.
         */
        hayCambios() {
            if (this.intPagina == 1) {
                return this.txtFecha !== '' || this.txtConcepto.trim() !== '' || this.arrItems.length > 0
                    || this.txtNumeroCuenta !== '' || this.txtDocumentoTercero !== '' || this.txtDetalle.trim() !== '';
            }
            return this.intPagina == 2 && this.bloqueoEditar == 'N' && this.txtEstado == '1' && this.estadoComprobante() !== this.txtGuardado;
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
        },

        async getConsecutivo() {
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
                if (posicion != null) this.posicionCuenta = posicion;
                this.isModalCuentas = true;
            } else if (type == "Terceros") {
                await this.getTerceros();
                if (posicion != null) this.posicionTercero = posicion;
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
                } else {
                    index = this.posicionCuenta;
                    this.arrItems[index].numero_cuenta = data.cuenta;
                    this.arrItems[index].cuenta = data.cuenta + ' - ' + data.nombre;
                }
                this.isModalCuentas = false;
            } else if (type == 'Tercero') {
                let index = null;
                if (this.posicionTercero == null) {
                    this.txtNombreTercero = data.nombre;
                    this.txtDocumentoTercero = data.cedulanit;
                } else {
                    index = this.posicionTercero;
                    this.arrItems[index].documento = data.cedulanit;
                    this.arrItems[index].tercero = data.cedulanit + ' - ' + data.nombre;
                }
                this.posicionCuenta = this.posicionTercero = null;
                this.isModalTercero = false;
            }
        },

        addItem() {
            if (this.txtNumeroCuenta == "" || this.txtDocumentoTercero == "" || this.selectCentroCosto == "" || this.txtDetalle == "") {
                Swal.fire("Atención!","Los campos con (*) en el detalle comprobante contable son obligatorios","warning");
                return false;
            }

            this.arrItems.push({
                "numero_cuenta": this.txtNumeroCuenta,
                "cuenta": this.txtNumeroCuenta + ' - ' + this.txtNombreCuenta,
                "documento": this.txtDocumentoTercero,
                "tercero": this.txtDocumentoTercero + ' - ' + this.txtNombreTercero,
                // "nombre_centro_costo": this.selectCentroCosto.nombre,
                "centro_costo": this.selectCentroCosto,
                "detalle": this.txtDetalle,
                "valor_debito": this.floatValorDebito,
                "valor_debito_format": formatNumber(this.floatValorDebito),
                "valor_credito": this.floatValorCredito,
                "valor_credito_format": formatNumber(this.floatValorCredito),
            });

            this.calcularTotales();
        },

        calcularTotales() {
            this.floatValorTotalDebito = this.arrItems.reduce((acc, item) => acc + parseFloat(item.valor_debito), 0);
            this.floatValorTotalDebito = this.floatValorTotalDebito.toFixed(2);

            this.floatValorTotalCredito = this.arrItems.reduce((acc, item) => acc + parseFloat(item.valor_credito), 0);
            this.floatValorTotalCredito = this.floatValorTotalCredito.toFixed(2);

            this.floatDiferencia = this.floatValorTotalDebito - this.floatValorTotalCredito;

            this.txtNumeroCuenta = this.txtNombreCuenta = this.txtDocumentoTercero = this.txtNombreTercero = "";
            this.floatValorDebito = this.floatValorDebitoFormat = this.floatValorCredito = this.floatValorCreditoFormat = '0';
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
            this.inputFile = "";
            this.inputFile = event.target.files;
        },       

        async cargueFormato() {
            let inputFile = this.inputFile;

            if(inputFile.length == 0){
                Swal.fire("Error","Debe subir la plantilla.","error");
                return false;
            }

            let file = inputFile[0];
            let extension = file.name.split(".")[1];

            if(extension != "xlsx"){
                Swal.fire("Error","El archivo es incorrecto; por favor, utiliza nuestra plantilla.","error");
                return false;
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

            this.inputFile = "";
            document.getElementById('inputFileElementId').value = "";
        },

        async save() {
            if (this.selectTipoComprobante.length == 0 || this.intConsecutivo == "" || this.txtFecha == "" || this.txtConcepto == "") {
                this.isCabeceraOculta = false;
                Swal.fire("Atención!","Los campos con (*) en la cabecera del comprobante contable son obligatorios","warning");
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

        async getTipoComprobantes(categoria = this.selectCategoria) {
            if (!Array.isArray(categoria) || categoria.length == 0) {
                return false;
            }
            if (!(await this.descartarComprobante())) {
                return false;
            }
            this.selectCategoria = categoria;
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
                // Un comprobante en una conciliación bancaria cerrada no se edita ni se anula.
                this.bloqueoEditar = this.puedeEditar && !this.conciliacionCerrada ? objData.fijo : "S";
                this.txtFecha = objData.arr_cabecera.fecha;
                this.txtConcepto = objData.arr_cabecera.concepto;
                this.arrItems = objData.arr_items;
                this.arrConsecutivos = objData.consecutivos;
                this.arrReversion = objData.rev_comprobante;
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

            if (this.arrItems.length == 0) {
                Swal.fire("Atención!","No puedes guardar un comprobante contable sin haber agregado ningún detalle","warning");
                return false;
            }

            if (this.floatDiferencia != 0 || this.floatDiferencia != '0') {
                Swal.fire("Atención!","La diferencia del comprobante debe ser siempre 0, revisa el detalle del comprobante","warning");
                return false;
            }

            if (this.txtFecha == "" || this.txtConcepto == "") {
                Swal.fire("Atención!","Los campos con (*) en la cabecera del comprobante contable son obligatorios","warning");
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
                    this.txtEstado = "0";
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
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },

        formatInputNumberArray(index, conFormato, sinFormato) {
            this.arrItems[index][conFormato] = formatNumber(this.arrItems[index][conFormato]);
            this.arrItems[index][sinFormato] = this.arrItems[index][conFormato].replace(/[^0-9.]/g, "");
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