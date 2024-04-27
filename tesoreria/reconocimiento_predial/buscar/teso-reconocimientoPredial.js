const URL ='tesoreria/reconocimiento_predial/buscar/teso-reconocimientoPredial.php';

var app = new Vue({
	el:"#myapp",
	data() {
		return {
			isLoading:false,
			arrData:[],
            txtVigencia: new Date().getFullYear()
		}
	},
	mounted() {
		this.getData();
	},
	methods: {

		getData: async function(){
			const formData = new FormData();
			formData.append("action","get");
            this.isLoading = true;
			const response = await fetch(URL,{method:"POST", body:formData});
			const objData = await response.json();
			this.arrData = objData;
            this.isLoading = false;
		},
        save: async function(){
            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("action","save");
                    const response = await fetch(URL,{method:"POST", body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        window.location.reload();
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });

        },
		formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
	},
	computed:{

	}
})
