@props(['data' => []])
@php
    $cols = $data['columns'] ?? [];
    $rows = $data['rows'] ?? [];
    $highlight = (int) ($data['highlight_col'] ?? -1);
@endphp
<div>
    @if(!empty($data['heading']))<h3 class="fw-bold mb-3">{{ $data['heading'] }}</h3>@endif
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            @if(count($cols))
                <thead class="table-light">
                    <tr>
                        @foreach($cols as $ci => $col)
                            <th class="{{ $ci === $highlight ? 'bg-success text-white' : '' }}">{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        @foreach($row as $ci => $cell)
                            <td class="{{ $ci === $highlight ? 'fw-semibold bg-success bg-opacity-10' : '' }}">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
