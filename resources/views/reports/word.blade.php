<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $report->title }}</title>
</head>
<body>
    <h1>{{ $report->title }}</h1>

    <h2>Summary</h2>
    <table border="1">
        @foreach ($report->summary as $key => $value)
            @php
                $label = ucwords(preg_replace('/([A-Z])/', ' $1', $key));
                $formatted = is_numeric($value) && str_contains($key, 'Amount')
                    ? '$' . number_format($value, 2)
                    : $value;
            @endphp
            <tr>
                <td>{{ $label }}</td>
                <td>{{ $formatted }}</td>
            </tr>
        @endforeach
    </table>

    @if (!empty($report->data))
        <h2>Details</h2>
        <table border="1">
            <tr>
                @foreach (array_keys((array) $report->data[0]) as $header)
                    <th>{{ ucwords(preg_replace('/([A-Z])/', ' $1', $header)) }}</th>
                @endforeach
            </tr>
            @foreach ($report->data as $row)
                <tr>
                    @foreach ($row as $value)
                        <td>
                            {{ is_array($value) ? ($value['name'] ?? json_encode($value)) : $value }}
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html>
