{{-- Tabs of the Shipping section. --}}
<nav class="subtabs" aria-label="Shipping">
    @foreach ([['admin.shipping.report', 'Overview'], ['admin.shipping.ndr', 'Failed deliveries'], ['admin.shipping.settings', 'Settings'], ['admin.shipping.logs', 'API log']] as [$route, $label])
        <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route)]) @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
