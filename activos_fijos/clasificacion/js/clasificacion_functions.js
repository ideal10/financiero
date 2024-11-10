const URL = 'activos_fijos/clasificacion/controllers/clasificiacion_controller.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading: false,
            txtSearch: '',
            txtResultados: 0,
            clases: [],
            grupos: [],
            tipos: [],
            data: {
                claseId: '0',
                grupoId: '0',
                tipoId: '000',
                nameTipo: '',
                meses: 0,
                salvamento: 0,
            },
            codClase: '',
            codGrupo: '',
        }
    },
    mounted() {
        this.intPageVal = this.$refs.pageType.value;

        if (this.intPageVal == 1) {
            this.getData();
        } else {
            this.getSearch();
        }
    },
    methods: {
        async getData() {
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.clases = objData.clases;
            this.grupos = objData.grupos;
        },

        async getSearch() {
            const formData = new FormData();
            formData.append("action","get_search");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.clases = objData.clases;
            this.grupos = objData.grupos;
            this.tipos = objData.tipos;
        },

        async save() {
            if (this.data.claseId == '0' || this.data.grupoId == '0' || this.data.tipoId == '000' || this.data.tipoId == "" || this.nameTipo == ""){
                Swal.fire("Atención!","Todos los campos con * son obligatorios","warning");
                return false;
            }

            if (this.data.meses < 0 || this.data.salvamento < 0) {
                Swal.fire("Atención!","Los meses depreciados y el salvamento no pueden ser menor a 0","warning");
                return false;
            }

            const formData = new FormData();
            formData.append("action","save");
            formData.append("data", JSON.stringify(this.data));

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
                        setTimeout(function(){
                            window.location.reload();
                        },1000);
                    }
                    else {
                        Swal.fire("Error!",objData.msg,"warning");
                    }
                }
            });
        },

        selectClase(item) {
            this.codGrupo = "";
            this.codClase = item.codigo;
        },

        selectGrupo(item) {
            this.codGrupo = item.codigo;
            console.log(this.codGrupo);
        },
    },
    computed:{

    }
})
