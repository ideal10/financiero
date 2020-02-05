/** Agregar ceros a la izq */
Number.prototype.zfill = function(size) {
    var numb = String(this);
    while (numb.length < (size || 2)) {
        numb = '0' + numb;
    }
    return numb;
}

/**
 * Función para buscar los parametros estandares
 * * Se llama función para retornar datos
 * @param  {...any} args ()
 */
function buscarParametrosTesoreria(...args) {
	var callback = args[1];
	var arrayData = {};
	arrayData['proceso'] = 'TESO_BUSCARPARAMETROS';
	arrayData['parametros'] = args[0];

	$.ajax({
		data: arrayData,
		type: 'POST',
		url: 'FunctionsAux/teso-funciones.php',
		success: function (response) {
			try {
				arrayResult = JSON.parse(response);
				if(typeof(callback) == 'function')
					callback(arrayResult);
			} catch (e) {
				console.log(e);
				console.log(response);
				swal("IDEAL10","No se pudo realizar la operación, Falta parametrizar control de activos, comuníquese a soporte.", "warning");
			}
		}
	});
}

/**
 * Función para buscar cuentas de los parametros
 * * Se llama función para retornar datos
 * @param  {...any} args ()
 */
function buscarCuentasTesoreria(...args) {
	var callback = args[1];
	var arrayData = {};
	arrayData['proceso'] = 'TESO_BUSCARCUENTAS';
	for (const field in args[0])
		arrayData[field] = args[0][field];

	$.ajax({
		data: arrayData,
		type: 'POST',
		url: 'FunctionsAux/teso-funciones.php',
		success: function (response) {
			try {
				arrayResult = JSON.parse(response);
				if(typeof(callback) == 'function')
					callback(arrayResult);
			} catch (e) {
				console.log(e);
				console.log(response);
				swal("IDEAL10","No se pudo realizar la operación, comuníquese a soporte.", "warning");
			}
		}
	});
}

/**
 * Función para guardar parametros estandares de tesoreria
 * Se evalua la carga de la información
 * Se realiza el envió y guardado de la información de los parametros
 */
function guardarParametrosTesoreria(...args) {
	var arrayData = {};
	arrayData['proceso'] = 'TESO_GUARDARPARAMETROS';
	arrayData['id'] = 1;
	arrayData['estado'] = 'S';
	for (const field of args[0])
		if (field == 'tmindustria') {
			value = $('#' + field).val()
			arrayData[field] = numeral(value).value() || '';
		} else
			arrayData[field] = $('#' + field).val() || '';

	for (const parametro of args[1])
	switch (parametro) {
		case 'BASE_PREDIAL':
			arrayData[parametro] = $('#basepredial').val() || '';
			break
		case 'BASE_PREDIALAMB':
			arrayData[parametro] = $('#basepredialamb').val() || '';
			break
		case 'CUENTA_TRASLADO':
			arrayData[parametro] = $('#cuentatraslado').val() || '';
			break;
		case 'COBRO_RECIBOS':
			arrayData[parametro] = [$('#ingresos').val() || '', $('#recibovalor').val() || '', $('#cobrorecibo').val() || ''];
			break;
		case 'CUENTA_MILES':
			arrayData[parametro] = [$('#cuentamil').val() || '', $('#ncuentamil').val() || ''];
			break;
		case 'DESC_INTERESES':
			arrayData[parametro] = [$('#vigmaxdescint').val() || '', $('#porcdescint').val() || '', $('#aplicadescint').val() || ''];
			break;
		case 'NORMA_PREDIAL':
			arrayData[parametro] = $('#aplicapredial').val() || '';
			break;
		case 'DESCUENTO_CON_DEUDA':
			arrayData[parametro] = $('#descuento_deuda').val() || '';
			break;
		case 'COBRO_ALUMBRADO':
			arrayData[parametro] = [$('#ingresos_alumbrado').val() || '', $('#valor_alumbrado').val() || '', $('#cobro_alumbrado').val() || ''];
			break;
		}

	swal({ title: "¿Estas Seguro de Guardar?",
		text: "Se guradara parametros!",
		type: "warning",
		showCancelButton: true,
		confirmButtonText: 'Si, Estoy Seguro!',
		cancelButtonText: "No, Cancelar!",
		closeOnCancel: true },
		function (isConfirm) {
			if (isConfirm)
			$.ajax({
				data: arrayData,
				type: 'POST',
				url: 'FunctionsAux/teso-funciones.php',
				success: function (response) {
					if(response == 0)
						swal({
							title: "IDEAL10",
							text: "Transacción exitosa, traslado de activo.",
							type: "success"
						}, function (isConfirm) {
								location.reload();
						});
					else {
						console.log(response);
						swal("IDEAL10","No se pudo realizar la operación, comuníquese a soporte.", "error");
					}
				}
			});
		}
	);
}

