<div class="bg-white rounded p-4">
    @if (request()->routeIs('platform.fitting'))
        <a href="{{ route('platform.calculator') }}">Настроить тарифы в калькуляторе</a>
        @if (setting('primerka_enabled')) · <a href="{{ route('primerka') }}" target="_blank" rel="noopener">Открыть примерочную ↗</a>@endif
    @else
        <a href="{{ route('platform.fitting') }}">Настроить примерочную</a>
        @if (setting('calc_enabled')) · <a href="{{ route('calc') }}" target="_blank" rel="noopener">Открыть калькулятор ↗</a>@endif
    @endif
</div>
