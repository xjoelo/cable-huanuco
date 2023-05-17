<template>
	<div class="row p-2">
		<div class="modal fade" id="modalDetalleSunat" tabindex="-1" role="dialog" >
			<div class="modal-dialog" role="document">
				<div class="modal-content " v-if="comprobanteSelected">
					<div class="modal-header">
						<h5 class="modal-title">Detalle de envio {{ comprobanteSelected.NroComprobante }}</h5>
						<button type="button" class="close" data-dismiss="modal" aria-label="Close">
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
					<div class="modal-body">
						<span class="btn btn-block btn-success" v-if="comprobanteSelected.Estado == 1 && comprobanteSelected.Anulado != 1">
							<i class="far fa-check-circle mr-2"></i>
							Aceptado
						</span>
						<span class="btn btn-block btn-warning" v-if="comprobanteSelected.Estado == 0 && comprobanteSelected.Anulado != 1">
							<i class="far fa-clock mr-2"></i>
							Pendiente
						</span>
						<span class="btn btn-block btn-danger" v-if="comprobanteSelected.Anulado == 1">
							<i class="far fa-times-circle mr-2"></i>
							Anulado
						</span>
						<template  v-if="comprobanteSelected.Estado == 0 && comprobanteSelected.Anulado == 0">
							<div class="alert alert-warning" role="alert">
									El comprobante aun no se envio a Sunat, porfavor vuleva a la Aplicacion y ENVIE los comprobantes de {{ comprobanteSelected.FechaEmision | formatFecha }}
								</div>
						</template>
						<template  v-if="comprobanteSelected.Estado == 1 && comprobanteSelected.Anulado != 1">
							<table class="table table-sm table-bordered mt-2">
								<tbody>
									<tr>
										<th>Fecha Envio</th>
										<td class="multinine">{{ comprobanteSelected.fechaEnvio }}</td>
									</tr>
									<tr>
										<th>Descripción:</th>
										<td class="multinine">{{ splitText(comprobanteSelected.MensajeEnvioSunat)[2] }}</td>
									</tr>
								</tbody>
							</table>
						</template>
						<template  v-if="comprobanteSelected.Estado != 1 && comprobanteSelected.Anulado == 1">
							<table class="table table-sm table-bordered mt-2 table-danger">
								<tbody>
									<tr>
										<th>Descripción:</th>
										<td class="multinine">{{ comprobanteSelected.GlosaAnulado }}</td>
									</tr>
								</tbody>
							</table>
						</template>
						<template v-if="comprobanteSelected.Anulado == 1">
							<template v-if="comprobanteSelected.Estado == 1">
								<span class="badge badge-success">Enviado a sunat</span>
								<table class="table table-sm table-bordered mt-2">
									<tbody>
										<tr>
											<th>Fecha Envio</th>
											<td class="multinine">{{ comprobanteSelected.fechaEnvio }}</td>
										</tr>
										<tr>
											<th>Descripción:</th>
											<td class="multinine">{{ splitText(comprobanteSelected.MensajeEnvioSunat)[2] }}</td>
										</tr>
									</tbody>
								</table>
								
								<div class="alert alert-success" role="alert">

									<h6>Archivos de Envio</h6>
									<a  download :href="linkBase+'comprobants/'+comprobanteSelected.xmlFile" class="btn btn-sm btn-info">
										<i class="far fa-file-code mr-2"></i> XML
									</a>

									<a  download :href="linkBase+'comprobants/'+comprobanteSelected.cdrFile" class="btn btn-sm btn-warning">
										<i class="far fa-file-archive"></i> CDR
									</a>
								</div>
							
								
								<hr>
								<span class="badge badge-danger">Anulado por </span>
								<h6 class="text-danger">{{ comprobanteSelected.GlosaAnulado }}</h6>
								<template v-if="comprobanteSelected.EstadoAnulado == 1">
									<table class="table table-sm table-bordered mt-2">
										<tbody>
											<tr>
												<th>Fecha Envio</th>
												<td class="multinine">{{ comprobanteSelected.fechaEnvioAnulado }}</td>
											</tr>
											<tr>
												<th>Descripción:</th>
												<td class="multinine">{{ splitText(comprobanteSelected.mensajeEnvioAnuladoSunat)[2] }}</td>
											</tr>
										</tbody>
									</table>
									<div class="alert alert-danger" role="alert">
										<h6>Archivos de Nulidad</h6>
										<a  download :href="linkBase+'comprobants/'+comprobanteSelected.xmlFileAnulado" class="btn btn-sm btn-info">
											<i class="far fa-file-code mr-2"></i> XML
										</a>

										<a  download :href="linkBase+'comprobants/'+comprobanteSelected.cdrFileAnulado" class="btn btn-sm btn-warning">
											<i class="far fa-file-archive"></i> CDR
										</a>
									</div>
									
								</template>
								<template v-else>
									<div class="alert alert-warning" role="alert">
										El comprobante aun no esta anulado en Sunat, porfavor vuleva a la Aplicacion y ENVIE ANULADOS de {{ comprobanteSelected.FechaEmision | formatFecha }}
									</div>
								</template>
							</template>
						</template>
						<template>
							<div class="alert alert-success" role="alert"
								v-if="( comprobanteSelected.Estado ==1 && comprobanteSelected.Anulado == 0) || 
									  ( comprobanteSelected.Estado == 0 && comprobanteSelected.Anulado == 1) ||
									  ( comprobanteSelected.Estado == 1 && comprobanteSelected.Anulado == 1 && comprobanteSelected.EstadoAnulado == 1)

									  "
							>
								<h4 class="alert-heading">
									<i class="fas fa-check-circle mr-2"></i>
									Correcto
								</h4>
								<p>El comprobante <strong>{{ comprobanteSelected.NroComrpobante }}</strong> se proceso Correctamente</p>
							
							</div>
							<div class="alert alert-danger" role="alert" v-else>
								<h4 class="alert-heading">
									<i class="fas fa-check-circle mr-2"></i>
									Error
								</h4>
								<p>El comprobante <strong>{{ comprobanteSelected.NroComrpobante }}</strong> aun no se procesó correctamente en sunat, Porfavor culplir las acciones  mencionados en las alertas Amarillas en enunciados anteriores</p>
							</div>
						</template>



						
						
	
							
					</div>
					<div class="modal-footer">
						<!-- <button type="button" class="btn btn-primary">Save changes</button> -->
						<button type="button" class="btn btn-secondary" data-dismiss="modal">salir</button>
					</div>
				</div>
			</div>
		</div>
		<div class="modal fade" id="modalSunatMasivo" tabindex="-1" role="dialog" aria-labelledby="" aria-hidden="true">
            <div class="modal-dialog modal-600" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">
                            <i class="fa fa-cloud-download mr-2"></i>
                            Envio Masivo
                        </h5>
                    </div>
                    <div class="modal-body">
                        <template v-if="listResultsSend">
                            <div class="row">
                                <div v-for="(comprobante,key) in listResultsSend" class="col-12 col-sm-6 col-md-4 p-1">
                                    <template v-if="comprobante.status">
                                        <button  class="btn btn-sm btn-block btn-success" type="button" >
                                            {{ comprobante.nroComprobante }}
                                            <i  class="ml-3 fa fa-check-circle text-white " style="font-size:15px"></i>
                                        </button>
                                    </template>
                                    <template v-else>
                                        <button  class="btn btn-sm btn-block btn-warning" type="button" >
                                            {{ comprobante.nroComprobante }}
                                            <i  class="ml-3 fa fa-spinner rotate-refresh text-white " style="font-size:15px"></i>
                                        </button>
                                    </template>
                                    <table width="100%" class="min-table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Cod.</th>
                                                <th>Mensaje</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td> {{ comprobante.cdrCode}} </td>
                                                <td class="multinine"> {{ comprobante.cdrDesc }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
    
                        </template>
                    </div>
                    <div class="modal-footer">
                        <template v-if="terminoEnviado == 1">
                            <button type="button" class="btn btn-danger btn-sm " data-dismiss="modal">
                                <i class="mr-1 fa fa-times"></i> 
                                Cerrar
                            </button>
                        </template>
                            
                    </div>
                </div>
            </div>
        </div>

		<div class="col-12 col-md-4">
			<div class="input-group mb-3">
				<input type="date" class="form-control" v-model="fechaEmision" >
				<div class="input-group-append">
					<button class="btn btn-primary" type="button" @click="getListComprobantesDate">
						<i class="fas fa-search mr-2"></i>
						Buscar
					</button>
				</div>
			</div>
		</div>
		<div class="col-12 col-md-8 text-right">
			<button class="btn btn-md btn-success" @click="sendSunatMasivo()">
				<i class="fas fa-upload mr-2"></i>
				Enviar CPE's
			</button><!-- 
			<button class="btn btn-md btn-info">
				<i class="fas fa-upload mr-2"></i>
				Enviar Facturas Anulados
			</button> -->
			

		</div>
		<div class="col-12">
			<pagination :data="listComprobantesDate" @pagination-change-page="getListComprobantesDate"></pagination>
			<div class="table-responsive">
				<table class="table table-sm table-bordered" style="font-size:12px !important">
					<thead class="bg-success text-white">
						<tr class="text-center">
							<th scope="col">Estado Proceso SUNAT</th>
							<th scope="col">CPE</th>
							<th scope="col">Comprobante</th>
							<th scope="col">Cliente</th>
							<th scope="col">Fecha Emision</th>
							<th scope="col">Monto</th>
							<th scope="col">Imprimir</th>
							<th class="bg-light text-dark"><img :src="linkBase + 'img/sunat_logo.png'"   height="20px" alt=""> SUNAT</th>
							<th scope="col">Archivos</th>
							<th scope="col">Nota de Credito</th>
							<th scope="col">Anular</th>
							
						</tr>
					</thead>
					<tbody>
						<tr  v-for="comprobante in listComprobantesDate.data"  :class="{'bg-anulado': comprobante.Anulado == 1}">
							<td>
								<div 
									v-if="( comprobante.Estado ==1 && comprobante.Anulado == 0) || 
									  ( comprobante.Estado == 0 && comprobante.Anulado == 1) ||
									  ( comprobante.Estado == 1 && comprobante.Anulado == 1 && comprobante.EstadoAnulado == 1)

									  "
								>
									<h6 class="text-success d-inline-block mr-2">
										<i class="fas fa-check-circle mr-2"></i>
										Completado
									</h6>
									
									<button class="btn btn-xs btn-secondary" title="Detalles" @click="openModalDetalle(comprobante)">
									Detalles
								</button>	
								</div>
								<div v-else>
									<h6 class="text-danger d-inline-block mr-2">
										<i class="fas fa-check-circle mr-2"></i>
										Problemas
									</h6>
									<button class="btn btn-xs btn-secondary" title="Detalles" @click="openModalDetalle(comprobante)">
									Detalles
								</button>
								</div>
							</td>
							<td>
								<span v-if="comprobante.TipoComprobante == '01'">
									FACTURA
								</span>
								<span v-else>
									BOLETA
								</span>
							</td>
							<td>{{ comprobante.NroComprobante }}</td>
							<td>{{ comprobante.NombreCliente }}</td>
							<td class=" text-center">{{ comprobante.FechaEmision | formatFecha}}</td>
							<td class="text-right">S/. {{ comprobante.TotalExonerada | formatMoney }}</td>
							<td class="text-center">
								<a :href="linkBase +'facturacion/imprimir-pdf/'+comprobante.IdComprobante" target="printEvento" onclick="window.open(this.href, this.target, ' width=800, height=700, menubar=no');return false;" class="btn btn-xs btn-primary" >
									<i class="fas fa-print mr-2"></i>
									Imprimir
								</a>
							</td>
							<td class="text-center">
								<span style="font-size:12px; width:90px;" class="badge badge-success" v-if="comprobante.Estado == 1 && comprobante.Anulado != 1">
									<i class="far fa-check-circle mr-2"></i>
									Aceptado
								</span>
								<span style="font-size:12px; width:90px;" class="badge badge-warning" v-if="comprobante.Estado == 0 && comprobante.Anulado != 1">
									<i class="far fa-clock mr-2"></i>
									Pendiente
								</span>
								<span style="font-size:12px; width:90px;" class="badge badge-danger" v-if="comprobante.Anulado == 1">
									<i class="far fa-times-circle mr-2"></i>
									Anulado
								</span>
								<button class="btn btn-xs btn-secondary" title="Detalles" @click="openModalDetalle(comprobante)">
									...
								</button>
							</td>
							<td class="text-center">
								<template v-if="comprobante.xmlFile">
									<a  download :href="linkBase+'comprobants/'+comprobante.xmlFile" class="btn btn-xs btn-info">
										<i class="far fa-file-code mr-2"></i> XML
									</a>
								</template>
								<template v-if="comprobante.cdrFile">
									<a  download :href="linkBase+'comprobants/'+comprobante.cdrFile" class="btn btn-xs btn-warning">
										<i class="far fa-file-archive"></i> CDR
									</a>
								</template>
								
							</td>
							<td>
								<template v-if="comprobante.nota_credito">
									<span class="badge badge-success" style="font-size: 12px;">NC - {{comprobante.nota_credito.nroComprobante }}</span>
									<a :href="linkBase +'nota-credito/imprimir-pdf/'+comprobante.nota_credito.id" target="printEventoNC" onclick="window.open(this.href, this.target, ' width=800, height=700, menubar=no');return false;" class="btn btn-xs btn-primary" >
										<i class="fas fa-print mr-2"></i>
										Imprimir
									</a><br>
									<a v-if="comprobante.nota_credito.enviadoSunat == '0' " :href="linkBase +'nota-credito/enviar-sunat/'+comprobante.nota_credito.id"  class="btn btn-xs btn-warning" >
										<i class="fas fa-print mr-2"></i>
										ENVIAR A SUNAT
									</a>
									

								</template>
								<template v-else>

									<a :href="'/nota-credito/crear/'+comprobante.IdComprobante" class="btn btn-sm btn-danger">
										<i class="fas fa-ban"></i>
										Anular Operación
									</a>
								</template>
								
							</td>
							<td class="text-center" >
								<button v-if="comprobante.estado == 1" class="btn btn-danger btn-sm">
									<i class="fas fa-trash-alt mr-2"></i>
									Anular
								</button>
							</td>
						</tr>
						
					</tbody>
				</table>
			</div>
				
		</div>
	</div>
</template>
<script>
import SunatService from '@/services/SunatService.js'
var moment = require('moment');
moment.locale('es');
import configService from '@/services/config'

export default {
 	name : 'comprobantes',
    data () {
        return {
        	listComprobantesDate:[],
        	listComprobantesAll:[],
        	fechaEmision : null,
        	linkBase:'',
        	comprobanteSelected:null,

        	listResultsSend:[],
        	sendMasivo:false,
        	listCpeNoSunat:null,
        	loadResponse:null,
            responseSunat:null,
            enviadoSunat:false,
            terminoEnviado:false,
        }
    },
    filters: {
		formatFecha: function (dates) {
			return moment(dates).format("DD/MM/YYYY");
		},
		formatMoney: function(num){
			return parseFloat(Math.round(num * 100) / 100).toFixed(2)
		}
	},

    created(){
    	this.getListComprobantesDate()
    	this.linkBase = configService.apiUrl
    },

    computed:{


    },
    watch:{
        fechaEmision : function (newVal, oldVal){
            this.getListComprobantesDate()
        },
    },
    mounted(){
    	$(document).on('show.bs.modal', '.modal', function (event) {
			var zIndex = 1040 + (10 * $('.modal:visible').length);
			$(this).css('z-index', zIndex);
			setTimeout(function() {
				$('.modal-backdrop').not('.modal-stack').css('z-index', zIndex - 1).addClass('modal-stack');
			}, 0);
		});         
    },

    methods: {
    	getListComprobantesDate(page = 1){
    		var data = {
    			fechaEmision : this.fechaEmision,
    			page:page
    		}
    		SunatService.listDate(data).then(res =>{
    			console.log(res)
    			this.listComprobantesDate = res
    		})
    	},
    	openModalDetalle(comprobante){
    		this.comprobanteSelected = comprobante
    		$('#modalDetalleSunat').modal('show')

    	},
    	splitText(text){
        	var a = text.split("|")
        	return a;
        },
        sendSunatMasivo(){
            let me = this
            
            var enviado = 0
            me.sendMasivo = true
            var data = {
            	fechaEmision : this.fechaEmision,
            }
            me.listCpeNoSunat=null
			me.listResultsSend = []
            SunatService.listDateAllNotSunat(data).then(res =>{
    			me.listCpeNoSunat = res
    			var listaOtros = res
    			if (!me.listCpeNoSunat.length) {
	                Swal.fire(
	                    'Error',
	                    'No se encontraron comprobantes pendientes de envio.',
	                    'error'
	                )
	                return;
	            }
	            // var listaOtros = me.listCpeNoSunat
	            me.terminoEnviado = 0
	            $('#modalSunatMasivo').modal({backdrop: 'static', keyboard: false}).css('z-index', 1090).css('background','rgba(0, 0, 0, 0.7)')
	            Object.keys(me.listCpeNoSunat).forEach(function(key) {

	                if(me.listCpeNoSunat[key].Estado != 1 ){
	                    enviado = 1
	                    
	                    SunatService.sendComprobante(me.listCpeNoSunat[key].IdComprobante).then(res =>{
	                        me.responseSunat = res
	                        me.loadResponse=null
	                        if (me.responseSunat.status == 1 ){
	                            me.enviadoSunat = true 
	                        }
	                        else{
	                            me.enviadoSunat = false
	                        }
	                        me.listResultsSend.push({
	                            'nroComprobante' : me.listCpeNoSunat[key].NroComprobante,
	                            'cdrId' : me.responseSunat.cdrId,
	                            'cdrDesc' : me.responseSunat.cdrDesc,
	                            'cdrCode' : me.responseSunat.cdrCode,
	                            'status' :me.responseSunat.status
	                        })
	                        console.log(me.listResultsSend.length)
	                        if (me.listResultsSend.length == me.listCpeNoSunat.length) {
	                        	me.terminoEnviado=1
	                        }
	                        enviado = 0
	                        // console.log(me.listResultsSend)
	                    })
	                    
	                   
	                    
	                        
	                }
	            })
	            // me.terminoEnviado=1
    		})

            

            

           

	            

            


        },

    }
};
</script>
<style scoped>
	.bg-anulado{
		background-color: #FFB8B8;
	}
	.btn-xs{
		padding: 2px 10px !important;
		font-size: 12px !important;
	}
	.modal-600{
		width: 700px !important;
	}
</style>