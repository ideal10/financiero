import Button from "../../Components/button.js";
import { ordenarArbol } from "../../../../funciones.js";
const app = ({
    components:{
        "app-button":Button,
    },
    data() {
        return {
            // Modales

            /* General */
            isLoading: false,
            arrCuentas:[],
            arrRubrosSeleccionados:[],
            arrCuentasSeleccionadas:[],
            strFecha: new Date().toISOString().split("T")[0],
            txtNombre:"",
            errores:{},
            arrConsecutivos:[],
            intConsecutivo:0,
            objRubro:{
                id:"",
                nombre:"",
                fecha_creacion:"",
                detalle:[]
            },
            timerBusquedaRubro:null,


            //Filtros
            filtroNombre:'',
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
        if (intPageVal == 1) {
            this.getSearch(1, "rubro_ingreso");
            this.getCuentasIngresos();
        } else if (intPageVal == 3) {
            this.getSearch();
        } else if (intPageVal == 2) {
            this.getSearch(1, "rubro_ingreso");
            this.getCuentasIngresos();
        }
 
    },
    methods: {

        debounceSearch(timerProp, callback, delay = 400) {
            clearTimeout(this[timerProp]);
            this[timerProp] = setTimeout(() => {
                callback();
            }, delay);
        },

        onSearchRubro() {
            this.debounceSearch('timerBusquedaRubro', () => {
                this.getSearch(1);
            });
        },

        getCuentasIngresos: async function () {

            const formData = new FormData();

            this.isLoading = true;

            const response = await fetch(base_url + "/Presupuesto/Herramientas/ClasificadoresIngresos/getCuentasIngresos",{ method: "POST",body: formData});
            const objData = await response.json();

            this.isLoading = false;

            this.arrCuentas = objData;

            if (this.$refs.pageType.value == 2) {
                this.getDatos();
            }


        },


       getSearch: async function (intPagina=1,tipoBusqueda="buscar") {
            if (this.$refs.pageType.value == 1 || this.$refs.pageType.value == 2) tipoBusqueda = "rubro_ingreso";
            this.intPagina = intPagina;
            this.arrData = [];

            const formData = new FormData();
            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar", this.strBuscar);


            if (tipoBusqueda == "rubro_ingreso") {
                formData.append("rubro",this.strRubro); 
            } else {
                formData.append("nombre", this.filtroNombre);
                formData.append("estado",this.strEstado);
            }

            this.isLoading = true;

            const response = await fetch(base_url + "/Presupuesto/Herramientas/ClasificadoresIngresos/getBuscar",{ method: "POST",body: formData});
            const objData = await response.json();

            this.isLoading = false;

            this.arrData = objData.data;
            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;

            this.getBotones();
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        seleccionarRubro:function(rubro){
           
            let index = this.arrRubrosSeleccionados.findIndex(
            item => item.codigo === rubro.codigo
            );

            if (index !== -1) {
                this.arrRubrosSeleccionados.splice(index, 1);
            } else {
                this.arrRubrosSeleccionados.push(rubro);
            }

            this.arrCuentasSeleccionadas = ordenarArbol(
                this.arrCuentas,
                this.arrRubrosSeleccionados
            );
        },


        rubroSeleccionado: function (rubro) {
            for (let i = 0; i < this.arrRubrosSeleccionados.length; i++) {
                if (this.arrRubrosSeleccionados[i].codigo === rubro.codigo) {
                    return true;
                }
            }

            return false;
        },


        async guardar(){
            const vue = this;
           

            const formData = new FormData();
            
            formData.append("fecha",this.strFecha);
            formData.append("nombre", this.txtNombre);
            const detallesGuardar = this.arrCuentasSeleccionadas.map(rubro => {

                const rubroOriginal = this.arrRubrosSeleccionados.find(item =>
                    item.codigo === rubro.codigo
                );

                return {
                    ...rubro,
                    codigo: rubroOriginal?.codigo_completo || rubro.codigo
                };
            });

            formData.append("detalles", JSON.stringify(detallesGuardar));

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
                    const response = await fetch(base_url+"/Presupuesto/Herramientas/ClasificadoresIngresos/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;
            
                    
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/presupuesto/herramientas/clasificadores-ingresos/ver/'+objData.id;
                            },1500);
                        }
                    
                    }else{
                        this.errores = objData.errores || {};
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
                    formData.append("id_clasificador", data.id);


                    this.isLoading = true;
                    const response = await fetch(base_url+"/Presupuesto/Herramientas/ClasificadoresIngresos/anular",{method:"POST",body:formData});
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

    
        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/presupuesto/herramientas/clasificadores-ingresos/ver/' +id;
        },

        viewEdit:function(id){
            window.location.href=base_url+'/presupuesto/herramientas/clasificadores-ingresos/ver/'+id;
            
        },

        getDatos: async function(){
            const id = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("id", id);

            this.isLoading = true;
            const response = await fetch( base_url + "/Presupuesto/Herramientas/ClasificadoresIngresos/getDatos",{method: "POST", body: formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status){
                this.objRubro = objData.data;
                this.txtNombre = objData.data.nombre;
                this.intConsecutivo=this.objRubro.id;
                this.arrConsecutivos= objData.consecutivos;

                const detalles = objData.data.detalle;

                this.arrRubrosSeleccionados = detalles
                    .filter(data => data.tipo === "C")
                    .map(data => {

                        const rubroOriginal = this.arrData.find(rubro =>
                            rubro.codigo_completo === data.rubros ||
                            rubro.codigo === data.rubros
                        );

                        return {
                            ...(rubroOriginal || {}),
                            codigo: rubroOriginal
                                ? rubroOriginal.codigo
                                : data.rubros,
                            codigo_completo: data.rubros,
                            nombre: data.nombre,
                            tipo: data.tipo
                        };
                    });

                this.arrCuentasSeleccionadas = ordenarArbol(
                    this.arrCuentas,
                    this.arrRubrosSeleccionados
                );
            } else {
                console.log(objData.msg);
            }
        },

        async updateCabecera(){
            Swal.fire({
                title: "¿Estás segur@ de actualizar la información?",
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

                    formData.append("id_clasificador", this.objRubro.id);
                    formData.append("nombre", this.txtNombre);
                    const detallesGuardar = this.arrCuentasSeleccionadas.map(rubro => {
                        const rubroOriginal = this.arrRubrosSeleccionados.find(item =>
                            item.codigo === rubro.codigo
                        );

                        return {
                            ...rubro,
                            codigo: rubroOriginal?.codigo_completo || rubro.codigo
                        };
                    });

                    formData.append("detalles", JSON.stringify(detallesGuardar));
                    

                    this.isLoading = true;
                    const response = await fetch(base_url + "/Presupuesto/Herramientas/ClasificadoresIngresos/updateCabecera",{method: "POST", body: formData});
                    const objData = await response.json();
                    this.isLoading = false;

                    if(objData.status){
                        Swal.fire("Actualizado", objData.msg, "success");
                    } else {
                        this.errores = objData.errores || {}
                    }
                }
            });
        },
  
        
      
    },
    computed: {
    
    }
})
const App = Vue.createApp(app);
App.mount("#myapp");