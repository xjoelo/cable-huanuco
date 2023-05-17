<?php

namespace App\Http\Controllers;

use App\Comprobante;
use App\ComprobanteDetalle;
use App\Http\Controllers\getSee;
use App\NotaCredito;
use App\Numeracion;
use Carbon\Carbon;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Summary\SummaryPerception;
use Greenter\Model\Voided\Voided;
use Greenter\Model\Voided\VoidedDetail;
use Greenter\Report\XmlUtils;
use Greenter\See;
use Greenter\Ws\Services\SunatEndpoints;
use Greenter\Xml\Builder\InvoiceBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
// use Greenter\Report\XmlUtils;

class SunatController extends Controller
{
	public function getSeePrueba()
    {
        $see = new \Greenter\See();
        $see->setService(SunatEndpoints::FE_BETA);
        $see->setCertificate(file_get_contents(public_path().'/c3rt/certificate.pem'));
		$see->setCredentials(env('CREDENTIALS_USER_FACTURADOR'), env('CREDENTIALS_PASSWORD_FACTURADOR'));
       
        return $see;
    }

    public function getSee()
    {
        $see = new \Greenter\See();
        $see->setService(SunatEndpoints::FE_PRODUCCION);
        $see->setCertificate(file_get_contents(public_path().'/c3rt/C20529233010.pem'));
		$see->setCredentials(env('CREDENTIALS_USER_FACTURADOR'), env('CREDENTIALS_PASSWORD_FACTURADOR'));
       
        return $see;
    }

    public function getCompany()
    {	
        $company = new Company();

        $address = new Address();
        $address->setUbigueo('100101')
            ->setDepartamento('HUANUCO')
            ->setProvincia('HUANUCO')
            ->setDistrito('HUANUCO')
            ->setUrbanizacion('NONE')
            ->setDireccion(env('DIRECCION_ENTIDAD'));

        $company->setRuc(env('RUC_ENTIDAD'))
            ->setRazonSocial(env('RAZON_SOC_ENTIDAD'))
            ->setNombreComercial(env('NOM_COMERCIAL_ENTIDAD'))
            ->setAddress($address);

        return $company;
    }

    public function crearXmlCPE(Comprobante $comprobante)
    {
        //$comprobante = Comprobante::findOrFail($id);


        $company = $this->getCompany();

        $addressClient = new Address();

        $client = new Client();

        if(strlen($comprobante->NroDocumentoCliente) == 11){
            $tipoDocumentoCliente = '6';
        }
        else{
            $tipoDocumentoCliente = '1';
        }

        $addressClient//->setUbigueo('100101')
            ->setDepartamento('')
            ->setProvincia('')
            ->setDistrito('')
            ->setUrbanizacion('NONE')
            ->setDireccion($comprobante->DireccionCliente);
        $client->setTipoDoc($tipoDocumentoCliente)
            ->setNumDoc($comprobante->NroDocumentoCliente)
            ->setRznSocial($comprobante->NombreCliente)
            ->setAddress($addressClient);

        $fechaEmision = new \Datetime($comprobante->FechaEmision);
        $invoice = new Invoice();
        $invoice
            ->setFecVencimiento($fechaEmision)
            ->setUblVersion('2.1')
            ->setTipoOperacion('0101')
            ->setTipoDoc($comprobante->TipoComprobante)
            ->setSerie($comprobante->SerieComprobante)
            ->setCorrelativo($comprobante->NumeroComprobante)
            ->setFechaEmision($fechaEmision)
            ->setFormaPago(new FormaPagoContado())
            ->setTipoMoneda('PEN')
            ->setClient($client)
            ->setCompany($company)
            ->setMtoOperGravadas(0)
            ->setMtoOperExoneradas($comprobante->TotalExonerada)
            ->setMtoIGV(0)
            ->setTotalImpuestos(0)
            ->setSubTotal($comprobante->TotalExonerada)
            ->setValorVenta($comprobante->TotalExonerada)
            ->setMtoImpVenta($comprobante->TotalExonerada);

        $detalle = ComprobanteDetalle::Where('NroComprobante',$comprobante->NroComprobante)->get();

        $items = [];
        foreach ($detalle as $item) {
            $detail = new SaleDetail();
            $detail->setCodProducto($item->dtIdProducto)
                ->setUnidad('NIU')
                ->setDescripcion($item->dtDescripcion)
                ->setCantidad($item->dtCantidad)
                ->setMtoValorUnitario($item->dtValorUnitario)
                ->setMtoValorVenta($item->dtImporteVenta)
                ->setMtoBaseIgv($item->dtImporteVenta)
                ->setPorcentajeIgv(18)
                ->setIgv(0)
                ->setTipAfeIgv('20')
                ->setTotalImpuestos(0)
                ->setMtoPrecioUnitario($item->dtValorUnitario);
            array_push($items, $detail);
        }

        $invoice->setDetails($items)
            ->setLegends([
                (new Legend())
                    ->setCode('1000')
                    ->setValue($comprobante->Letras)
        ]);

        $see = $this->getSee();
        if (env('PRUEBA')) {
            $see = $this->getSeePrueba();
        }
        $xmlFirmado = $see->getXmlSigned($invoice);
        file_put_contents('comprobants/'.$invoice->getName().'.xml', $xmlFirmado);
        $comprobante->xmlFile = $invoice->getName().".xml";
        $comprobante->save();
        return $invoice->getName();
    }

