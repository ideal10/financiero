<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require 'comun.inc';
	require 'funciones.inc';

	session_start();
    date_default_timezone_set("America/Bogota");

?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Almacen</title>
		<link href="favicon.ico" rel="shortcut icon"/>
        
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <script type="text/javascript" src="css/programas.js"></script>
        <script type="text/javascript" src="css/calendario.js"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">

		<style>
			.inicio--no-shadow{
				box-shadow: none;
			}

			[v-cloak]{
				display : none;
			}
		</style>
    </head>
    <body>
        <header>
			<table>
				<tr><script>barra_imagenes("inve");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

        <section id="myapp" v-cloak>
            <form name="form2" method="post" action="">
                <nav>
					<table>
						<tr><?php menu_desplegable("inve");?></tr>
						<tr>
							<td colspan="3" class="cinta">
								<img src="imagenes/add.png" v-on:click="location.href='inve-salidaActivosFijos.php'" class="mgbt" title="Nuevo">
								<img src="imagenes/guarda.png" v-on:click="" title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" v-on:click="location.href='inve-buscarSalidaActivosFijos'" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" onClick="mypop=window.open('inve-principal','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <a href="inve-menuSalidas.php"><img src="imagenes/iratras.png" class="mgbt" alt="Atrás"></a>
							</td>
						</tr>
					</table>
				</nav>

                <article>
                    <table class="inicio">
                        <tr>    
                            <td class="titulos" colspan="10" >Salidas por traslado:</td>
                            <td class="cerrar" style="width:7%" onClick="location.href='inve-principal.php'">Cerrar</td>
                        </tr>

                        <tr>
                            <td class="textonew01" style="width:3.5cm;">.: Consecutivo:</td>
                            <td>
                                <input type="text" v-model="consecutivo">
                            </td>

                            <td class="textonew01" style="width:3.5cm;">.: Fecha inicial:</td>
                            <td>
                                <input type="text" name="fechaIni"  value="<?php echo $_POST['fechaIni']?>" onKeyUp="return tabular(event,this)" id="fechaIni" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaIni');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                            </td>

                            <td class="textonew01" style="width:3.5cm;">.: Fecha final:</td>
                            <td>
                                <input type="text" name="fechaFin" value="<?php echo $_POST['fechaFin']?>" onKeyUp="return tabular(event,this)" id="fechaFin" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaFin');" class="colordobleclik" autocomplete="off" onChange=""  readonly>
                            </td>

                            <td>
                                <input type="button" class="btn btn-primary" value="Buscar traslados" @click="buscarDatos">
                            </td>
                        </tr>
                    </table>

                    <div class='subpantalla' style='height:54vh; width:100%; margin-top:0px;'>
                        <table class=''>        
                            <thead>
                                <tr>
                                    <th class="titulosnew00" width="5%">Consecutivo</th>
                                    <th class="titulosnew00" width="7%">Fecha</th>
                                    <th class="titulosnew00">Descripción</th>
                                    <th class="titulosnew00" width="10%">Bodega</th>
                                    <th class="titulosnew00" width="10%">Realiza</th>
                                    <th class="titulosnew00" width="10%">Valor</th>
                                    <th class="titulosnew00" width="5%">Estado</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="(salida,index) in salidas" v-on:dblclick="visualizar(salida)" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')"  style="font: 100% sans-serif;" >
                                    <td style="width: 5%; text-align:center;">{{ salida[0] }}</td>
                                    <td style="width: 7%; text-align:center;">{{ salida[1] }}</td>
                                    <td>{{ salida[2] }}</td>
                                    <td style="width: 10%; text-align:center;">{{ salida[3] }}</td>
                                    <td style="width: 10%; text-align:center;">{{ salida[4] }}</td>
                                    <td style="width: 10%; text-align:center;">{{ formatonumero(salida[5]) }}</td>
                                    <td style="width: 5%; text-align:center;">{{ salida[6] }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </article>
            </form>		

            <div id="cargando" v-if="loading" class="loading">
                <span>Cargando...</span>
            </div>

        </section>	

        <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="almacen/salidaTraslado/buscar/inve-buscarSalidaActivosFijos.js"></script>
	</body>
</html>