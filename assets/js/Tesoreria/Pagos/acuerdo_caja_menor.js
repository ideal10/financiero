import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber } from "../../utils/generales.js";
const app = ({
    components:{
         "boton": Button
    },
    data() {
        return {
            // Modales
            isModalCrearAcuerdo:false,
            isModalEditarAcuerdo:false,

            /* General */
            isLoading: false,
            strFecha: new Date().toISOString().split("T")[0],
            valor:'',
            valor_formato:'',
            txtValorSinFormato:'',
            txtDetalleAcuerdo:'',
            txtNumeroAcuerdo: '',
            errores:{},
            arrConsecutivos:[],
            intConsecutivo:0,
            arrConsecutivos:[],
            intConsecutivo:0,
            objAcuerdo:{
                id_acuerdo:"",
                fecha:"",
                detalle_acuerdo:"",
                consecutivo:"",
                valor:0
            },
            
            //Filtros
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            filtroNumeroAcuerdo:'',
            filtroDetalleAcuerdo:'',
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
        this.getSearch();
       

    },
    methods: {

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
            if(!String(this.txtNumeroAcuerdo || "").trim()){
                errores.numero = ["El campo Numero Acuerdo es obligatorio"];
            }
            if(!(Number(cleanFormatNumber(this.valor)) > 0)){
                errores.valor = ["El campo Valor es obligatorio"];
            }
            if(!String(this.txtDetalleAcuerdo || "").trim()){
                errores.detalle = ["El campo Acto Administrativo es obligatorio"];
            }

            if(Object.keys(errores).length > 0){
                this.mostrarErrores(errores);
                return;
            }
            this.errores = {};

            const vue = this;
            const formData = new FormData();
            
            formData.append("fecha",this.strFecha);
            formData.append("numero", this.txtNumeroAcuerdo);
            formData.append("valor", this.valor);
            formData.append("detalle", this.txtDetalleAcuerdo);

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
                    const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/AcuerdoCajaMenor/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;
                    
                    if(objData.status){
                        this.isModalCrearAcuerdo = false;
                        this.strFecha = new Date().toISOString().split("T")[0];
                        this.txtNumeroAcuerdo = "";
                        this.txtDetalleAcuerdo = "";
                        this.valor = "";
                        this.valor_formato = "";
                        this.errores = {};
                        await this.getSearch(1);
                        Swal.fire("Guardado",objData.msg,"success");

                    }else{
                        this.mostrarErrores(objData.errores, objData.msg);
                    }
                    
                }
            });
            
            
        },

        getSearch: async function(intPagina = 1){

            this.intPagina = intPagina;
            this.arrData = [];

            const formData = new FormData();

            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);

            formData.append("fecha_inicial", this.strFechaInicial);
            formData.append("fecha_final", this.strFechaFinal);
            formData.append("numero", this.filtroNumeroAcuerdo);
            formData.append("detalle", this.filtroDetalleAcuerdo);
            formData.append("estado", this.strEstado);

            this.isLoading = true;

            const response = await fetch(base_url + "/Tesoreria/Pagos/GestionCajaMenor/AcuerdoCajaMenor/getBuscar",{ method: "POST", body: formData });

            const objData = await response.json();

            this.isLoading = false;

            this.arrData = objData.data;
            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;

            this.getBotones();
        },
        
        eliminarFila(index){
            this.detalles.splice(index,1);
        },
        
        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
        },

        abrirModalCrear(){
            this.errores = {};
            this.isModalCrearAcuerdo = true;
        },
       
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        async anular(data){ 
            Swal.fire({
                title:"¿Estás segur@ de anular?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async (result)=>{
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("id_acuerdo", data.id_acuerdo);


                    this.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/AcuerdoCajaMenor/anular",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;

                    
                    if(objData.status){
                        this.isModalEditarAcuerdo = false;
                        this.getSearch();
                        Swal.fire("Anulado", objData.msg, "success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
                        
        },

        async updateCabecera(data){
            const errores = {};

            if(!this.objAcuerdo.fecha){
                errores.fecha = ["El campo Fecha es obligatorio"];
            }
            if(!String(this.objAcuerdo.consecutivo || "").trim()){
                errores.numero = ["El campo Numero Acuerdo es obligatorio"];
            }
            if(!(Number(cleanFormatNumber(this.objAcuerdo.valor)) > 0)){
                errores.valor = ["El campo Valor es obligatorio"];
            }
            if(!String(this.objAcuerdo.detalle_acuerdo || "").trim()){
                errores.detalle = ["El campo Acto Administrativo es obligatorio"];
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
                    
                    formData.append("id_acuerdo", this.objAcuerdo.id_acuerdo);
                    formData.append("fecha", this.objAcuerdo.fecha);
                    formData.append("numero", this.objAcuerdo.consecutivo);
                    formData.append("valor", cleanFormatNumber(this.objAcuerdo.valor));
                    formData.append("detalle", this.objAcuerdo.detalle_acuerdo);
                            
                    this.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/AcuerdoCajaMenor/updateCabecera",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;
                                     
                    if(objData.status){
                        this.isModalEditarAcuerdo = false;
                        await this.getSearch();
                        Swal.fire("Actualizado", objData.msg, "success");
                    }else if(objData.errores){
                        this.mostrarErrores(objData.errores, objData.msg);
                    }else{
                        Swal.fire("Error", objData.msg, "error");
                    }
                    
                }
            });
        },

        getDatos:async function(id){
            let formData = new FormData();
            formData.append("id",id);
            
            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Pagos/GestionCajaMenor/AcuerdoCajaMenor/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status){
                this.errores = {};
                this.objAcuerdo = objData.data; 
                this.isModalEditarAcuerdo = true;
            }else{
                console.log(objData.msg);
            }
            
        },
       
 
    },
    computed: {
    
    }
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");