    public function sendSunatCPE(Request $request)
    {
        $comprobante = Comprobante::findOrFail($request->id);
        if ($comprobante->Anulado) {
            return "Comprobante Anulado ";
        }
        $xmlName = $this->crearXmlCPE($comprobante);
        $see = $this->getSee();
        if (env('PRUEBA')) {
            $see = $this->getSeePrueba();
        }

        $result = $see->sendXmlFile(file_get_contents(public_path().'/comprobants/'.$xmlName.'.xml'));
        if ($result->isSuccess()) {
            $cdr = $result->getCdrResponse();
            $comprobante->cdrFile = 'R-'.$xmlName.'.zip';
            $comprobante->MensajeEnvioSunat = $cdr->getId()."|".$cdr->getCode()."|".$cdr->getDescription();
            $comprobante->fechaEnvio = new \DateTime();

            if (strrpos($cdr->getDescription(),'aceptada')) {
                $comprobante->Estado = 1;
                file_put_contents('comprobants/'.'R-'.$xmlName.'.zip',$result->getCdrZip());
            }
            else{
                $comprobante->Estado = 1;
            }

            $comprobante->save();
            $cdr->status = true;

            $response = (object) [
                'status' => true,
                'cdrId' => $cdr->getId(),
                'cdrCode' => $cdr->getCode(),
                'cdrDesc' => $cdr->getDescription(),
                'xmlFile' => $comprobante->xmlFile,
                'cdrFile' => $comprobante->cdrFile,
                'cdrNotes' => $cdr->getNotes()
            ];
            return json_encode($response);
            

        } else {
            $status = false;
            $error = $result->getError();
            if (strrpos($error->getMessage(),'previamente')) {
                $comprobante->Estado = 1;
                $status = true;

            }
            $error = $result->getError();
            $response = (object) [
                'status' => $status,
                'cdrId' => 0,
                'cdrCode' => $error->getCode(),
                'cdrDesc' => $error->getMessage()
            ];
            $comprobante->MensajeEnvioSunat = $comprobante->NroComprobante."|".$error->getCode()."|".$error->getMessage();
            $comprobante->save();
            return json_encode($response);
            
        }
    }

