<?php

use Illuminate\Support\Facades\Route;
use App\Comprobante;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Route::get('/', function () {
// 	return Comprobante::paginate(12);

// });

Auth::routes();

Route::get('/facturacion/generar-xml/{id}', 'SunatController@crearXml')->name('facturacion.crearXml');
Route::get('/facturacion/enviar-sunat/{id}', 'SunatController@sendSunatCPE')->name('facturacion.envio.sunat');
Route::get('/facturacion/enviar/anulado/factura/{id}', 'SunatController@sendSunatCPEAnulado')->name('facturacion.anular.factura');
Route::get('/facturacion/enviar/anulado/boleta/{fecha}', 'SunatController@anularBoleta')->name('facturacion.anular.boleta');
Route::get('/facturacion/generar-xml-b/{fecha}', 'SunatController@sendSunatResumenAnulado')->name('facturacion.crearXmlB');

Route::post('/comprobantes/listar-fecha','ComprobanteController@list');
Route::post('/comprobantes/listar-fecha-ns','ComprobanteController@listNoSunat');

Route::get('/facturacion/imprimir-pdf/{id}','ComprobanteController@show');
Route::get('/nota-credito/imprimir-pdf/{id}','NotaCreditoDetalleController@showPdf');
Route::get('/nota-credito/crear/{id}','NotaCreditoDetalleController@setNotaCredito');
Route::get('/nota-credito/enviar-sunat/{id}', 'SunatController@sendNCSunat')->name('nota.envio.sunat');
Route::view('/','comprobantes');