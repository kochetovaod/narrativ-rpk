@php($rows = \App\Services\InterfaceCatalog::rows($section))
@if ($rows)
    <ul class="{{ $section === 'home' ? 'lead-advantages' : 'container interface-rows' }}">
        @foreach ($rows as $row)
            <li @class(['lead-advantage' => $section === 'home', 'has-icon' => !empty($row['icon'])])>
                @if (!empty($row['icon']))
                    <x-icon :name="$row['icon']" width="24" height="24" />
                @endif
                <span>{{ $row['text'] }}</span>
            </li>
        @endforeach
    </ul>
@endif
