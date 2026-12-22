<?php
/*
 * La ventana para escoger el tercero de una línea, que comparten Crear y Ver.
 * Va fuera de .page-scroll-body, que solo lleva lo que se desplaza.
 */
?>
    <div v-show="isModalTerceros" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terceros</h5>
                    <button type="button" @click="isModalTerceros = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" ref="buscarTercero" aria-label="Buscar el tercero" v-model="strBuscarTercero" placeholder="Documento o nombre del tercero" @input="buscarConPausa()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Documento</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" title="Doble clic para escoger el tercero" @dblclick="elegirTercero(tercero)">
                                    <td class="text-center">{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!arrTerceros.length" class="text-center fw-normal">{{ isBuscandoTercero ? 'Buscando…' : 'No se encontraron terceros.' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
