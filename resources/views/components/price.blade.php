@props(['value', 'unit' => null])
{{-- Сумма в рублях: дробная часть выводится только при наличии копеек, единица — через косую черту. --}}
@php($amount = (float) $value)
{{ number_format($amount, fmod($amount, 1.0) == 0.0 ? 0 : 2, ',', ' ') }}&nbsp;{{ ui_text('₽') }}@if (filled($unit))&nbsp;/&nbsp;{{ $unit }}@endif
