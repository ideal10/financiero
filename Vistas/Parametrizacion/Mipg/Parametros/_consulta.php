                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos</h2></header>
                    <dl class="datos-rubro">
                        <div v-for="[titulo, valor] in datosConsulta" :key="titulo" class="campo-ancho"><dt>{{ titulo }}</dt><dd>{{ valor || '—' }}</dd></div>
                    </dl>
                </section>
