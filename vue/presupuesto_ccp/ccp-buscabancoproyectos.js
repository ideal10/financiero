var app = new Vue({ 
	el: '#myapp',
	data:
	{
		proyectos:[],
		proyecto:'',
		search: {keyword: ''},
		showModal: false,
	},
	mounted: 
	function()
	{
		this.cargabase();
	},
	computed:
	{
		
	},
	methods:
	{
		cargabase: async function()
		{
			await axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?visualizar=cabecera')
			.then(
				(response)=>
				{
					this.proyectos = response.data.codigos;
				}
			);
		},
		editarsector: function()
		{
			
		},
		searchMonitor: async function()
		{
			var keyword = this.toFormData(this.search);
			await axios.post('vue/ccp-producto.php?action=searchSector', keyword)
			.then(
				(response)=>
				{
					this.proyectos = response.data.codigos;
					if(response.data.codigos == ''){this.noMember = true;}
					else {this.noMember = false;}
				}
			);
		},
	},
});