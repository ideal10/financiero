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
            isModalCuentasContables:false,
            isModalCuentasCaja:false,


            /* General */
            isLoading: false,
            strFecha: new Date().toISOString().split("T")[0],
            valor:'',
            valor_formato:'',
            txtValorSinFormato:'',
            errores:{},
            arrConsecutivos:[],
            intConsecutivo:0,
            objCuentasCaja: {
                cuenta_caja: "",
                nombre_cuenta_caja: ""
            },
            objCuentasContables: {
                cuenta: "",
                nombre_cuenta: ""
            },
            objTerceros: {
                cedulanit: "",
                nombre: ""
            },
            arrVigencias: [],
            vigencia: '',
            arrCentroCostos: [],
            selectCentroCosto: '',
            detalles: [],
            arrCuentasCaja: [],
            searchCuenta: "",
            txtDetalle:'',
            txtObjeto:'',
            objComprobante:{},


            
            
            //Filtros
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            filtroComprobante: "",
            filtroTercero:"",
            filtroObjeto:"",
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
        add: function () {
            this.errores = {};

            if (!this.objTerceros.cedulanit) {
                this.errores.tercero = ["Seleccione un tercero"];
            }

            if (!this.objCuentasContables.cuenta) {
                this.errores.cuentaContable = ["Seleccione una cuenta contable"];
            }

            if (!this.objCuentasCaja.cuenta_caja) {
                this.errores.cuentaCaja = ["Seleccione una cuenta de caja"];
            }

            if (!this.selectCentroCosto) {
                this.errores.centroCosto = ["Seleccione un centro de costo"];
            }

            if (!this.txtDetalle || !this.txtDetalle.trim()) {
                this.errores.detalle = ["Ingrese el detalle"];
            }

            const valor = Number(this.valor);

            if (!valor || valor <= 0 || isNaN(valor)) {
                this.errores.valor = ["Ingrese un valor válido"];
            }

            if (Object.keys(this.errores).length > 0) {
                return;
            }

            const centroCosto = this.arrCentroCostos.find(
                item => item.id_cc == this.selectCentroCosto
            );

            this.detalles.push({
                tercero: this.objTerceros.cedulanit,
                nombre_tercero: this.objTerceros.nombre,
                detalle: this.txtDetalle.trim(),
                cc: this.selectCentroCosto,
                nombre_centro_costo: centroCosto ? centroCosto.nombre : "",
                conceptocontable: this.objCuentasContables.cuenta,
                nombre_cuenta: this.objCuentasContables.nombre_cuenta,
                cuenta_cja: this.objCuentasCaja.cuenta_caja,
                nombre_cuenta_caja: this.objCuentasCaja.nombre_cuenta_caja,
                valor: valor,
                valor_formato: this.valor_formato
            });

            this.objTerceros = {
                cedulanit: "",
                nombre: ""
            };

            this.objCuentasContables = {
                cuenta: "",
                nombre_cuenta: ""
            };

            this.objCuentasCaja = {
                cuenta_caja: "",
                nombre_cuenta_caja: ""
            };

            this.selectCentroCosto = "";
            this.txtDetalle = "";
            this.valor = "";
            this.valor_formato = "";
            this.txtValorSinFormato = "";
        },

        getDatosIniciales: async function() {
            this.isLoading = true;
            let formData = new FormData();
            const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/ComprobanteCajaMenor/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();

            this.arrVigencias = objData.vigencias;
            this.arrCentroCostos = objData.cc;

            this.isLoading = false;
        },

        getDatos: async function () {
            const formData = new FormData();
            formData.append("id", this.$refs.intConsecutivo.value);

            
            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/ComprobanteCajaMenor/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;


            if (objData.status) {

                this.objComprobante = objData.data;
                this.arrCentroCostos = objData.cc;
                this.detalles = objData.data.detalle.map(item => ({
                    ...item,
                    valor: Number(item.valor),
                    valor_formato: this.$formatNumber(item.valor)
                }));

                this.intConsecutivo = objData.data.id_cajamenor;
                this.arrConsecutivos = objData.consecutivos;

            } else {
                Swal.fire("Error", objData.msg, "error");
            }
        },
        
        async getSearch(intPagina = 1, tipoBusqueda = "buscar") {

            this.intPagina = intPagina;
            this.arrData = [];

            const formData = new FormData();

            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("tipo", tipoBusqueda);
            formData.append("buscar", tipoBusqueda === "cuentas_caja" ? this.searchCuenta : this.strBuscar);
            formData.append("fecha_inicial", this.strFechaInicial);
            formData.append("fecha_final", this.strFechaFinal);
            formData.append("comprobante", this.filtroComprobante);
            formData.append("tercero", this.filtroTercero);
            formData.append("detalle", this.filtroObjeto);
            formData.append("estado", this.strEstado);

            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/GestionCajaMenor/ComprobanteCajaMenor/getBuscar",{method: "POST",body: formData});
            const objData = await response.json();

            this.arrData = objData.data;
            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.isLoading = false;

            this.getBotones();
        },

        // Al cerrar un modal se limpia su búsqueda para que no afecte a los demás
        limpiarBusqueda: function() {
            this.strBuscar = "";
            this.searchCuenta = "";
            this.selectPorPagina = 25;
            this.arrData = [];
        },

        viewEdit:function(id){
            window.location.href=base_url+'/tesoreria/pagos/comprobante-caja-menor/ver/'+id;
        },

        eliminarFila(index){
            this.detalles.splice(index,1);
        },

        getBotones: function() {
            this.arrBotones = [];

            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        selectItem: function({...data}, type = "") {
            if (type === "tercero") {
                this.objTerceros.cedulanit = data.cedulanit;
                this.objTerceros.nombre = data.nombre;
                this.isModalTercero = false;
            }

            if (type === "cuentas_contables") {
                this.objCuentasContables.cuenta = data.cuenta;
                this.objCuentasContables.nombre_cuenta = data.nombre ?? data.nombre_cuenta ;
                this.isModalCuentasContables = false;
            }

            if (type === "cuentas_caja") {
                this.objCuentasCaja.cuenta_caja = data.cuenta;
                this.objCuentasCaja.nombre_cuenta_caja = data.nombre;
                this.isModalCuentasCaja = false;
            }
        },

        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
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

        async guardar(){
            const errores = {};

            if(!this.strFecha){
                errores.fecha = ["El campo Fecha es obligatorio"];
            }
            if(!this.txtObjeto.trim()){
                errores.objeto = ["El campo Objeto es obligatorio"];
            }
            if(this.detalles.length === 0){
                errores.detalles = ["Debe agregar al menos un detalle"];
            }else if(this.detalles.some(item => !(Number(item.valor) > 0))){
                errores.detalles = ["El campo Valor es obligatorio en todas las filas del detalle"];
            }

            if(Object.keys(errores).length > 0){
                this.mostrarErrores(errores);
                return;
            }
            this.errores = {};

            const vue = this;
            const formData = new FormData();
            
            formData.append("fecha", this.strFecha);
            formData.append("objeto", this.txtObjeto);
            formData.append("detalles", JSON.stringify(this.detalles));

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
                    const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/ComprobanteCajaMenor/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;
            
                    
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/tesoreria/pagos/comprobante-caja-menor/ver/'+objData.id;
                            },1500);
                        }
                    
                    }else{
                        this.mostrarErrores(objData.errores, objData.msg);
                    }
                    
                    
                }
            });
            
            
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
            window.location.href=base_url+'/tesoreria/pagos/comprobante-caja-menor/ver/' +id;
            
        },
        

        async updateCabecera() {

            if (Number(this.objComprobante.estado) !== 1) {
                return;
            }

            const errores = {};

            if(!this.objComprobante.fecha){
                errores.fecha = ["El campo Fecha es obligatorio"];
            }
            if(!String(this.objComprobante.objeto || "").trim()){
                errores.objeto = ["El campo Objeto es obligatorio"];
            }
            if(this.detalles.length === 0){
                errores.detalles = ["Debe agregar al menos un detalle"];
            }else if(this.detalles.some(item => !(Number(item.valor) > 0))){
                errores.detalles = ["El campo Valor es obligatorio en todas las filas del detalle"];
            }

            if(Object.keys(errores).length > 0){
                this.mostrarErrores(errores);
                return;
            }
            this.errores = {};

            const result = await Swal.fire({
                title: "¿Estás segur@ de actualizar?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí",
                cancelButtonText: "No, cancelar"
            });

            if (result.isConfirmed) {

                const formData = new FormData();

                formData.append("id", this.intConsecutivo);
                formData.append("fecha", this.objComprobante.fecha);
                formData.append("objeto", this.objComprobante.objeto);
                formData.append("finaliza", Number(this.objComprobante.finaliza) === 1 ? 1 : 0);
                formData.append("detalles", JSON.stringify(this.detalles));

                this.isLoading = true;

                const response = await fetch(
                    base_url + "/Tesoreria/Pagos/GestionCajaMenor/ComprobanteCajaMenor/updateCabecera",
                    {
                        method: "POST",
                        body: formData
                    }
                );

                const objData = await response.json();

                this.isLoading = false;

                if (objData.status) {

                    Swal.fire("Actualizado", objData.msg, "success");
                    this.getDatos();

                } else if (objData.errores) {

                    this.mostrarErrores(objData.errores, objData.msg);

                } else {

                    Swal.fire("Error", objData.msg, "error");

                }
            }
        },

        async anular(data){
            const id = (typeof data === "object" && data !== null) ? data.id_cajamenor : (data || this.objComprobante.id_cajamenor);
            if(!id || Number(this.objComprobante.estado) !== 1) return;

            Swal.fire({
                title: "¿Estás segur@ de anular?",
                text: "",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "Sí",
                cancelButtonText: "No, cancelar"
            }).then(async (result) => {

                if(result.isConfirmed){

                    const formData = new FormData();
                    formData.append("id_cajamenor", id);

                    this.isLoading = true;
                    const response = await fetch( base_url + "/Tesoreria/Pagos/GestionCajaMenor/ComprobanteCajaMenor/anular", { method: "POST",body: formData });
                    const objData = await response.json();
                    this.isLoading = false;

                    if(objData.status){
                        this.objComprobante.estado = 0;
                        Swal.fire("Anulado", objData.msg, "success");
                        setTimeout(() => {
                            location.reload();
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
        isModalCuentasContables(abierto) {
            if (!abierto) this.limpiarBusqueda();
        },
        isModalCuentasCaja(abierto) {
            if (!abierto) this.limpiarBusqueda();
        }
    },

    computed: {

    }
});

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");