    public function crearXmlFacturaAnulado(Comprobante $comprobante)
    {

        // $from    = Carbon::parse($request->fecha)
        //          ->startOfDay()        // 2018-09-29 00:00:00.000000
        //          ->toDateTimeLocalString(); // 2018-09-29 00:00:00

        // $to      = Carbon::parse($request->fecha)
        //                  ->endOfDay()          // 2018-09-29 23:59:59.000000
        //                  ->toDateTimeLocalString(); // 2018-09-29 23:59:59

        
        // $comprobante = Comprobante::findOrFail($request->id);

        $numeracion = Numeracion::findOrFail(5);
        $numero = str_pad($numeracion->nuNumero, 5, "0", STR_PAD_LEFT);

        
        $see = $this->getSee();
        if (env('PRUEBA')) {
            $see = $this->getSeePrueba();
        }
        $company = $this->getCompany();

        $detial1 = new VoidedDetail();
        $detial1->setTipoDoc('01')
            ->setSerie($comprobante->SerieComprobante)
            ->setCorrelativo($comprobante->NumeroComprobante)
            ->setDesMotivoBaja($comprobante->GlosaAnulado);

        $fechaEmision = new \Datetime($comprobante->FechaEmision);

        $voided = new Voided();
        $voided->setCorrelativo($numero)
            ->setFecGeneracion($fechaEmision)
            ->setFecComunicacion(new \DateTime())
            ->setCompany($company)
            ->setDetails([$detial1]);

        $xmlFirmado = $see->getXmlSigned($voided);
        file_put_contents('comprobants/'.$voided->getName().'.xml', $xmlFirmado);  
        $comprobante->xmlFileAnulado = $voided->getName().".xml";

        $numeracion->nuNumero = $numeracion->nuNumero + 1;
        $numeracion->save();
        $comprobante->save();

        return  $voided->getName();

        
    }

