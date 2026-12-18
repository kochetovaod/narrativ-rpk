@if ($iconUrl = ui_icon($name))
    <img src="{{ $iconUrl }}" alt="" width="{{ $width }}" height="{{ $height }}" class="icon icon-{{ $name }} {{ $class }}">
@else
    <svg width="{{ $width }}" height="{{ $height }}" class="icon icon-{{ $name }} {{ $class }}" fill="currentColor">
        <use xlink:href="#icon-{{ $name }}"></use>
    </svg>
@endif
