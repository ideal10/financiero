import Button from "../../Components/button.js";
import { formatNumber, cleanFormatNumber } from "../../utils/generales.js";

const app = ({
    components: {
        "boton": Button
    },

    data() {
        return {
            // Modales
            isModalTercero: false,
            isModalCuentasBancarias: false,
            isModalActoAdministrativo:false,
            isModalReintegro:false,


            /* General */
            isLoading: false,
            strFecha: new Date().toISOString().split("T")[0],
            valor:'',
            valor_formato:'',
            txtValorSinFormato:'',
            errores:{},
            arrConsecutivos:[],
            intConsecutivo:0,
            arrConsecutivos:[],
            intConsecutivo:0,
            objCuentasBancarias: {
                cuenta_banco: "",
                nombre: ""
            },
            objTerceros: {
                cedulanit: "",
                nombre: ""
            },
            arrVigencias:[],
            vigencia: '',
            arrCentroCostos:[],
            selectCentroCosto:'',
            tipoEgreso:'',
            formaPago:'',
            numFormaPago: '',
            objEgreso: {},
            detalles: [],
            arrActosAdmin:[],
            actosAdmin: '',
            arrReintegros:[],
            reintegros: '',
            valorAcuerdo: 0,
            valorReintegro: 0,
            detallesReintegro: [],
            txtDetalleEgreso:'',
            searchReintegro:'',
            searchActo:'',
            txtActoAdministrativo: '',
            txtReintegro: '',

            
            
            //Filtros
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            filtroNumero: "",
            filtroTipoEgreso: "",
            filtroTercero:"",
            filtroDetalle:"",
            strEstado:"",
            arrEstados:[],

  

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrData:[],
            arrBotones:[],
            strBuscar:"",
        }
    },

    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 3) {
            this.getSearch(1);
        } else if (intPageVal == 2) {
            this.getDatos();
        } else {
            this.getDatosIniciales();
        }
    },

    methods: {
        add: function(){
            this.errores = {};

            const valorNuevo = Number(cleanFormatNumber(this.valor_formato));

            const totalActual = this.detalles.reduce(
                (total, item) => total + Number(item.valor || 0), 0
            );

            const nuevoTotal = totalActual + valorNuevo;

            if(!this.actosAdmin){
                this.errores.actoadministrativo = ["El campo Acto Administrativo es obligatorio"];
            }

            if(!this.selectCentroCosto){
                this.errores.centroCosto = ["Debe seleccionar un centro de costo."];
            }

            if(!valorNuevo || valorNuevo <= 0){
                this.errores.valor = ["El valor debe ser mayor que cero."];
            }

            if(nuevoTotal > Number(this.valorAcuerdo)){
                this.errores.valor = [
                    "El valor agregado supera el valor del acuerdo."
                ];
            }

            const existeCentroCosto = this.detalles.some(
                item => String(item.cc) === String(this.selectCentroCosto)
            );

            if(existeCentroCosto){
                this.errores.centroCosto = ["Este centro de costo ya está agregado."];
            }

            if(Object.keys(this.errores).length > 0){
                return;
            }

            const centroCosto = this.arrCentroCostos.find(
                item => String(item.id_cc) === String(this.selectCentroCosto)
            );

            this.detalles.push({
                cc: this.selectCentroCosto,
                nombre_centro_costo: centroCosto ? centroCosto.nombre : '',
                valor: valorNuevo,
                valor_formato: this.$formatNumber(valorNuevo),
                conceptocontable: ''
            });

            this.valor = '';
            this.valor_formato = '';
            this.selectCentroCosto = '';
        },

        getDatosIniciales: async function() {
            this.isLoading = true;
            let formData = new FormData();
            const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/EgresoCajaMenor/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();

            this.arrVigencias = objData.vigencias;
            this.arrCentroCostos = objData.cc;
            this.arrActosAdmin = objData.actosAdmin;
            this.arrReintegros = objData.reintegros;

            this.isLoading = false;
        },
        
        async getSearch(intPagina = 1, tipoBusqueda = "buscar") {

            this.intPagina = intPagina;
            this.arrData = [];

            const formData = new FormData();

            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("tipo", tipoBusqueda);
            formData.append("buscar", this.strBuscar);
            formData.append("fecha_inicial", this.strFechaInicial);
            formData.append("fecha_final", this.strFechaFinal);
            formData.append("numero", this.filtroNumero);
            formData.append("tipo_egreso", this.filtroTipoEgreso);
            formData.append("estado", this.strEstado);

            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/GestionCajaMenor/EgresoCajaMenor/getBuscar",{method: "POST",body: formData});
            const objData = await response.json();

            this.arrData = objData.data;
            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.isLoading = false;

            this.getBotones();
        },

        // Deja limpia la búsqueda para que el siguiente modal no herede el filtro
        limpiarBusqueda: function() {
            this.strBuscar = "";
            this.selectPorPagina = 25;
            this.arrData = [];
        },

        getDatos: async function(){

            const id = this.$refs.intConsecutivo.value;
            const formData = new FormData();

            formData.append("id", id);

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/EgresoCajaMenor/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status){
                this.objEgreso = objData.data;
                this.actosAdmin = this.objEgreso.actoadministrativo;
                this.valorAcuerdo = Number(this.objEgreso.valoracto || 0);
                this.arrCentroCostos = objData.cc;
                this.objEgreso.cuentabanco = this.objEgreso.cuentabanco;
                this.objEgreso.nombre_cuenta = this.objEgreso.nombre_cuenta;
                this.objEgreso.tercero = this.objEgreso.tercero;
                this.objEgreso.nombre_tercero = this.objEgreso.nombre_tercero ;
                this.formaPago = this.objEgreso.formapago;
                this.numFormaPago = this.objEgreso.numformapago;
                this.detalles = objData.data.detalle.map(item => ({
                    ...item,
                    valor_formato: this.$formatNumber(item.valor)
                }));
                this.intConsecutivo = this.objEgreso.id;
                this.arrConsecutivos = objData.consecutivos;

                if(this.objEgreso.tipo_egreso === 'apertura' && this.detalles.length > 0){
                    this.objEgreso.cc = this.detalles[0].cc;
                    this.objEgreso.nombre_centro_costo = this.detalles[0].nombre_centro_costo;
                }

            }else{
                console.log(objData.msg);
            } 
        },

        // Marca los campos con error y le indica al usuario qué debe corregir
        mostrarErrores: function(errores, msg = "") {
            this.errores = errores || {};
            const mensajes = Object.values(this.errores).flat();
            Swal.fire({
                title: "Atención!",
                html: mensajes.length > 0 ? mensajes.join("<br>") : msg,
                icon: "warning"
            });
        },

        // Revisa todas las filas del detalle y devuelve qué dato falta en cada una
        validarDetalles: function(tipoEgreso) {
            if(this.detalles.length === 0){
                return ["Debe agregar al menos un detalle"];
            }

            const mensajes = [];
            this.detalles.forEach((item, index) => {
                const fila = `Fila ${index + 1} del detalle: el campo `;

                if(!String(item.cc || "").trim()){
                    mensajes.push(fila + "Centro de costo es obligatorio");
                }
                if(tipoEgreso === "reintegro" && !String(item.detalle_odp || "").trim()){
                    mensajes.push(fila + "Detalle es obligatorio");
                }
                if(!(Number(item.valor) > 0)){
                    mensajes.push(fila + "Valor es obligatorio");
                }
            });
            return mensajes;
        },

        async guardar(){
            const errores = {};

            if(!this.strFecha){
                errores.fecha = ["El campo Fecha es obligatorio"];
            }
            if(!this.vigencia){
                errores.vigencia = ["El campo Vigencia es obligatorio"];
            }
            if(!this.tipoEgreso){
                errores.tipo_egreso = ["El campo Tipo de egreso es obligatorio"];
            }
            if(!String(this.objTerceros.cedulanit || "").trim()){
                errores.tercero = ["El campo Tercero es obligatorio"];
            }
            if(!this.txtDetalleEgreso.trim()){
                errores.detalle = ["El campo Detalle es obligatorio"];
            }
            if(this.tipoEgreso === "apertura" && !this.actosAdmin){
                errores.actoadministrativo = ["El campo Acto Administrativo es obligatorio"];
            }
            if(this.tipoEgreso === "reintegro" && !this.reintegros){
                errores.reintegro = ["El campo Reintegro es obligatorio"];
            }
            if(this.tipoEgreso && !this.formaPago){
                errores.formapago = ["El campo Forma de pago es obligatorio"];
            }
            if(this.tipoEgreso && !String(this.numFormaPago || "").trim()){
                errores.numformapago = ["El campo No. Cheque / Transferencia es obligatorio"];
            }
            if(this.tipoEgreso && !this.objCuentasBancarias.cuenta_banco){
                errores.cuentabanco = ["El campo Cuenta bancaria es obligatorio"];
            }
            if(this.tipoEgreso === "apertura" || this.reintegros){
                const erroresFilas = this.validarDetalles(this.tipoEgreso);
                if(erroresFilas.length > 0){
                    errores.detalles = erroresFilas;
                }
            }

            if(Object.keys(errores).length > 0){
                this.mostrarErrores(errores);
                return;
            }
            this.errores = {};

            const vue = this;
            const formData = new FormData();
            
            formData.append("fecha",this.strFecha);
            formData.append("vigencia",this.vigencia);
            formData.append("tipo_egreso",this.tipoEgreso);
            formData.append("formapago",this.formaPago);
            formData.append("numformapago",this.numFormaPago);
            formData.append("id_rp",this.objEgreso.id_rp);
            formData.append("actoadministrativo",this.actosAdmin);
            formData.append("valoracto",this.valorAcuerdo);
            formData.append("reintegro",this.reintegros);
            formData.append("valor_reintegro",this.valorReintegro);
            formData.append("cuentabanco",this.objCuentasBancarias.cuenta_banco);
            formData.append("tercero",this.objTerceros.cedulanit);
            formData.append("detalle",this.txtDetalleEgreso);
            formData.append("formapago",this.formaPago);
            formData.append("numformapago",this.numFormaPago.trim());
            formData.append("detalles",JSON.stringify(this.detalles));

              Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async (result)=>{
                if(result.isConfirmed){
                    this.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/EgresoCajaMenor/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;
            
                    
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/tesoreria/pagos/egreso-caja-menor/ver/'+objData.id;
                            },1500);
                        }
                    
                    }else{
                        this.mostrarErrores(objData.errores, objData.msg);
                    }
                    
                    
                }
            });
            
            
        },
        
        getDatoReintegro: async function(){
            this.detalles = [];
            this.valorReintegro = 0;

            const formData = new FormData();
            formData.append("id", this.reintegros);
            const response = await fetch(base_url + "/Tesoreria/Pagos/GestionCajaMenor/EgresoCajaMenor/getDatoReintegro", {method: "POST", body: formData});
            const objData = await response.json();

            if(objData.status){

                this.valorReintegro = Number(objData.data.valor);

                this.detalles = objData.data.detalle.map(data => ({
                    ...data,
                    detalle_odp: data.detalle,
                    valor: Number(data.valor),
                    valor_formato: formatNumber(Number(data.valor))
                }));

            }
        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(e => e.id == id);

            if(index === -1)return;
            
            if(type=="next" && this.arrConsecutivos[index + 1]){
                id = this.arrConsecutivos[index + 1].id;
            }else if(type=="prev" && this.arrConsecutivos[index - 1]){
                id = this.arrConsecutivos[index - 1].id;
            }
            window.location.href=base_url+'/tesoreria/pagos/egreso-caja-menor/ver/' +id;
            
        },

        viewEdit:function(id){
            window.location.href=base_url+'/tesoreria/pagos/egreso-caja-menor/ver/'+id;
            
        },

        eliminarFila(index){
            this.detalles.splice(index,1);
        },

        
        selectItem: function({...data}, type = "") {

            if (type === "bancos") {
                const codigoCuenta = data.cuenta ?? "";
                const nombreCuenta = data.nombre ?? data.nombre_cuenta ?? "";

    
                if (this.objCuentasBancarias) {
                    this.objCuentasBancarias.cuenta_banco = codigoCuenta;
                    this.objCuentasBancarias.nombre = nombreCuenta;
                }

                if (this.objEgreso) {
                    this.objEgreso.cuentabanco = codigoCuenta;
                    this.objEgreso.nombre_cuenta = nombreCuenta;
                }
                this.isModalCuentasBancarias = false;
            }

            if (type === "tercero") {
                const codigoTercero = data.cedulanit ?? "";
                const nombreTercero = data.nombre ?? "";

                if (this.objTerceros) {
                    this.objTerceros.cedulanit = codigoTercero;
                    this.objTerceros.nombre = nombreTercero;
                }

                if (this.objEgreso) {
                    this.objEgreso.tercero = codigoTercero;
                    this.objEgreso.nombre_tercero = nombreTercero;
                }
                this.isModalTercero = false;
            }
        },

        getBotones: function() {
            this.arrBotones = [];

            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
        },

        seleccionarActo: function(item){

            this.actosAdmin = item.id_acuerdo;
            this.txtActoAdministrativo =
                item.id_acuerdo + " - " + item.detalle_acuerdo;

            this.valorAcuerdo = Number(item.valor);

            this.isModalActoAdministrativo = false;
            this.searchActo = '';
        },

        seleccionarReintegro: function(item){

            this.reintegros = item.id_cajamenor;
            this.txtReintegro =
                item.id_cajamenor + " - " + item.objeto;

            this.valorReintegro = Number(item.valor);
            this.isModalReintegro = false;
            this.searchReintegro = '';

            this.getDatoReintegro();
        },

        cambiarTipoEgreso(){

            this.actosAdmin = '';
            this.txtActoAdministrativo = '';
            this.valorAcuerdo = 0;
            this.reintegros = '';
            this.txtReintegro = '';
            this.valorReintegro = 0;
            this.detalles = [];
            this.detallesReintegro = [];
            this.txtDetalleEgreso = '';
            this.selectCentroCosto = '';
            this.valor = '';
            this.valor_formato = '';
            this.errores = {};
        },

        async updateCabecera(data){
            const errores = {};

            if(!this.objEgreso.fecha){
                errores.fecha = ["El campo Fecha es obligatorio"];
            }
            if(!String(this.objEgreso.tercero || "").trim()){
                errores.tercero = ["El campo Tercero es obligatorio"];
            }
            if(!String(this.objEgreso.detalleordenp || "").trim()){
                errores.detalle = ["El campo Detalle es obligatorio"];
            }
            if(!this.formaPago){
                errores.formapago = ["El campo Forma de pago es obligatorio"];
            }
            if(!String(this.numFormaPago || "").trim()){
                errores.numformapago = ["El campo No. Cheque / Transferencia es obligatorio"];
            }
            if(!this.objEgreso.cuentabanco){
                errores.cuentabanco = ["El campo Cuenta bancaria es obligatorio"];
            }
            if(this.objEgreso.tipo_egreso === "apertura"){
                const erroresFilas = this.validarDetalles("apertura");
                if(erroresFilas.length > 0){
                    errores.detalles = erroresFilas;
                }
            }

            if(Object.keys(errores).length > 0){
                this.mostrarErrores(errores);
                return;
            }
            this.errores = {};

             Swal.fire({
                title:"¿Estás segur@ de actualizar la información?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async (result)=>{
                if(result.isConfirmed){
                    const vue = this;
                    const formData = new FormData();

                    formData.append("id",this.objEgreso.id);
                    formData.append("fecha",this.objEgreso.fecha);
                    formData.append("detalle", this.objEgreso.detalleordenp);
                    formData.append("tercero",this.objEgreso.tercero);
                    formData.append("cuentabanco",this.objEgreso.cuentabanco);
                    formData.append("formapago",this.formaPago);
                    formData.append("numformapago",this.numFormaPago);
                    formData.append("tipo_egreso", this.objEgreso.tipo_egreso);
                    formData.append("detalles",JSON.stringify(this.detalles));
                    
                    this.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/EgresoCajaMenor/updateCabecera",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;        
                            
                    if(objData.status){
                        Swal.fire("Actualizado",objData.msg,"success");
                        this.getDatos();
                    }else if(objData.errores){
                        this.mostrarErrores(objData.errores, objData.msg);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                    
                }
            });
        },

        async anular(id){

            if(!id || this.objEgreso.estado !== 'S') return;

            Swal.fire({
                title: "¿Estás segur@ de anular este egreso?",
                text: "También se anulará su comprobante contable.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, anular",
                cancelButtonText: "No, cancelar"
            }).then(async (result) => {

                if(result.isConfirmed){

                    const formData = new FormData();
                    formData.append("id", id);

                    this.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/EgresoCajaMenor/anular",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;   

                    if(objData.status){

                        this.objEgreso.estado = 'N';

                        Swal.fire(
                            "Anulado",
                            objData.msg,
                            "success"
                        );

                        setTimeout(() => {
                            this.getDatos();
                        }, 1500);

                    }else{

                        Swal.fire("Error", objData.msg, "error");
                    }
                }
            });
        },
       

    },

    watch: {
        isModalTercero(abierto) {
            if (!abierto) this.limpiarBusqueda();
        },
        isModalCuentasBancarias(abierto) {
            if (!abierto) this.limpiarBusqueda();
        }
    },

    computed: {

        arrActosFiltrados: function(){

            const buscar = this.searchActo.toLowerCase();

            return this.arrActosAdmin.filter(item =>
                String(item.id_acuerdo).toLowerCase().includes(buscar) ||
                String(item.detalle_acuerdo).toLowerCase().includes(buscar)
            );
        },

        arrReintegrosFiltrados: function(){

            const buscar = this.searchReintegro.toLowerCase();

            return this.arrReintegros.filter(item =>
                String(item.id_cajamenor).toLowerCase().includes(buscar) ||
                String(item.objeto).toLowerCase().includes(buscar)
            );
        }

    }
});

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");