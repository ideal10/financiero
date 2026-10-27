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
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            filtroNombre:'',
            strEstado:"",
            arrEstados:[],
            selectTipoCuenta: "",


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
            this.getSearch(1, "rubro_gasto");
            this.getCuentasGastos();
        } else if (intPageVal == 3) {
            this.getSearch();
        } else if (intPageVal == 2) {
            this.getSearch(1, "rubro_gasto");
            this.getCuentasGastos();
            this.getDatos();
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
                this.getSearch(1, "rubro_gasto");
            });
        },

        getCuentasGastos: async function () {

            const formData = new FormData();

            this.isLoading = true;

            const response = await fetch(base_url + "/Presupuesto/Herramientas/ClasificadoresGastos/getCuentasGastos",{ method: "POST",body: formData});
            const objData = await response.json();

            this.isLoading = false;

            this.arrCuentas = objData;

        },

        
        getSearch: async function (intPagina = 1, tipoBusqueda="buscar") {
            this.intPagina = intPagina;
            this.arrData = [];

            const formData = new FormData();
            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("buscar", this.strBuscar);
            formData.append("tipo",tipoBusqueda);
            formData.append("tipo_cuenta", this.selectTipoCuenta);

            if (tipoBusqueda == "rubro_gasto") {
                formData.append("rubro",this.strRubro); 
            } else {
                formData.append("fecha_inicial",this.strFechaInicial);
                formData.append("fecha_final",this.strFechaFinal);
                formData.append("nombre", this.filtroNombre);
                formData.append("estado",this.strEstado);
            }

            this.isLoading = true;

            const response = await fetch(
            base_url + "/Presupuesto/Herramientas/ClasificadoresGastos/getBuscar",{method: "POST", body: formData});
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

        seleccionarRubro: function(rubro){

            let inversion = rubro.tipo_clasificador == "inversion";

            let index = this.arrRubrosSeleccionados.findIndex(item =>
                inversion
                    ? item.tipo_clasificador == "inversion" &&
                    item.codigo === rubro.codigo &&
                    item.indicador === rubro.indicador 
                    : item.tipo_clasificador == "funcionamiento" &&
                    item.codigo === rubro.codigo

            );

            if (index !== -1) {
                this.arrRubrosSeleccionados.splice(index, 1);
            } else {
                this.arrRubrosSeleccionados.push(rubro);
            }

            let rubrosInversion = this.arrRubrosSeleccionados.filter(
                item => item.tipo_clasificador == "inversion"
            );

            let funcionamiento = this.arrRubrosSeleccionados.filter(
                item => item.tipo_clasificador == "funcionamiento"
            );

            this.arrCuentasSeleccionadas = [
                ...ordenarArbol(this.arrCuentas, funcionamiento),
                ...this.construirArbolInversion(rubrosInversion)
            ];
            
        },

        
        construirArbolInversion: function(rubros) {
            let cuentas = [];
            let nivelesAgregados = new Set();
            let proyectosSeleccionados = new Set();

            rubros.forEach(rubro => {

                let niveles = [
                    { codigo: rubro.sector, tipo_inversion: "sector" },
                    { codigo: rubro.programa, tipo_inversion: "programa" },
                    { codigo: rubro.subprograma, tipo_inversion: "subprograma" },
                    { codigo: rubro.producto, tipo_inversion: "producto" },
                    { codigo: rubro.indicador, tipo_inversion: "programatico" }
                ];

                niveles.forEach(nivel => {

                    let cuenta = this.arrCuentas.find(item =>
                        item.tipo_inversion === nivel.tipo_inversion &&
                        (
                           (item.codigo) ===(nivel.codigo) ||
                            (item.cuenta) === (nivel.codigo)
                        )
                    );

                    if (cuenta) {
                        const claveNivel = [
                            cuenta.tipo_inversion,
                            cuenta.cuenta ?? cuenta.codigo
                        ].join("|");

                        if (!nivelesAgregados.has(claveNivel)) {
                            nivelesAgregados.add(claveNivel);

                            cuentas.push({
                                ...cuenta,
                                codigo: cuenta.cuenta
                            });
                        }
                    }

                });


                const claveProyecto = (rubro.codigo);

                if (!proyectosSeleccionados.has(claveProyecto)) {
                    proyectosSeleccionados.add(claveProyecto);

                    cuentas.push({
                        ...rubro,
                        codigo: rubro.codigo,
                        nombre: rubro.nombre,
                        tipo_inversion: "proyecto",
                        tipo: "A"
                    });
                }

            });

            return cuentas;
        },


        rubroSeleccionado: function(rubro) {

            let inversion = rubro.tipo_clasificador == "inversion";

            return this.arrRubrosSeleccionados.some(item =>
                inversion
                    ? item.tipo_clasificador == "inversion" &&
                    item.codigo === rubro.codigo &&
                    item.indicador === rubro.indicador 
                    : item.tipo_clasificador == "funcionamiento" &&
                    item.codigo === rubro.codigo 
            );
        },

        getDatos: async function(){
            const id = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("id", id);

            this.isLoading = true;
            const response = await fetch(base_url + "/Presupuesto/Herramientas/ClasificadoresGastos/getDatos",{method: "POST", body: formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status){
                this.objRubro = objData.data;
                this.txtNombre = objData.data.nombre;
                this.intConsecutivo=objData.data.id;
                this.arrConsecutivos= objData.consecutivos;

                const detalles = objData.data.detalle;
                const cuentasArbol= this.arrCuentas;

                const enCuentasArbol = codigo =>
                    cuentasArbol.some(cuenta=>
                        (cuenta.codigo) === (codigo) ||
                        (cuenta.cuenta) === (codigo)
                    );
                    
                this.arrRubrosSeleccionados = detalles  
                .filter(detalle => {
                    if (detalle.tipo === "C") {
                        return true;
                    }

                    return (
                        detalle.tipo === "A" &&
                        !enCuentasArbol(detalle.rubros)
                    );
                })
                .map(detalle => {
                    const rubroFuncionamiento = detalle.tipo === "C";

                    const rubroOriginal = (this.arrData).find(rubro =>
                        (rubro.codigo) ===(detalle.rubros) &&
                        rubro.tipo_clasificador === (
                            rubroFuncionamiento
                                ? "funcionamiento"
                                : "inversion"
                        )
                    );

                    return {
                        ...(rubroOriginal),
                        codigo: detalle.rubros,
                        nombre: detalle.nombre,
                        tipo: detalle.tipo,
                        tipo_clasificador: rubroFuncionamiento
                            ? "funcionamiento"
                            : "inversion"
                    };
                }); 

               const cuentasSeleccionadas = new Map();

                detalles.forEach(detalle => {
                    const cuentaArbol = cuentasArbol.find(cuenta =>
                        (cuenta.codigo) === (detalle.rubros) ||
                        (cuenta.cuenta) === (detalle.rubros)
                    );

                    const cuenta = cuentaArbol
                        ? { ...cuentaArbol }
                        : {
                            codigo: detalle.rubros,
                            nombre: detalle.nombre,
                            tipo: detalle.tipo
                        };

                    cuenta.codigo = detalle.rubros;
                    cuenta.nombre = detalle.nombre;
                    cuenta.tipo = detalle.tipo;

                    if (!cuentasSeleccionadas.has(detalle.rubros)) {
                        cuentasSeleccionadas.set((detalle.rubros), cuenta);
                    }
                });

                this.arrCuentasSeleccionadas = Array.from(
                    cuentasSeleccionadas.values()
                );

                
            } else {
                console.log(objData.msg);
            }
        },

        async guardar(){
            const vue = this;
           

            const formData = new FormData();
            
            formData.append("fecha",this.strFecha);
            formData.append("nombre", this.txtNombre);
            formData.append("detalles",JSON.stringify(this.arrCuentasSeleccionadas));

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
                    const response = await fetch(base_url+"/Presupuesto/Herramientas/ClasificadoresGastos/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    this.isLoading = false;
            
                    
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                             setTimeout(function(){
                                window.location.href=base_url+'/presupuesto/herramientas/clasificadores-gastos/ver/'+objData.id;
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
                    const response = await fetch(base_url+"/Presupuesto/Herramientas/ClasificadoresGastos/anular",{method:"POST",body:formData});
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
            let index = this.arrConsecutivos.findIndex(e => e.id == id);

            if(index === -1)return;
            
            if(type=="next" && this.arrConsecutivos[index + 1]){
                id = this.arrConsecutivos[index + 1].id;
            }else if(type=="prev" && this.arrConsecutivos[index - 1]){
                id = this.arrConsecutivos[index - 1].id;
            }
            window.location.href=base_url+'/presupuesto/herramientas/clasificadores-ingresos/ver/' +id;
            
        },

        viewEdit:function(id){
            window.location.href=base_url+'/presupuesto/herramientas/clasificadores-gastos/ver/'+id;
            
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
                    formData.append("detalles", JSON.stringify(this.arrCuentasSeleccionadas));

                    this.isLoading = true;
                    const response = await fetch(base_url + "/Presupuesto/Herramientas/ClasificadoresGastos/updateCabecera",{method: "POST", body: formData});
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