    public function sendSunatCPEAnulado(Request $request)
    {
        $comprobante = Comprobante::findOrFail($request->id);
        $mensajeSunat = '';

        if (!$comprobante->Anulado) {
            return "Comprobante no Anulado";
        }

        $mindays = Carbon::now()->subDays(7)
                                ->startOfDay()        // 2018-09-29 00:00:00.000000
                                ->toDateTimeLocalString(); // 2018-09-29 00:00:00;

        if ($comprobante->FechaEmision < $mindays) {
            $response = (object) [
                'status' => false,
                'cdrId' => $comprobante->NroComprobante,
                'cdrCode' => 'Fuera de Fecha',
                'cdrDesc' => "No se puede anular Factura,esta fuera de fecha <br> Recuerda que solo tiene 7 dias para anular las facturas",
            ];
            $mensajeSunat = $comprobante->NroComprobante."|Fuera de Fecha|No se puede anular Factura,esta fuera de fecha <br> Recuerda que solo tiene 7 dias para anular las facturas";
            $comprobante->MensajeEnvioAnuladoSunat = $mensajeSunat;
            $comprobante->save();

            return json_encode($response);
        }

        $xmlName = $this->crearXmlFacturaAnulado($comprobante);

        $see = $this->getSee();
        if (env('PRUEBA')) {
            $see = $this->getSeePrueba();
        }

        $envio = $see->sendXmlFile(file_get_contents(public_path().'/comprobants/'.$xmlName.'.xml'));

        if (!$envio->isSuccess()) {
            $error = $envio->getError();
            $response = (object) [
                'status' => false,
                'cdrId' => $comprobante->NroComprobante,
                'cdrCode' => $error->getCode(),
                'cdrDesc' => $error->getMessage(),
            ];
            $mensajeSunat = $comprobante->NroComprobante."|".$error->getCode()."|".$error->getMessage();
            $comprobante->MensajeEnvioAnuladoSunat = $mensajeSunat;
            $comprobante->save();
            return json_encode($response);
        }

        $ticket = $envio->getTicket();

        $result = $see->getStatus($ticket);

        if (!$result->isSuccess())
        {
            $error = $result->getError();
            $response = (object) [
                'status' => false,
                'cdrId' => $comprobante->NroComprobante,
                'cdrCode' => $error->getCode(),
                'cdrDesc' => $error->getMessage()
            ];
            $mensajeSunat = $comprobante->NroComprobante."|".$error->getCode()."|".$error->getMessage();
            $comprobante->MensajeEnvioAnuladoSunat = $mensajeSunat;
            $comprobante->save();
            return json_encode($response);
        }

        $cdr = $result->getCdrResponse();
        $comprobante->cdrFile = 'R-'.$xmlName.'.zip';
        $mensajeSunat = $cdr->getId()."|".$cdr->getCode()."|".$cdr->getDescription();
        $comprobante->fechaEnvioAnulado = new \DateTime();

        if (strrpos($cdr->getDescription(),'aceptada')) {
            $comprobante->EstadoAnulado = 1;
            file_put_contents('comprobants/'.'R-'.$xmlName.'.zip',$result->getCdrZip());
        }
        else{
            $comprobante->EstadoAnulado = 0;
        }
        $cdr->status = true;
        $response = (object) [
            'status' => true,
            'cdrId' => $cdr->getId(),
            'cdrCode' => $cdr->getCode(),
            'cdrDesc' => $cdr->getDescription(),
            'xmlFile' => $comprobante->xmlFile,
            'cdrFile' => $comprobante->cdrFile,
            'cdrNotes' => $cdr->getNotes()
        ];
        $mensajeSunat = $cdr->getId()."|".$cdr->getCode()."|".$cdr->getDescription();
        $comprobante->MensajeEnvioAnuladoSunat = $mensajeSunat;
        $comprobante->TicketSunat = $ticket;
        $comprobante->save();
        return json_encode($response);
        
    }
    public function crearXmlResumenAnulados($fecha)
    {
        $numeracion = Numeracion::findOrFail(4);

        $numero = str_pad($numeracion->nuNumero, 5, "0", STR_PAD_LEFT);
     
        $from    = Carbon::parse($fecha)
                        ->startOfDay()        // 2018-09-29 00:00:00.000000
                        ->toDateTimeLocalString(); // 2018-09-29 00:00:00

        $to      = Carbon::parse($fecha)
                         ->endOfDay()          // 2018-09-29 23:59:59.000000
                         ->toDateTimeLocalString(); // 2018-09-29 23:59:59
        
        $comprobantes = Comprobante::whereBetween('FechaEmision', [$from, $to])
            ->Where('TipoComprobante','03')
            ->Where('Estado',1)
            ->Where('Anulado',1)
            ->Where('EstadoAnulado',0)
            ->get();



        $see = $this->getSee();
        if (env('PRUEBA')) {
            $see = $this->getSeePrueba();
        }

        $company = $this->getCompany();

        $boletas = [];
        foreach ($comprobantes as $value) {
            $detiail = new SummaryDetail();
            $detiail->setTipoDoc('03')
                    ->setSerieNro($value->NroComprobante)
                    ->setEstado('3')
                    ->setClienteTipo('1')
                    ->setClienteNro($value->NroDocumentoCliente)
                    ->setTotal($value->TotalExonerada)
                    ->setMtoOperGravadas(0.0)
                    ->setMtoOperInafectas(0.0)
                    ->setMtoOperExoneradas($value->TotalExonerada)
                    ->setMtoOperExportacion(0.0)
                    ->setMtoOtrosCargos(0.0)
                    ->setMtoIGV(0.0);

            array_push($boletas, $detiail);
        }
        $fechaEmision = Carbon::parse($fecha); 

        $resumen = new Summary();
        $resumen->setFecGeneracion($fechaEmision)//FECHA DE GENERACION DE DOCUMENTOS ELECTRONICOS
            ->setFecResumen(new \DateTime)//FECHA DE GENERACION Y ENVIO DEL RESUMEN
            ->setCorrelativo($numero)
            ->setCompany($company)
            ->setDetails($boletas);

        $xmlFirmado = $see->getXmlSigned($resumen);

        file_put_contents('comprobants/'.$resumen->getName().'.xml', $xmlFirmado);  
        $xmlName =  $resumen->getName().'.xml';

        foreach ($comprobantes as $key => $value) {
            $value->xmlFileAnulado = $xmlName;
            $value->save();
        }
        // $comprobantes->update(['xmlFileAnulado'=>$xmlName]);

        $numeracion->nuNumero = $numeracion->nuNumero + 1;
        $numeracion->save();

        return  $resumen->getName();

    }


