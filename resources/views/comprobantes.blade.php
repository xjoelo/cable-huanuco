@extends('layouts.principal')
@section('content')
@if($errors->any())
<div class="row mt-2">
	<div class="col-12">
		<div class="alert alert-success text-center" role="alert">
  			
				<h5>{{$errors->first()}}</h5>
			
		</div>
	</div>
</div>
@endif
<sf-comprobantes></sf-comprobantes>
@endsection