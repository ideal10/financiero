import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber } from "../../utils/generales.js";
const app = ({
    components:{
        "app-button":Button,
    },
    data() {
        return {
            // Modales
            isModalRubroIngreso:false,

            /* General */
            isLoading: false,
            strFecha: new Date().toISOString().split("T")[0],
            objCuenta:{nombre:"",codigo:""},
            valor:'',
            valor_formato:'',
            txtValorSinFormato:'',
            detalles:[],
            txtConcepto:'',
            txtTotal:0,
            errores:{},
            arrConsecutivos:[],
            intConsecutivo:0,
            strRubro:"",
            objRubro:{
                id_rubro:"",
                fecha:"",
                concepto:"",
                detalle:[]
            },
            arrConsecutivos:[],
            intConsecutivo:0,
            

            //Filtros
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            filtroRubro:'',
            filtroConcepto:'',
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
            this.getSearch();
        } else if (intPageVal == 2) {
            this.getDatos();
        }
        

    },
    methods: {
      
       
        
        add:function(){
            this.errores = {};

            if (!this.objCuenta || !this.objCuenta.codigo) {
                this.errores.rubro = ["Debe seleccionar un rubro."];
            }

            if (!this.valor || Number(this.valor) <= 0) {
                this.errores.valor = ["El valor debe ser mayor que cero."];
            }

            if (Object.keys(this.errores).length > 0) {
                return;
            }
            
            this.detalles.push({
                codigo:this.objCuenta.codigo,
                rubro:this.objCuenta.nombre,
                nombre:this.objCuenta.nombre,
                fuente:this.objCuenta.fuente,
                fuentenombre:this.objCuenta.nombre_fuente,
                nombre_fuente:this.objCuenta.nombre_fuente,
                dependencia:this.objCuenta.dependencia,
                dependencianombre:this.objCuenta.nombre_dependencia,
                nombre_dependencia:this.objCuenta.nombre_dependencia,
                vigencia:this.objCuenta.vigencia_cuenta,
                vigencia_codigo: this.objCuenta.vigencia,
                vigencianombre:this.objCuenta.nombre_vigencia,
                nombre_vigencia:this.objCuenta.nombre_vigencia,
                medio_pago:this.objCuenta.medio_pago,
                valor: Number (this.valor),
                valor_formato: formatNumber(Number(this.valor))
            })
            
           
            
            this.objCuenta = {nombre: "",codigo: ""};
            this.valor = '';
            this.valor_formato = '';
            this.txtValorSinFormato = '';

        },
        eliminarFila(index){
            this.detalles.splice(index,1);
        },

        
        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
            //this.updateValores(data);
        },
       

        getSearch:async function (intPagina=1,tipoBusqueda="buscar"){
            this.intPagina = intPagina;
            this.arrData = [];


            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",this.strBuscar);

            if (tipoBusqueda == "rubro_ingreso") {
                formData.append("rubro",this.strRubro); 
            } else {
                formData.append("fecha_inicial",this.strFechaInicial);
                formData.append("fecha_final",this.strFechaFinal);
                formData.append("No_rubro", this.filtroRubro);
                formData.append("concepto", this.filtroConcepto);
                formData.append("estado",this.strEstado);
            }


            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Herramientas/ReversionRubros/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            
            this.arrData=objData.data;
            this.intInicioPagina=objData.start_page;
            this.intTotalBotones=objData.limit_page;
            this.intTotalPaginas=objData.total_pages;
            this.intTotalResultados = objData.total_records;
        
            
            this.getBotones();
            //this.isLoading = false;
        },

        async guardar(){
            const vue = this;
            const formData = new FormData();
            
            formData.append("fecha",this.strFecha);
            formData.append("concepto", this.txtConcepto);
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
                    const response = await fetch(base_url+"/Presupuesto/Herramientas/ReversionRubros/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;
            
                    
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/presupuesto/herramientas/reversion-rubros/ver/'+objData.id;
                            },1500);
                        }
                    
                    }else{
                        this.errores = objData.errores || {};
                    }
                    
                    
                }
            });
            
            
        },

        selectItem:function({...item},type=""){
            if(type =="rubro_ingreso"){
                this.objCuenta = item;
                this.isModalRubroIngreso = false;
            }    
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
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
            window.location.href=base_url+'/presupuesto/herramientas/reversion-rubros/ver/' +id;
            
        },

        viewEdit:function(id){
            window.location.href=base_url+'/presupuesto/herramientas/reversionrubros/ver/'+id;
            
        },

          getDatos:async function(){
            const id = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("id",id);
            
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Herramientas/ReversionRubros/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status){
                this.objRubro = objData.data; 
                this.detalles = (objData.data.detalle).map(data => ({
                    ...data,
                    valor: Number(data.valor),
                    valor_formato: formatNumber(Number(data.valor))
                }));
                this.intConsecutivo=this.objRubro.id_rubro;
                this.arrConsecutivos= objData.consecutivos;

            }else{
                console.log(objData.msg);
            }
            
        },

        async updateCabecera(data){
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
                    
                    formData.append("id_rubro", this.objRubro.id_rubro);
                    formData.append("fecha", this.objRubro.fecha);
                    formData.append("concepto", this.objRubro.concepto);
                    formData.append("total", this.objRubro.total);
                    formData.append("detalles", JSON.stringify(this.detalles));
                    
                    this.isLoading = true;
                    const response = await fetch(base_url+"/Presupuesto/Herramientas/ReversionRubros/updateCabecera",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;
                                     
                    if(objData.status){
                        Swal.fire("Actualizado", objData.msg, "success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                    
                }
            });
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
                    formData.append("id_rubro", data.id_rubro);


                    this.isLoading = true;
                    const response = await fetch(base_url+"/Presupuesto/Herramientas/ReversionRubros/anular",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;

                    
                    if(objData.status){
                        this.getSearch();
                        Swal.fire("Anulado", objData.msg, "success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
                        
        },

 
    },
    computed: {
        mostrarFecha: function () {
            return this.strFecha;
        },
         total(){
            let suma = 0;
            this.detalles.forEach(item => {
                suma+= Number(item.valor);
            });
            return suma;
        }
    
    }
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");