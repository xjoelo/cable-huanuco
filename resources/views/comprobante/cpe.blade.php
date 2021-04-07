<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Comprobante Electrónico |  TV Cable Huanuco</title>
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
        <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
    </head>
    <style>
        

    </style>
    <body face="Century Gothic, Arial">
        <table width="100%">
            <tr>
                <td width="120px" >
                    <img class="text-center" src="{{ asset('img/logo.png') }}" width="150" alt="">
                </td>
                <td class="text-center">
                    <h3 class="datos-empresa">{{ env('NOM_COMERCIAL_ENTIDAD') }}</h3>
                    <h4 class="datos-empresa">{{ env('RAZON_SOC_ENTIDAD') }}</h4>
                    <span class="datos-empresa">{{ env('DIRECCION_ENTIDAD') }}</span>
                    <span class="datos-empresa">{{ env('UBIGEO_ENTIDAD') }}</span>
                    <span class="datos-empresa">Telf:062-514443 | Cel:947424210 -947424220</span>
                </td>
                <td class="text-center">
                    <div id="box-factura">
                        <h4>RUC {{ env('RUC_ENTIDAD')  }}</h4>
                        <h3>
                            @if ($factura->tipoComprobante == '01')
                                <strong>FACTURA ELECTRÓNICA</strong>
                            @else
                                <strong>BOLETA ELECTRÓNICA</strong>
                            @endif
                            
                        </h3>
                        <span>{{ $factura->numero }}</span>
                    </div>
                </td>
            </tr>
        </table>
        <hr>
        <table width="100%">
            <tr>
                <td>
                    <span class="datos-cliente"><b>DATOS DEL CLIENTE</b></span>
        
                    @if ($factura->tipoComprobante == '01')
                        <span class="datos-cliente"><b>RUC: </b> {{ $factura->clienteRuc }}</span>
                        <span class="datos-cliente"><b>RAZON SOCIAL: </b>{{ $factura->nombreComercial }}</span>
                    @else
                        <span class="datos-cliente"><b>DNI: </b> {{ $factura->clienteRuc }}</span>
                        <span class="datos-cliente"><b>NOMBRES: </b>{{ $factura->nombreComercial }}</span>
                    @endif
                    <span class="datos-cliente"><b>DIRECCION: </b>{{ $factura->clienteDireccion }}</span>
                </td>
                <td>
                    <span class="datos-cliente"><b>FECHA DE EMISION:</b> {{$factura->fechaEmision}}</span>
                    <span class="datos-cliente"><b>FECHA DE VENCIMIENTO:</b> {{$factura->fechaEmision}}</span>
                    <span class="datos-cliente"><b>MONEDA:</b> SOLES</span>
                    <span class="datos-cliente"><b>IGV:</b> 18% (EXONERADA)</span>
                </td>
        </table>
        <table class="table table-borderless table-sm m-2 conceptos">
            <thead>
                <tr class="text-center">
                    <th width="60px">CANT</th>
                    <th>DESCRIPCIÓN</th>
                    <th width="120px">P. UNIT.</th>
                    <th width="60px">IMPORTE</th>
                </tr>
                    
            </thead>
            <tbody>
                @foreach ($factura->items as $item)
                    <tr>
                        <td>{{ $item['cant'] }}</td>
                        <td>{{ $item['descripcion'] }}</td>
                        <td class="text-right">{{ $item['unitario'] }}</td>
                        <td class="text-right">{{ $item['importe'] }}</td>
                    </tr>
                @endforeach
                <tr style="background: #02913F">
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
                <!--TOTALES ******************************************-->
                <tr>
                    <td></td>
                    <td></td>
                    <th>TOTAL EXONERADA</b></th>
                    <th class="text-right">{{ $factura->MontoExonerado }}</th>
                </tr>
                <tr>
                    <td></td>
                    <td></td>
                    <th>TOTAL IGV</th>
                    <th class="text-right">0.00</th>
                </tr>
                <tr>
                    <td></td>
                    <td></td>
                    <th>TOTAL</th>
                    <th class="text-right">{{ $factura->MontoExonerado }}</th>
                </tr>
            </tbody>
        </table>
        <div class="row  text-center" >
            <div class="col letras" style="text-transform: uppercase;">
                <b >Importe en  Letras:</b>  {{ $factura->letras }}
            </div>
            
        </div>

        <br>
        <table class="m-1">
            <tr>
                <td>
                    <img width="80px"  src="data:image/png;base64,{{ $factura->qr }}">
                </td>
                <td style="font-size: 10px">
                    Representación impresa de la {{ $factura->tipoComprobante == '01' ? 'FACTURA ELECTRÓNICA' : 'BOLETA ELECTRÓNICA' }} , para consultar el documento visita {{ env('DOMINIO') }}
                </td>
            </tr>
        </table>
    </body>
</html>
