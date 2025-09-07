{{-- <!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ $report->title }}</title>
    <style>
        body { font-family: Arial, sans-serif; }
        h1 { text-align: center; }
        h2 { margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>{{ $report->title }}</h1>
    <h2>Summary</h2>
    <table>
        @foreach ($report->summary as $key => $value)
            <tr>
                <td>{{ ucwords(preg_replace('/([A-Z])/', ' $1', $key)) }}</td>
                <td>{{ is_numeric($value) && strpos($key, 'Amount') !== false ? '$' . number_format($value, 2) : $value }}</td>
            </tr>
        @endforeach
    </table>

    @if (!empty($report->data))
        <h2>Details</h2>
        <table>
            <tr>
                @foreach (array_keys((array) $report->data[0]) as $header)
                    <th>{{ ucwords(preg_replace('/([A-Z])/', ' $1', $header)) }}</th>
                @endforeach
            </tr>
            @foreach ($report->data as $row)
                <tr>
                    @foreach ($row as $value)
                        <td>{{ is_array($value) ? ($value['name'] ?? json_encode($value)) : $value }}</td>
                    @endforeach
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html> --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ $report->title }}</title>
    <style>
        body { font-family: Arial, sans-serif; }
        h1 { text-align: center; }
        h2 { margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>{{ $report->title }}</h1>
    <h2>Summary</h2>
    <table>
        @foreach ($report->summary as $key => $value)
            <tr>
                <td>{{ ucwords(preg_replace('/([A-Z])/', ' $1', $key)) }}</td>
                <td>{{ is_numeric($value) && strpos($key, 'Amount') !== false ? '$' . number_format($value, 2) : $value }}</td>
            </tr>
        @endforeach
    </table>

    @if (!empty($report->data))
        <h2>Details</h2>
        @php
            // Determine the data source: use propertyBreakdown for Financial Overview, otherwise use data directly
            $dataSource = isset($report->data->propertyBreakdown) ? $report->data->propertyBreakdown : $report->data;
        @endphp
        @if (!empty($dataSource) && is_array($dataSource) && count($dataSource) > 0)
            <table>
                <tr>
                    @foreach (array_keys((array) $dataSource[0]) as $header)
                        <th>{{ ucwords(preg_replace('/([A-Z])/', ' $1', $header)) }}</th>
                    @endforeach
                </tr>
                @foreach ($dataSource as $row)
                    <tr>
                        @foreach ($row as $value)
                            <td>{{ is_array($value) ? ($value['name'] ?? json_encode($value)) : $value }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        @endif
    @endif
</body>
</html>