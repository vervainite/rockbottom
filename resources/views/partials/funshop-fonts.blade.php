@foreach ($fonts['preload'] as $href)
<link rel="preload" href="{{ $href }}" as="font" type="font/woff2" crossorigin>
@endforeach
@if ($fonts['faces'])
<style id="funshop-font-faces">
@foreach ($fonts['faces'] as $face)
@font-face{font-family:'{{ $face['family'] }}';src:url('{{ $face['href'] }}') format('woff2');font-weight:{{ $face['weight_css'] }};font-style:normal;font-display:swap}
@endforeach
</style>
@endif
