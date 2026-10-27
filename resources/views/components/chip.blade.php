@props(['code', 'route' => null])
<span {{ $attributes->merge(['class' => 'chip-route']) }} @if($route) data-route="{{ $route }}" @endif>{{ $code }}</span>
