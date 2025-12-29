<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Perbandingan Net Value</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #333;
        }
        .header h1 {
            font-size: 16px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 11px;
            color: #666;
        }
        .summary {
            margin-bottom: 15px;
            padding: 10px;
            background: #f5f5f5;
            border-radius: 5px;
        }
        .summary-grid {
            display: table;
            width: 100%;
        }
        .summary-item {
            display: table-cell;
            width: 25%;
            text-align: center;
            padding: 5px;
        }
        .summary-item .number {
            font-size: 18px;
            font-weight: bold;
        }
        .summary-item .label {
            font-size: 9px;
            color: #666;
        }
        .match { color: #22c55e; }
        .mismatch { color: #ef4444; }
        .pending { color: #f59e0b; }
        
        .site-header {
            background: #1e3a5f;
            color: white;
            padding: 8px 10px;
            margin-top: 15px;
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: bold;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 6px 4px;
            text-align: left;
            font-size: 9px;
        }
        th {
            background: #1e40af;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .status-sesuai {
            color: #22c55e;
            font-weight: bold;
        }
        .status-tidak-sesuai {
            color: #ef4444;
            font-weight: bold;
            background: #fef2f2;
        }
        .status-belum {
            color: #f59e0b;
            font-style: italic;
        }
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 8px;
            color: #999;
            text-align: center;
        }
        .site-summary {
            font-size: 9px;
            color: #666;
            margin-bottom: 5px;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN PERBANDINGAN NET VALUE</h1>
        <p>CSV Import vs SQL Server</p>
        <p>Tanggal: {{ $generated_at }}</p>
        <p>User: {{ $user_name }}</p>
    </div>

    <div class="summary">
        <div class="summary-grid">
            <div class="summary-item">
                <div class="number">{{ $total }}</div>
                <div class="label">Total Invoice</div>
            </div>
            <div class="summary-item">
                <div class="number match">{{ $match_count }}</div>
                <div class="label">Sesuai</div>
            </div>
            <div class="summary-item">
                <div class="number mismatch">{{ $mismatch_count }}</div>
                <div class="label">Tidak Sesuai</div>
            </div>
            <div class="summary-item">
                <div class="number pending">{{ $not_in_sql_count }}</div>
                <div class="label">Belum di SQL</div>
            </div>
        </div>
    </div>

    @foreach($grouped_records as $siteCode => $siteRecords)
    <div class="site-header">
        Site: {{ $siteCode }} ({{ count($siteRecords) }} invoice)
    </div>
    
    <table>
        <thead>
            <tr>
                <th style="width: 5%">No</th>
                <th style="width: 20%">Invoice Number</th>
                <th style="width: 10%">Tanggal</th>
                <th style="width: 10%">Kode Toko</th>
                <th style="width: 15%">Net Value (CSV)</th>
                <th style="width: 15%">Net Value (SQL)</th>
                <th style="width: 12%">Selisih</th>
                <th style="width: 13%">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($siteRecords as $index => $record)
            <tr class="{{ $record['status'] === 'TIDAK SESUAI' ? 'status-tidak-sesuai' : '' }}">
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $record['invoice_number'] }}</td>
                <td>{{ $record['invoice_date'] }}</td>
                <td>{{ $record['retailer_code'] }}</td>
                <td class="text-right">{{ number_format($record['net_value_csv'], 2) }}</td>
                <td class="text-right">{{ $record['net_value_sql'] !== null ? number_format($record['net_value_sql'], 2) : '-' }}</td>
                <td class="text-right">{{ $record['difference'] }}</td>
                <td class="text-center 
                    @if($record['status'] === 'SESUAI') status-sesuai 
                    @elseif($record['status'] === 'TIDAK SESUAI') status-tidak-sesuai 
                    @else status-belum @endif">
                    {{ $record['status'] }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endforeach

    <div class="footer">
        <p>Dokumen ini dibuat secara otomatis oleh sistem pada {{ $generated_at }}</p>
        <p>*SESUAI = Net Value di SQL Server sama dengan CSV | TIDAK SESUAI = Berbeda, perlu update</p>
    </div>
</body>
</html>