    public function sendSunatResumenAnulado(Request $request)
    {
        $mindays = Carbon::now()->subDays(7)
                                ->startOfDay()        // 2018-09-29 00:00:00.000000
                                ->toDateTimeLocalString(); // 2018-09-29 00:00:00;

        $fechaEmision = Carbon::parse($request->fecha);

        if ($fechaEmision < $mindays) {
            $response = (object) [
                'status' => false,
                'cdrId' => $comprobante->NroComprobante,
                'cdrCode' => 'Fuera de Fecha',
                'cdrDesc' => "No se puede anular Factura,esta fuera de fecha <br> Recuerda que solo tiene 7 dias para anular las facturas",
            ];
            // $mensajeSunat = $comprobante->NroComprobante."|Fuera de Fecha|No se puede anular Factura,esta fuera de fecha <br> Recuerda que solo tiene 7 dias para anular las facturas";
            // $comprobante->MensajeEnvioAnuladoSunat = $mensajeSunat;
            // $comprobante->save();

            return json_encode($response);
        }
        $from    = Carbon::parse($fecha)
                        ->startOfDay()        // 2018-09-29 00:00:00.000000
                        ->toDateTimeLocalString(); // 2018-09-29 00:00:00

        $to      = Carbon::parse($fecha)
                         ->endOfDay()          // 2018-09-29 23:59:59.000000
                         ->toDateTimeLocalString(); // 2018-09-29 23:59:59
        
        $comprobantes = Comprobante::whereBetween('FechaEmision', [$from, $to])
            ->Where('TipoComprobante','03')
            ->Where('Estado',1)
            ->Where('Anulado',1)
            ->Where('EstadoAnulado',0)
            ->get();

        if (!$comprobantes) {
            $response = (object) [
                'status' => false,
                'cdrId' => "Anular boletas",
                'cdrCode' => 'Vacio',
                'cdrDesc' => "no se encontraron boletas por anular",
            ];
            return json_encode($response);
        }


        $xmlName = $this->crearXmlResumenAnulados($request->fecha);

        $see = $this->getSee();
        if (env('PRUEBA')) {
            $see = $this->getSeePrueba();
        }

        $envio = $see->sendXmlFile(file_get_contents(public_path().'/comprobants/'.$xmlName.'.xml'));

        if (!$envio->isSuccess()) {
            $error = $envio->getError();
            $response = (object) [
                'status' => false,
                'cdrId' => $xmlName,
                'cdrCode' => $error->getCode(),
                'cdrDesc' => $error->getMessage()
            ];
            return json_encode($response);
        }
        $ticket = $envio->getTicket();
        $res = $see->getStatus($ticket);
        if (!$res->isSuccess()) {
            $error = $res->getError();
            $response = (object) [
                'status' => false,
                'cdrId' =>  $xmlName,
                'cdrCode' => $error->getCode(),
                'cdrDesc' => $error->getMessage()
            ];
            return json_encode($response);

        }
        

        $cdr = $res->getCdrResponse();
        
            
        $MensajeEnvioAnuladoSunat = $cdr->getId()."|".$cdr->getCode()."|".$cdr->getDescription();

        if (strrpos($cdr->getDescription(),'aceptado')) {
            foreach ($comprobantes as $comprobante) {
                $comprobante->EstadoAnulado = 1;
                $comprobante->cdrFileAnulado = 'R-'.$xmlName.'.zip';
                $comprobante->fechaEnvioAnulado = new \DateTime();
                $comprobante->save();
            }
            
            file_put_contents('comprobants/'.'R-'.$xmlName.'.zip',$result->getCdrZip());
        }
        else{
            foreach ($comprobantes as $comprobante) {
                $comprobante->EstadoAnulado = 1;
            }
        }
        $cdr->status = true;
        $response = (object) [
            'status' => true,
            'cdrId' => $cdr->getId(),
            'cdrCode' => $cdr->getCode(),
            'cdrDesc' => $cdr->getDescription(),
            'xmlFile' => $comprobante->xmlFile,
            'cdrFile' => $comprobante->cdrFile,
            'cdrNotes' => $cdr->getNotes()
        ];
        $mensajeSunat = $cdr->getId()."|".$cdr->getCode()."|".$cdr->getDescription();
        foreach ($comprobantes as $comprobante) {
            $comprobante->MensajeEnvioAnuladoSunat = $mensajeSunat;
            $comprobante->TicketSunat = $ticket;
            $comprobante->save();
        }
        return json_encode($response);
        // return xmlName;


    }

