function guardar() {
    if ($('#fc_1198971545').val() == "" || $('#fc_1198971545').val() == undefined)
        swal("IDEAL 10", "Falta seleccionar fecha", "error", "ffff");
    else if (!validateValues($('input[name="cuenta[]"]')))
        swal("IDEAL 10", "Falta cargar información", "error", "ffff");
    else {
		var arrayData = {};
		arrayData['proceso'] = 'PPTOCUENTAS_GUARDAR';
        arrayData['entidades'] = $('#entidades').val();
        arrayData['fecha'] = $('#fc_1198971545').val();
        arrayData['cuenta'] = inputsValues($('input[name="cuenta[]"]'));
        arrayData['nombre'] = inputsValues($('input[name="nombre[]"]'));
        arrayData['tipo'] = inputsValues($('input[name="tipo[]"]'));
        arrayData['clasificacion'] = inputsValues($('input[name="clasificacion[]"]'));
        arrayData['causacion'] = inputsValues($('input[name="causacion[]"]'));
        arrayData['fuente'] = inputsValues($('input[name="fuente[]"]'));
        arrayData['posicion'] = inputsValues($('input[name="posicion[]"]'));

		swal({ title: "¿Estas Seguro de Guardar?",
    		text: "Se importara un nuevo plan de cuentas!",
    		type: "warning",
    		showCancelButton: true,
			confirmButtonColor: '#59B7E4',
			cancelButtonColor: '#D64423',
			confirmButtonText: 'Si, Estoy Seguro!',
			cancelButtonText: "No, Cancelar!",
			closeOnConfirm: false,
			closeOnCancel: false },
			function(isConfirm){
				if (isConfirm)
				$.ajax({
					data: arrayData,
					type: 'POST',
					url: 'FunctionsAux/presu-funciones10.php',
					success: function (response) {
						console.log(response)
						/*if(response=="ERROR")
							swal("SPID","No Se ha Creado el Activo en Construccion", "error","ffff");
						else
							swal("SPID","Se ha Creado el Activo en Construccion No "+response,"success","mUY BIEN");
							*/
					}
				});
				else
					swal("Cancelado", "Continua modificando la informacion del activo en construccion :)", "success");
			}
		);
	}
}

function inputsValues(elements) {
    var data = [];
    for (let i = 0; i < elements.length; i++)
        data[i] = elements[i].value;
    return data;
}

function validateValues(elements) {
    var filtered = elements.filter(function(i) {
        var reg = /\s/;
        return reg.test(elements[i].value) ? null : elements[i];
    });
    return elements.length == filtered.length ? true : false;
}
