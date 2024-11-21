const URL = "planeacion/planDesarrollo/controllers/indicadorResultados_controller.php";

var app = new Vue({
    el:"#myapp",
    components: { Multiselect: window.VueMultiselect.default },
    data() {
        return {
            isLoading: false,
            dataSearch: [],
            dataSearchCopy: [],
            txtSearch: '',
            id: 0, 
            arrConsecutivos: [],
            modalIndicadores: false,
            indicadores: [],
            indicadoresCopy: [],
            indicadorId: 0,
            codIndicador: '',
            nombreIndicador: '',
            unidadMedida: '',
            metaCuatrienio: '',
            ejesEstrategicos: [],
            ejesSelected: [],
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;

        if (this.intPageVal == 1) {
            this.get();
        } else if (this.intPageVal == 2) {
            this.getSearch();
        } else if (this.intPageVal == 3) {
            this.getEdit();
        }
    },
    methods: {
        /* metodos para traer información */
        async get() {
            const formData = new FormData();
            formData.append("action","get");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.indicadores = this.indicadoresCopy = objData.indicadores;
            this.ejesEstrategicos = objData.ejes;
        },

        /* metodos para procesar información */
        async searchData(option) {
            let search = "";

            switch (option) {
                case "modalIndicador":
                    search = this.txtSearch.toLowerCase();
                    this.indicadores = [...this.indicadoresCopy.filter(e=>e.codigo_indicador.toLowerCase().includes(search) || e.nombre_indicador.toLowerCase().includes(search) )];
                    this.txtResultados = this.indicadores.length;
                    break;

                default:
                    console.log("Error, opción no encontrada");
                    break;
            }    
        },

        selectItem(option, item) {
            switch (option) {
                case "selectIndicador":
                        this.codIndicador = item.codigo_indicador;
                        this.nombreIndicador = item.nombre_indicador;
                        this.unidadMedida = item.unidad_medida;
                        this.indicadorId = item.id;
                        this.modalIndicadores = false;
                        this.indicadores = this.indicadoresCopy;
                        this.txtSearch = "";
                    break;
            
                default:
                    console.log("Error, opción no encontrada");
                    break;
            }
        },
        
        nextItem:function(type){
            let id = this.id;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href="plan-editaEjeEstrategico"+'?id='+id;
        },

        /* Metodos para guardar o actualizar información */
        async save() {
            if (this.codIndicador == "" || this.nombreIndicador == "" || this.unidadMedida == "") {
                Swal.fire("Atención!","Debes seleccionar un código indicador","warning");
                return false;
            }

            if (this.metaCuatrienio == "" || this.metaCuatrienio == 0) {
                Swal.fire("Atención!","Debes colocar una meta cuatrienio","warning");
                return false;
            }

            if (this.ejesSelected.length == 0) {
                Swal.fire("Atención!","Debes seleccionar al menos un eje estrategico","warning");
                return false;
            }

            const formData = new FormData();
            formData.append("action","save");
            formData.append("indicadorId", this.indicadorId);
            formData.append("metaCuatrienio", this.metaCuatrienio);
            formData.append("ejes", JSON.stringify(this.ejesSelected));

            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result) {
                if(result.isConfirmed) {
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();

                    if (objData.status) {
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.reload();
                                // window.location.href="serv-visualizaRadicadoPqr"+'?id='+objData.id;
                            },1500);
                        }
                    }
                    else {
                        Swal.fire("Error!",objData.msg,"warning");
                    }
                }
            });
        },

        /* Formatos para mostrar información */
    },
    computed:{

    }
})