    public function createNCxml(NotaCredito $notaCredito)
    {

        $comprobante = $notaCredito;

        $company = $this->getCompany();

        $addressClient = new Address();

        $client = new Client();
        $addressClient//->setUbigueo('100101')
            ->setDepartamento($comprobante->departamento)
            ->setProvincia($comprobante->provincia)
            ->setDistrito($comprobante->distrito)
            ->setUrbanizacion('NONE')
            ->setDireccion($comprobante->direccionCliente);

        $tipoDocumentoCliente = strlen($comprobante->nroDocumentoCliente) == 11 ? '6':'1';
        $client->setTipoDoc( $tipoDocumentoCliente)
            ->setNumDoc($comprobante->nroDocumentoCliente)
            ->setRznSocial($comprobante->nombreCliente)
            ->setAddress($addressClient);

        $fechaEmision = $comprobante->fechaEmision;


        $note = new Note();
        $note
            ->setUblVersion('2.1')
            ->setTipoDoc('07')
            ->setSerie($comprobante->serieComprobante)
            ->setCorrelativo($comprobante->numeroComprobante)
            ->setFechaEmision($fechaEmision)

            ->setTipDocAfectado($comprobante->tipoComprobanteAfectado) // Tipo Doc: Factura
            ->setNumDocfectado($comprobante->nroComprobanteAfectado) // Factura: Serie-Correlativo

            ->setCodMotivo('01') // Catalogo. 09
            ->setDesMotivo('ANULACIÓN DE LA OPERACIÓN')

            ->setTipoMoneda('PEN')
            ->setClient($client)
            ->setCompany($company)
            
            ->setMtoOperExoneradas($comprobante->totalVentas)
            ->setMtoOperGravadas(0)
            ->setMtoIGV(0)
            ->setTotalImpuestos(0)
            ->setMtoImpVenta($comprobante->totalVentas);

        $items = [];
        foreach ($comprobante->detalle as $item) {
            $detail = new SaleDetail();
            $detail
                ->setCodProducto('P00'. $item->id)
                ->setUnidad($item->unidadMedida)
                ->setCantidad($item->cantidad)
                ->setDescripcion($item->nombreProducto)
                ->setMtoBaseIgv($item->importe)
                ->setPorcentajeIgv(18)
                ->setIgv(0)
                ->setTipAfeIgv('20')
                ->setTotalImpuestos(0)
                ->setMtoValorVenta($item->importe)
                ->setMtoValorUnitario($item->valorUnitario)
                ->setMtoPrecioUnitario($item->valorUnitario);
            
                
            array_push($items, $detail);
        }

        $note->setDetails($items)->setLegends([
            (new Legend())
                ->setCode('1000')
                ->setValue($comprobante->letras)
        ]);

        $see = $this->getSee();
        if (env('PRUEBA')) {
            $see = $this->getSeePrueba();
        }
        $xmlFirmado = $see->getXmlSigned($note);

        file_put_contents('comprobants/'.$note->getName().'.xml', $xmlFirmado);
        $notaCredito->xmlFile = $note->getName();
        $notaCredito->resumenHash =(new XmlUtils())->getHashSign($xmlFirmado);
        $notaCredito->save();
        return $xmlFirmado;
    }

