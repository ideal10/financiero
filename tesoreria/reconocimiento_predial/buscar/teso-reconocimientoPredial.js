const URL ='tesoreria/reconocimiento_predial/buscar/teso-reconocimientoPredial.php';

var app = new Vue({
	el:"#myapp",
	data() {
		return {
			isLoading:false,
			arrData:[],
            txtVigencia: new Date().getFullYear(),
            txtLimite: 0,
            txtResultados: 0,
            intIncremento:500
		}
	},
	mounted() {
		this.getData();
	},
	methods: {

		getData: async function(){
			const formData = new FormData();
			formData.append("action","get");
            formData.append("limit",this.txtLimite);
            this.isLoading = true;
			const response = await fetch(URL,{method:"POST", body:formData});
			const objData = await response.json();
			this.arrData = objData.predios;
            this.txtResultados = objData.resultados;
            this.isLoading = false;
		},
        save: async function(){
            const formData = new FormData();
            formData.append("action","save");
            formData.append("limit",this.txtLimite);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST", body:formData});
            const objData = await response.json();
            if(objData.status){
                this.txtLimite+= objData.incremento,
                await this.getData();
                this.isLoading = false;
                Swal.fire("Guardado",objData.msg,"success");
                setTimeout(function(){
                    window.location.reload();
                },1500);
            }else{
                Swal.fire("Error",objData.msg,"error");
            }
        },
		formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
	},
	computed:{

	}
})
