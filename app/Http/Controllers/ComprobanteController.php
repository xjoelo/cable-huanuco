<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Endroid\QrCode\QrCode;


use App\Comprobante;
use App\ComprobanteDetalle;

use Carbon\Carbon;

class ComprobanteController extends Controller
{
	public function show(Request $request)
	{
	    $comprobante = Comprobante::findOrFail($request->id);
		$factura =  new \stdClass();
		$factura->numero = $comprobante->NroComprobante;

		$rucCliente = $comprobante->NroDocumentoCliente;
		$factura->nombreComercial = $comprobante->NombreCliente;
		$factura->clienteRuc = $rucCliente;
		$factura->clienteDireccion = $comprobante->DireccionCliente;
		$factura->tipoComprobante = $comprobante->TipoComprobante;

		$factura->MontoExonerado = number_format((float)round($comprobante->TotalExonerada,2), 2, '.', '');
		// DETALLE
		$detalle = ComprobanteDetalle::Where('NroComprobante',$comprobante->NroComprobante)->get();

		$factura_items = [];
		foreach ($detalle as $item) {
			$factura_items_detalle = [];
			$factura_items_detalle['cant'] = $item->dtCantidad;
			$factura_items_detalle['descripcion'] = $item->dtDescripcion;
			$factura_items_detalle['unitario'] = number_format((float)round($item->dtValorUnitario,2),2, '.', '');
			$factura_items_detalle['importe'] = number_format((float)round($item->dtImporteVenta,2),2, '.', '');

			array_push($factura_items, $factura_items_detalle);
		}
		$textQR = env('RUC_ENTIDAD')."|03|".$comprobante->SerieComprobante."|".$comprobante->NumeroComprobante."|".$comprobante->TotalExonerada."|".$rucCliente."|";

		$qrCode = new QrCode($textQR);
		$qrCode->setSize(200);
		$image= $qrCode->writeString();
		$imageQR = base64_encode($image);
		$factura->fechaEmision = Carbon::parse($comprobante->FechaEmision)->format('Y-m-d');
		$factura->items = $factura_items;
		$factura->letras = $comprobante->Letras;
		$factura->qr = $imageQR;
		$view =  \View::make('comprobante.cpe', compact('factura'))->render();
        $pdf = \App::make('dompdf.wrapper');
        $pdf->setPaper('A4');
        $pdf->loadHTML($view);


        return $pdf->stream();
	}
	public function list(Request $request)
	{	 
		if(strlen($request->fechaEmision) > 5){
			$from    = Carbon::parse($request->fechaEmision)
			                 ->startOfDay()        // 2018-09-29 00:00:00.000000
			                 ->toDateTimeLocalString(); // 2018-09-29 00:00:00

			$to      = Carbon::parse($request->fechaEmision)
			                 ->endOfDay()          // 2018-09-29 23:59:59.000000
			                 ->toDateTimeLocalString(); // 2018-09-29 23:59:59

			//$fecha = Carbon::parse("$request->fecha")->format('Y-m-d');

			$comprobantes = Comprobante::with('notaCredito')->whereBetween('FechaEmision', [$from, $to])->orderBy('NumeroComprobante','asc')->paginate(15);
			return $comprobantes;
		}
		else{
			$date = Carbon::now();
			$fecha = $date->format('Y-m-d'); 
			$from    = Carbon::parse($fecha)
			                 ->startOfDay()        // 2018-09-29 00:00:00.000000
			                 ->toDateTimeLocalString(); // 2018-09-29 00:00:00

			$to      = Carbon::parse($fecha)
			                 ->endOfDay()          // 2018-09-29 23:59:59.000000
			                 ->toDateTimeLocalString(); // 2018-09-29 23:59:59

			$comprobantes = Comprobante::with('notaCredito')->whereBetween('FechaEmision', [$from, $to])->orderBy('NumeroComprobante','asc')->paginate(15);
			return $comprobantes;
		}

	}

	public function listNoSunat(Request $request)
	{	 
		if(strlen($request->fechaEmision) > 5){
			$from    = Carbon::parse($request->fechaEmision)
			                 ->startOfDay()        // 2018-09-29 00:00:00.000000
			                 ->toDateTimeLocalString(); // 2018-09-29 00:00:00

			$to      = Carbon::parse($request->fechaEmision)
			                 ->endOfDay()          // 2018-09-29 23:59:59.000000
			                 ->toDateTimeLocalString(); // 2018-09-29 23:59:59

			//$fecha = Carbon::parse("$request->fecha")->format('Y-m-d');

			$comprobantes = Comprobante::whereBetween('FechaEmision', [$from, $to])->where('Estado',0)->where('Anulado',0)->orderBy('NumeroComprobante','asc')->get();
			return $comprobantes;
		}
		else{
			$date = Carbon::now();
			$fecha = $date->format('Y-m-d'); 
			$from    = Carbon::parse($fecha)
			                 ->startOfDay()        // 2018-09-29 00:00:00.000000
			                 ->toDateTimeLocalString(); // 2018-09-29 00:00:00

			$to      = Carbon::parse($fecha)
			                 ->endOfDay()          // 2018-09-29 23:59:59.000000
			                 ->toDateTimeLocalString(); // 2018-09-29 23:59:59

			$comprobantes = Comprobante::whereBetween('FechaEmision', [$from, $to])->where('Estado',0)->where('Anulado',0)->orderBy('NumeroComprobante','asc')->get();
			return $comprobantes;
		}

	}
	
}
