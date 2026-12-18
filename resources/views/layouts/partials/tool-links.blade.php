@if ($settings->get('calc_enabled'))
    <li><a href="{{ route('calc') }}">{{ ui_text('Калькулятор') }}</a></li>
@endif
@if ($settings->get('primerka_enabled'))
    <li><a href="{{ route('primerka') }}">{{ ui_text('Примерочная') }}</a></li>
@endif