    public function sendNCSunat(Request $request)
    {
        $comprobante = NotaCredito::findOrFail($request->id);
        $see = $this->getSee();
        if (env('PRUEBA')) {
            $see = $this->getSeePrueba();
        }

        $result = $see->sendXmlFile(file_get_contents(public_path().'/comprobants/'.$comprobante->xmlFile.'.xml'));

        if ($result->isSuccess()) {
            $cdr = $result->getCdrResponse();
            //file_put_contents('comprobants/'.$invoice->getName().'.xml',$see->getFactory()->getLastXml());
            file_put_contents('comprobants/'.'R-'.$comprobante->xmlFile.'.zip',$result->getCdrZip());

            $comprobante->cdrFile = 'R-'.$comprobante->xmlFile.'.zip';

            $comprobante->enviadoSunat = 1;
            $comprobante->mensajeEnvioSunat = $cdr->getId()."|".$cdr->getCode()."|".$cdr->getDescription();
            $comprobante->fechaEnvio = new \DateTime();

            $comprobante->save();
            $cdr->status = true;

            $response = (object) [
                'status' => true,
                'cdrId' => $cdr->getId(),
                'cdrCode' => $cdr->getCode(),
                'cdrDesc' => $cdr->getDescription(),
                'xmlFile' => $comprobante->xmlFile,
                'cdrFile' => $comprobante->cdrFile,
                'cdrNotes' => $cdr->getNotes()
            ];

            //return [$cdr->status,$cdr->getId(),$cdr->getCode(),$cdr->getDescription(),$comprobante->xmlFile,$comprobante->cdrFile,$cdr->getNotes()];
            // return json_encode($response);
            return Redirect::back()->withErrors(['msg' => "LA NOTA DE CREDITO $comprobante->nroComprobante FUE ENVIADO A LA SUNAT CON EXITO"]);
            

        } else {
            $error = $result->getError();
            //$comprobante->MensajeEnvioSunat = $error->getCode()."|".$error->getMessage();
            //$comprobante->save();
            if (strrpos($error->getMessage(),'previamente')) {
                $tipos = ['03'=>'Boleta','01'=>'Factura','07'=>'Nota de Credito'];
                $comprobante->enviadoSunat = 1;
                $mensaje = "La {$tipos[$comprobante->tipoComprobante]} numero {$comprobante->numeroComprobante}, ha sido aceptada";

                $comprobante->cdrFile = 'R-'.$comprobante->xmlFile.'.zip';
                $comprobante->mensajeEnvioSunat = $comprobante->numeroComprobante."|0|".$mensaje;
                $comprobante->fechaEnvio = new \DateTime();
                $comprobante->save();
                

                $response = (object) [
                    'status' => true,
                    'cdrId' => $comprobante->nroComprobante,
                    'cdrCode' => 0,
                    'cdrDesc' => $mensaje,
                    'xmlFile' => $comprobante->xmlFile,
                    'cdrFile' => $comprobante->cdrFile,
                    'cdrNotes' => []
                ];
                // return json_encode($response);
                return Redirect::back()->withErrors(['msg' => "LA NOTA DE CREDITO $comprobante->nroComprobante FUE ENVIADO A LA SUNAT CON EXITO"]);
            }

            $response = (object) [
                'status' => false,
                'cdrId' => 0,
                'cdrCode' => $error->getCode(),
                'cdrDesc' => $error->getMessage()
            ];

            // return json_encode($response);
            //return [$error->getCode(),$error->getMessage()];
            // return json_encode($response);
            return Redirect::back()->withErrors(['msg' => "LA NOTA DE CREDITO $comprobante->nroComprobante FUE ENVIADO A LA SUNAT CON EXITO"]);
            
        }
    }
}