/**
 * Función para buscar parametros de notas bancarias
 * * Se llama función para retornar datos
 * @param  {...any} args ()
 */
function buscarParametrosNotas(...args) {
	var callback = args[0];
	var arrayData = {};
	arrayData['proceso'] = 'TESO_BUSCARPARAMETROS_NOTAS';

	$.ajax({
		data: arrayData,
		type: 'POST',
		url: 'FunctionsAux/teso-funciones.php',
		success: function (response) {
			try {
				arrayResult = JSON.parse(response);
				if(typeof(callback) == 'function')
					callback(arrayResult);
			} catch (e) {
				console.log(e);
				console.log(response);
				swal("IDEAL10","No se pudo realizar la operación, comuníquese a soporte.", "warning");
			}
		}
	});
}

/**
 * Función para buscar detalles del Rp(rubros)
 * * Se llama función para retornar datos
 * @param  {...any} args ()
 */
function buscarDetallesRp(...args) {
	var callback = args[1];
	var arrayData = {};
	arrayData['proceso'] = 'TESO_BUSCARDETALLES_RP';
	arrayData['consvigencia'] = args[0];
	arrayData['vigencia'] = 2019;
	arrayData['tipo_mov'] = 201;

	$.ajax({
		data: arrayData,
		type: 'POST',
		url: 'FunctionsAux/teso-funciones.php',
		success: function (response) {
			try {
				arrayResult = JSON.parse(response);
				if(typeof(callback) == 'function')
					callback(arrayResult,'crear');
			} catch (e) {
				console.log(e);
				console.log(response);
				swal("IDEAL10","No se pudo realizar la operación, Falta parametrizar control de activos, comuníquese a soporte.", "warning");
			}
		}
	});
}

/**
 * Función para guardar nota bancaria
 * Se evalua la carga de la información
 * Se realiza el envió y guardado de la información de los parametros
 */
function guardarNotaBancaria(...args) {
	let arrayData = {};
	let valorTotal = 0;
	let arrayDataDetalles = args[0];
	let tipo_mov = args[1];
	if (tipo_mov == '401') {
		arrayData['proceso'] = 'TESO_REVERSARNOTASBANCA';
		arrayData['estado'] = 'R';
		arrayData['id_comp'] = $('#nota_banca').val();
		arrayData['fecha'] = $('#fc_1198971545').val();
		arrayData['concepto'] = $('#concepto_nota_rever').val();
		arrayData['tipo_mov'] = tipo_mov;
		arrayData['nickusu'] = $('#nickusu').val();
		console.log(arrayData);
		swal({ title: "¿Estas Seguro de Guardar?",
			text: "Se reversara la nota bancaria!",
			type: "warning",
			showCancelButton: true,
			confirmButtonText: 'Si, Estoy Seguro!',
			cancelButtonText: "No, Cancelar!",
			closeOnCancel: true },
			function (isConfirm) {
				if (isConfirm)
				$.ajax({
					data: arrayData,
					type: 'POST',
					url: 'FunctionsAux/teso-funciones.php',
					success: function (response) {
						setTimeout(function () {
							if (response == 0) {
								swal({
									title: "IDEAL10",
									text: "Transacción exitosa, se reverso la nota bancaria.",
									type: "success"
								},function (isConfirm) {
									location.reload();
								});
							} else {
								console.log(response);
								swal("IDEAL10","No se pudo realizar la operación, comuníquese a soporte.", "error");
							}
						}, 100);
					}
				});
			}
		);
	} else if (Object.entries(arrayDataDetalles).length > 0 && tipo_mov == '201') {
		if (validarParametros(arrayData, arrayIdCabecera)) {
			arrayData['proceso'] = 'TESO_GUARDARNOTASBANCA';
			arrayData['estado'] = 'S';
			arrayDataDetalles.forEach(function (detalle, idx) {
				arrayData[idx] = detalle;
				valorTotal += (detalle['valor']) ? detalle['valor'] : 0;
			});
			arrayData['total'] = valorTotal;
			console.log(arrayData);
			swal({ title: "¿Estas Seguro de Guardar?",
				text: "Se creara nota bancaria!",
				type: "warning",
				showCancelButton: true,
				confirmButtonText: 'Si, Estoy Seguro!',
				cancelButtonText: "No, Cancelar!",
				closeOnCancel: true },
				function (isConfirm) {
					if (isConfirm)
					$.ajax({
						data: arrayData,
						type: 'POST',
						url: 'FunctionsAux/teso-funciones.php',
						success: function (response) {
							setTimeout(function () {
								if (response == 0) {
									swal({
										title: "IDEAL10",
										text: "Transacción exitosa, se creó nota bancaria.",
										type: "success"
									},function (isConfirm) {
										location.reload();
									});
								} else {
									console.log(response);
									swal("IDEAL10","No se pudo realizar la operación, comuníquese a soporte.", "error");
								}
							}, 100);
						}
					});
				}
			);
		}
	} else
	swal("IDEAL10","Falta información para el guardado.", "warning");
}

