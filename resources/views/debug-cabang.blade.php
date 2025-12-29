<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug MsCabang</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #1a1a2e; color: #eee; }
        h1, h2, h3 { color: #00d4ff; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 30px; }
        th, td { border: 1px solid #444; padding: 8px 12px; text-align: left; }
        th { background: #16213e; color: #00d4ff; }
        tr:nth-child(even) { background: #0f3460; }
        tr:nth-child(odd) { background: #1a1a2e; }
        .summary { background: #0f3460; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .warning { color: #ff6b6b; background: rgba(255,107,107,0.2); padding: 2px 6px; }
        .success { color: #4ade80; }
        .missing { background: #ff6b6b !important; color: white; }
        .box { background: #16213e; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        pre { background: #0f3460; padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>🔍 Debug MsCabang Data (READ ONLY)</h1>

    <div class="summary">
        <h2>📊 Summary</h2>
        <p><strong>Eloquent all() Count:</strong> <span class="{{ $totalRecords > 0 ? 'success' : 'warning' }}">{{ $totalRecords }}</span></p>
        <p><strong>Eloquent pluck() Count:</strong> <span class="{{ $pluckCount > 0 ? 'success' : 'warning' }}">{{ $pluckCount }}</span></p>
        <p><strong>Raw DB Query Count:</strong> <span class="{{ $rawCount > 0 ? 'success' : 'warning' }}">{{ $rawCount }}</span></p>
        
        @if($rawCount !== $totalRecords)
            <p class="warning">⚠️ MISMATCH antara Raw DB ({{ $rawCount }}) dan Eloquent all() ({{ $totalRecords }})!</p>
        @endif
        @if($totalRecords !== $pluckCount)
            <p class="warning">⚠️ MISMATCH antara all() ({{ $totalRecords }}) dan pluck() ({{ $pluckCount }})!</p>
        @endif
        @if($rawCount === $totalRecords && $totalRecords === $pluckCount)
            <p class="success">✅ OK - Semua jumlah sama</p>
        @endif
    </div>

    @if(count($missingFromEloquent) > 0)
    <div class="box" style="border-left: 4px solid #ff6b6b;">
        <h3 class="warning">🚨 Records yang Ada di Raw DB tapi HILANG di Eloquent:</h3>
        <table>
            <thead>
                <tr><th>cab_code</th><th>cab_desc</th><th>rec_status</th></tr>
            </thead>
            <tbody>
                @foreach($missingFromEloquent as $row)
                    <tr class="missing">
                        <td>{{ $row->cab_code }}</td>
                        <td>{{ $row->cab_desc }}</td>
                        <td>{{ $row->rec_status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="box">
        <h3>🔧 Model Configuration</h3>
        <pre>
Connection: {{ $modelInfo['connection'] }}
Table: {{ $modelInfo['table'] }}
Primary Key: {{ $modelInfo['primaryKey'] }}
Key Type: {{ $modelInfo['keyType'] }}
Incrementing: {{ $modelInfo['incrementing'] ? 'true' : 'false' }}
        </pre>
    </div>

    <h2>📋 Pluck Result (cab_desc, cab_code) - Ini yang dipakai di Select</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>cab_code (Key)</th>
                <th>cab_desc (Value)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pluckResult as $code => $desc)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $code }}</td>
                    <td>{{ $desc }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>📦 Raw DB Query (Direct SELECT *)</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>cab_code</th>
                <th>cab_desc</th>
                <th>rec_status</th>
                <th>In Eloquent?</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rawData as $row)
                @php
                    $inEloquent = $pluckResult->has($row->cab_code);
                @endphp
                <tr class="{{ !$inEloquent ? 'missing' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row->cab_code ?? '-' }}</td>
                    <td>{{ $row->cab_desc ?? '-' }}</td>
                    <td>{{ $row->rec_status ?? '-' }}</td>
                    <td>{{ $inEloquent ? '✅' : '❌ MISSING' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="color: #666; font-size: 12px;">Generated at: {{ now() }}</p>
</body>
</html>
