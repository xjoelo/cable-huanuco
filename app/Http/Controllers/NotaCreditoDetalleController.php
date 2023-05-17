<?php

namespace App\Http\Controllers;

use App\Comprobante;
use App\ComprobanteDetalle;
use App\NotaCredito;
use App\NotaCreditoDetalle;
use App\Numeracion;
use Endroid\QrCode\QrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class NotaCreditoDetalleController extends Controller
{
	public function showPdf(Request $request)
    {

        $factura = NotaCredito::with('detalle')->where('id',$request->id)->with('detalle')->first();

        // $sucursal = BranchOffice::FindOrFail(1);
        $textQR = "20529233010".
            "|".$factura->tipoComprobante.
            "|".$factura->serieComprobante.
            "|".$factura->numeroComprobante.
            "|".$factura->igvVentas.
            "|".$factura->subTotalVentas.
            "|".$factura->fechaEmision->format("Y-m-d").
            "|".$factura->tipoDocumentoCliente.
            "|".$factura->nroDocumentoCliente.
            "|".$factura->resumenHash;

        $qrCode = new QrCode($textQR);
        $qrCode->setSize(200);
        $image= $qrCode->writeString();
        $imageQR = base64_encode($image);


        $pdf = \App::make('dompdf.wrapper');
        $view =  \View::make('comprobante.notacredito',compact('imageQR','factura'))->render();
        $pdf->loadHTML($view);
        return $pdf->stream("20529233010-NOTACREDITO-{$factura->nroComprobante}.pdf");
    }



	public function setNotaCredito(Request $request)
    {
		$pago = Comprobante::findOrFail($request->id);
	    	//     SELECCIONA NUMERACION PARA Nota de Credito
	        
	    $tipoNC = $pago->TipoComprobante == '01' ? 'FC01' : 'BC01';
		$numeracion = Numeracion::where('nuSerie',$tipoNC)->where('nuAnnio',2023)->first();

	    $notaCredito = new NotaCredito;
	    $notaCredito->idUser = 1; 

	    $notaCredito->nroComprobante = $numeracion->nuSerie."-".str_pad($numeracion->nuNumero, 7, "0", STR_PAD_LEFT);
	    $notaCredito->serieComprobante = $numeracion->nuSerie;
	    $notaCredito->numeroComprobante = str_pad($numeracion->nuNumero, 7, "0", STR_PAD_LEFT);

	    $notaCredito->fechaEmision = new \Datetime();
	    $notaCredito->tipoDocumentoCliente = $pago->tipoDocumentoCliente;
	    $notaCredito->nroDocumentoCliente = $pago->NroDocumentoCliente;
	    $notaCredito->nombreCliente = $pago->NombreCliente;
	    $notaCredito->direccionCliente = $pago->DireccionCliente;
	    // $notaCredito->departamento = $pago->departamento;
	    // $notaCredito->provincia = $pago->provincia;
	    // $notaCredito->distrito = $pago->distrito;

	    $notaCredito->tipoComprobante = $pago->TipoComprobante;
	    $notaCredito->subTotalVentas = $pago->TotalExonerada;
	    $notaCredito->igvVentas = 0;
	    $notaCredito->totalExonerada = $pago->TotalExonerada;
	    $notaCredito->totalGravada = $pago->TotalGravada;
	    $notaCredito->totalVentas = $pago->TotalExonerada;

		// $numero = explode('.', round($pago->importeTotal,1));
	 //    $letras = NumerosEnLetras::convertir($numero[0])." con ";

	 //    if(isset($numero[1])){
	 //        $letras = $letras.$numero[1]."0/100 SOLES";
	 //    }
	 //    else{
	 //        $letras = $letras."00/100 SOLES";
	 //    }

	    $notaCredito->letras = $pago->Letras;

	    $notaCredito->idComprobanteAfectado = $pago->IdComprobante;
	    $notaCredito->tipoComprobanteAfectado = $pago->TipoComprobante;
	    $notaCredito->nroComprobanteAfectado = $pago->NroComprobante;

	    $notaCredito->save();

	    $numeracion->nuNumero +=1; 
	    $numeracion->save();
	    $pagoDetalle = ComprobanteDetalle::where('NroComprobante',$pago->NroComprobante)->get();
	    $this->setNotaCreditoDetalle($notaCredito->id,$pagoDetalle);

	    $notaCredito->load('detalle');

	    $Sunat = new SunatController();
	    $Sunat->createNCxml($notaCredito);
	        
	    // $pago->anulado = 1;
	    // $pago->fechaAnulado = new \Datetime();
	    // $pago->glosaAnulado = $request->glosaAnulado;
	    // $pago->save();

	    // return $notaCredito;
	    return Redirect::back()->withErrors(['msg' => "LA NOTA DE CREDITO $notaCredito->nroComprobante FUE CREADO CON EXITO"]);

    }

    public function setNotaCreditoDetalle($idNotaCredito, $detalle)
    {
        foreach ($detalle as $value){
            
            $pagoDetalle = new NotaCreditoDetalle;

            $pagoDetalle->idNotaCredito = $idNotaCredito;
            $pagoDetalle->nombreProducto = $value->dtDescripcion;
            $pagoDetalle->descripcionProducto = $value->dtDescripcion;
            $pagoDetalle->valorUnitario = $value->dtValorUnitario;
            $pagoDetalle->cantidad = $value->dtCantidad;
            $pagoDetalle->unidadMedida = 'NIU';
            $pagoDetalle->importe = $value->dtImporteVenta;
            
            $pagoDetalle->save();
        }
        
    }
}