/**
 * Función para buscar el historial de notas bancarias
 * Se llama función para retornar datos
 * @param  {...any} args - (id,Función de llamado al finalizar)
 */
function buscarHistorialNotas(...args) {
	var callback = args[1];
	var arrayData = {};
	arrayData['proceso'] = 'TESO_HISTORIAL_NOTAS';
	for (const field in args[0])
		arrayData[field] = args[0][field];

	$.ajax({
		data: arrayData,
		type: 'POST',
		url: 'FunctionsAux/teso-funciones.php',
		success: function (response) {
			try {
				arrayResult = JSON.parse(response);
				if(typeof(callback) == 'function')
					callback(arrayResult);
			} catch (e) {
				console.log(e);
				console.log(response);
				swal("IDEAL10","No se pudo realizar la operación, comuníquese a soporte.", "error");
			}
		}
	});
}

/**
 * Función para filtrar el listado de notas bancarias existentes
 * Se evaluar el parametro a filtrar
 * Se enviar los parametros
 * Se retorna la información para renderizar la tabla
 * @param  {...any} args
 */
function filtrarNotas(...args) {
	var arrayData = {};
	var parameter = null;
	var callback = args[0];
	arrayData['proceso'] = 'TESO_FILTRAR_NOTAS';

	//Filtro por numero
	parameter = $("#numero").val();
	if (parameter != null && parameter != '')
		arrayData['id_notaban'] = parameter;

	//Filtro por fechas
	if (($("#fc_1198971545").val() != null && $("#fc_1198971545").val() != '') ||
		($("#fc_1198971546").val() != null && $("#fc_1198971546").val() != '')) {
		var fecha_ini = $("#fc_1198971545").val().split('/');
		var fecha_fin = $("#fc_1198971546").val().split('/');
		arrayData['sql_between'] = 'fecha_ini=' + fecha_ini[2] + "-" + fecha_ini[1] + "-" + fecha_ini[0]+ '/' + 'fecha_fin=' + fecha_fin[2] + "-" + fecha_fin[1] + "-" + fecha_fin[0];
	}

	if (Object.entries(arrayData).length !== 0)
		$.ajax({
			data: arrayData,
			type: 'POST',
			url: 'FunctionsAux/teso-funciones.php',
			success: function (response) {
				try {
					arrayResult = JSON.parse(response);
					if(typeof(callback) == 'function')
						callback(arrayResult);
				} catch (e) {
					console.log(e);
					console.log(response);
					swal("IDEAL10","No se pudo realizar la operación, comuníquese a soporte.", "error");
				}
			}
		});
}
