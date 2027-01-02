{{-- The numbers behind a chart, for screen readers only: a canvas has nothing to read. Reads $title and $data (Chart.js
     labels and datasets). --}}
<table>
    <caption>{{ $title }}</caption>
    <thead>
        <tr>
            <td></td>
            @foreach ($data['datasets'] as $dataset)
                <th scope="col">{{ $dataset['label'] ?? $title }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($data['labels'] ?? [] as $i => $label)
            <tr>
                <th scope="row">{{ $label }}</th>
                @foreach ($data['datasets'] as $dataset)
                    <td>{{ $dataset['data'][$i] ?? '—' }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
