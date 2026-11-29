{{-- E15 · SEC-28: renders one value of the export (scalar, list or key → value table), recursively. --}}
@if ($value === null || $value === [] || $value === '')
    <p class="muted">—</p>
@elseif (is_bool($value))
    <p>{{ $value ? __('retention.export.yes') : __('retention.export.no') }}</p>
@elseif (is_scalar($value))
    <p>{{ $value }}</p>
@elseif (array_is_list($value))
    @foreach ($value as $item)
        <div class="item">@include('pdf.retention.partials.value', ['value' => $item])</div>
    @endforeach
@else
    <table class="kv">
        @foreach ($value as $key => $item)
            @php $label = \Illuminate\Support\Facades\Lang::has('retention.export.fields.'.$key) ? __('retention.export.fields.'.$key) : (string) $key; @endphp
            <tr>
                <th scope="row">{{ $label }}</th>
                <td>
                    @if (is_array($item) && $item !== [])
                        @include('pdf.retention.partials.value', ['value' => $item])
                    @elseif (is_bool($item))
                        {{ $item ? __('retention.export.yes') : __('retention.export.no') }}
                    @elseif ($item === null || $item === '' || $item === [])
                        —
                    @else
                        {{ $item }}
                    @endif
                </td>
            </tr>
        @endforeach
    </table>
@endif
