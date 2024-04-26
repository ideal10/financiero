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
			const response = await fetch(URL,{method:"POST", body:formData});
			const objData = await response.json();
			this.arrData = objData;
		},
        save: async function(){
            const formData = new FormData();
			formData.append("action","save");
			const response = await fetch(URL,{method:"POST", body:formData});
			const objData = await response.json();
			if(objData.status){
                Swal.fire("Guardado","Reconocimiento predial guardado en contabilidad","success");
            }else{
                Swal.fire("Error","Ha ocurrido un error, inténtelo de nuevo.","error");
            }
        },
		formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
	},
	computed:{

	}
})
