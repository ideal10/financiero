const URL = "transporte/controllers/RegistroAutomotorController.php";

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            /* general */
            isLoading: false,
            txtSearch: '',
            id: 0,
            tabs: '1',

            /* Datos Basicos */
            dateTramite: '',
            placa: '',
            documentPropietario: '',
            namePropietario: '',

            /* Caracterizacion de vehiculo */
            

            /* Modal terceros */
            modalTerceros: false,
            arrTerceros: [], arrTercerosCopy: [],
            txtSearchTercero: '',

            /* Modal Clases */
            modalClases: '',
            arrClases: [], arrClasesCopy: [],
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;
        if(this.intPageVal == 1){
            this.getDataCreate();
        }else if(this.intPageVal == 2){
            this.getDaraSearch();
        }else if(this.intPageVal == 3){
            this.getDataEdit();
        }
    },
    methods: {
        async getDataCreate() {
            let formData = new FormData();
            formData.append("action", "getDataCreate");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrTercerosCopy = objData.terceros;
            this.isLoading = false;
        },


        filterArray(option) {
            let search = "";
            let data = [];

            switch (option) {
                case "modalTercero":
                    search = this.txtSearchTercero.toLowerCase();
                    this.arrTerceros = [...this.arrTercerosCopy.filter(e=>e.cedulanit.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                    break;
            
                case "inputTercero":
                    search = this.documentPropietario.toLowerCase();
                    data = JSON.parse(JSON.stringify(this.arrTercerosCopy.filter(e=>e.cedulanit==search)));
                    if (data.length > 0) {
                        this.fillForm('tercero', data[0]);
                    } else {
                        Swal.fire("Atención!","El documento del propietario no fue encontrado","warning");
                        this.documentPropietario = this.namePropietario = "";
                    }               
                    break;
                    
                default:
                    console.log("Error, opción no encontrada");
                    break;
            }
        },

        fillForm(option, item) {
            switch (option) {
                case "tercero":
                    this.documentPropietario = item.cedulanit;
                    this.namePropietario = item.nombre;
                    this.txtSearchTercero = "";
                    this.modalTerceros = false;
                    this.arrTerceros = [];
                    break;
            
                default:
                    break;
            }
        }
    },
    computed:{

    }
})
