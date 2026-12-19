New call for {!! $businessName !!}

@if (filled($summary))
{!! $summary !!}

@endif
@foreach ($details as $label => $value)
{{ $label }}: {!! $value !!}
@endforeach

These details were taken down automatically, so please check them with the caller.
