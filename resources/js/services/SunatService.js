import configService from '@/services/config'

const SunatService =  {}

// ComprobanteService.list = function(page,criterio,buscar){
// 	return axios.get(configService.apiUrl + 'comprobante/listar?page=' + page + '&buscar=' + buscar + '&criterio=' +criterio)

// 	.then(function (response) {
// 		return response.data
// 	})
// 	.catch(error  => error.data)
	
// }


SunatService.sendGuia = function (data) {
	return axios({
		method: 'post',
		url : configService.apiUrl + 'sunat/enviar/guia',
		data
	}).then(function (response) {
		return response.data
	})
	.catch(error  => error.response.data)
}


SunatService.listDate = function (data) {
	return axios({
		method: 'post',
		url : configService.apiUrl + 'comprobantes/listar-fecha',
		data
	}).then(function (response) {
		return response.data
	})
	.catch(error  => error.response.data)
}

export default SunatService

// /facturacion/enviar-sunat/{id}