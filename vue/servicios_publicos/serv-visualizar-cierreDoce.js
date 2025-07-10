const URLPDF = "serv-cierre-diario-doce-ver-pdf.php";
var app = new Vue({
    el: '#myapp',
	data:{

        loading: false,
        numCierre: '',
        numBilletes: 0,
        numMonedas: 0,
        numConsignaciones: 0,
        numCheques: 0,
        totalConteo: 0,
        ingresos: [],
        error: '',
        totalRecaudo: '',
        totalCaja: '',
        totalBanco: '',
        totalRecaudoPuro: '',
        totalCajaPuro: '',
        totalBancoPuro: '',
        idcodigo: '',
    },

    mounted: function(){

        this.valoresIniciales();
    },

    computed: {
        
    },

    methods: 
    {
        valoresIniciales: function() {
            axios.post('vue/servicios_publicos/serv-visualizar-cierreDoce.php?cod='+this.idcodigo)
            .then((response) => {
                app.numCierre = response.data.consecutivo; 
                document.getElementById('fecha').value = response.data.fecha;
                document.getElementById('diaCierre').value = response.data.fechaCierre;
                app.numBilletes = response.data.numBilletes; 
                app.numMonedas = response.data.numMonedas; 
                app.numConsignaciones = response.data.numConsignaciones; 
                app.numCheques = response.data.numCheques; 
                app.totalConteo = response.data.totalConteo; 
                app.totalRecaudo = response.data.totalRecaudo; 
                app.totalCaja = response.data.totalCaja; 
                app.totalBanco = response.data.totalBanco; 
                app.ingresos = response.data.detalles;
            });
        },

        redireccionar: function() {
            location.href = "serv-cierreDiarioDOCE.php";
        },

        pdf: function() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = URLPDF;       
            
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            let fecha = document.getElementById('fecha').value;
            let fechaCierre = document.getElementById('diaCierre').value;

            addField("consecutivo", this.numCierre);
            addField("fecha", fecha);
            addField("fecha_cierre", fechaCierre);
            addField("total_caja", this.totalCaja);
            addField("total_banco", this.totalBanco);
            addField("total_recaudo", this.totalRecaudo);
            addField("items", JSON.stringify(this.ingresos));
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    }
});