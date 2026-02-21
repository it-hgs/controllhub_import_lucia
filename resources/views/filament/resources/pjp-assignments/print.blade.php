<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal PJP - {{ $title }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        @page { size: A4 portrait; margin: 10mm; }
        
        @media print {
            .no-print { display: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 11px;
            color: #1a1a1a;
            background: #fff;
            padding: 10px;
        }

        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            z-index: 1000;
        }

        .print-button:hover {
            background: #1d4ed8;
        }

        .back-button {
            position: fixed;
            top: 20px;
            right: 140px;
            padding: 10px 20px;
            background: #64748b;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            z-index: 1000;
        }

        .back-button:hover {
            background: #475569;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 3px solid #1e293b;
        }

        .header-left h1 { 
            font-size: 20px; 
            font-weight: bold; 
            color: #1e293b;
        }
        .header-left p { 
            font-size: 12px; 
            color: #64748b; 
            margin-top: 4px; 
        }
        .header-right { 
            text-align: right; 
            font-size: 11px; 
            color: #64748b; 
        }
        .header-right .date { 
            font-size: 14px; 
            font-weight: bold; 
            color: #1e3a5f;
        }

        .filter-info {
            display: flex;
            gap: 20px;
            padding: 10px 15px;
            margin-bottom: 15px;
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 6px;
            flex-wrap: wrap;
        }

        .filter-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-item label { 
            font-size: 10px; 
            color: #64748b; 
            text-transform: uppercase; 
            letter-spacing: 0.5px;
        }
        .filter-item .value { 
            font-size: 13px; 
            font-weight: bold; 
            color: #0369a1;
            background: #e0f2fe;
            padding: 2px 8px;
            border-radius: 4px;
        }

        .summary-box {
            display: flex;
            gap: 30px;
            padding: 12px 20px;
            margin-bottom: 15px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }

        .summary-item label { 
            font-size: 10px; 
            color: #64748b; 
            display: block; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
        }
        .summary-item .value { 
            font-size: 18px; 
            font-weight: bold; 
            color: #1e3a5f; 
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 20px;
        }

        thead th {
            background: #1e293b;
            color: #fff;
            padding: 8px 6px;
            text-align: left;
            font-weight: 600;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        thead th.text-right { text-align: right; }
        thead th.text-center { text-align: center; }

        tbody td {
            padding: 6px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        tbody tr:hover {
            background: #f1f5f9;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: 'Consolas', 'Monaco', monospace; }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: 600;
        }

        .badge-blue { background: #dbeafe; color: #1e40af; }
        .badge-green { background: #dcfce7; color: #166534; }
        .badge-orange { background: #ffedd5; color: #c2410c; }
        .badge-gray { background: #f1f5f9; color: #475569; }

        .change-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 4px;
        }
        .change-yes { background: #f59e0b; }
        .change-no { background: #22c55e; }

        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #94a3b8;
        }

        .signature-section {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            gap: 50px;
        }

        .signature-box {
            flex: 1;
            text-align: center;
        }

        .signature-box .title {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 60px;
        }

        .signature-box .line {
            border-top: 1px solid #1e293b;
            padding-top: 5px;
            font-size: 11px;
            font-weight: 600;
        }

        .signature-box .role {
            font-size: 10px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <a href="{{ url('/admin/pjp-assignments') }}" class="back-button no-print">
        ← Kembali
    </a>
    <button class="print-button no-print" onclick="window.print()">
        🖨️ Print
    </button>

    <div class="header">
        <div class="header-left">
            <h1>📋 Jadwal PJP - {{ $title }}</h1>
            <p>Plan Journey Plan - Jadwal Kunjungan Sales</p>
        </div>
        <div class="header-right">
            <div class="date">{{ $displayDate }}</div>
            <div>Dicetak: {{ now()->format('d/m/Y H:i') }}</div>
            <div>Oleh: {{ auth()->user()->name ?? '-' }}</div>
        </div>
    </div>

    @if(!empty($filters))
    <div class="filter-info">
        @foreach($filters as $label => $value)
            @if($value)
            <div class="filter-item">
                <label>{{ $label }}:</label>
                <span class="value">{{ $value }}</span>
            </div>
            @endif
        @endforeach
    </div>
    @endif

    <div class="summary-box">
        <div class="summary-item">
            <label>Total Toko</label>
            <div class="value">{{ number_format($assignments->count()) }}</div>
        </div>
        @if($salesCount > 0)
        <div class="summary-item">
            <label>Jumlah Sales</label>
            <div class="value">{{ $salesCount }}</div>
        </div>
        @endif
        @if($changesCount > 0)
        <div class="summary-item">
            <label>Ada Perubahan</label>
            <div class="value" style="color: #f59e0b;">{{ $changesCount }}</div>
        </div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 40px;">No</th>
                <th>Kode Toko</th>
                <th>Nama Toko</th>
                <th>Kode Sales</th>
                <th class="text-center">Kode PJP</th>
                <th class="text-center">PJP Asli</th>
                <th class="text-center" style="width: 60px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($assignments as $index => $assignment)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="font-mono">{{ $assignment->retailer_code }}</td>
                <td>{{ $assignment->retailer_name ?: '-' }}</td>
                <td>
                    @if($assignment->sr_code)
                        <span class="badge badge-blue">{{ $assignment->sr_code }}</span>
                    @else
                        -
                    @endif
                </td>
                <td class="text-center">
                    <span class="badge badge-green">{{ $assignment->pjp_code }}</span>
                </td>
                <td class="text-center">
                    @if($assignment->original_alternate_route)
                        <span class="badge badge-gray">{{ $assignment->original_alternate_route }}</span>
                    @else
                        -
                    @endif
                </td>
                <td class="text-center">
                    @if($assignment->has_change)
                        <span class="change-indicator change-yes"></span>
                        <span style="color: #f59e0b; font-size: 9px;">Berubah</span>
                    @else
                        <span class="change-indicator change-no"></span>
                        <span style="color: #22c55e; font-size: 9px;">OK</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center" style="padding: 30px; color: #94a3b8;">
                    Tidak ada data untuk ditampilkan
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature-section no-print">
        <div class="signature-box">
            <div class="title">Dibuat Oleh</div>
            <div class="line">{{ auth()->user()->name ?? '________________' }}</div>
            <div class="role">Admin</div>
        </div>
        <div class="signature-box">
            <div class="title">Disetujui Oleh</div>
            <div class="line">________________</div>
            <div class="role">Supervisor</div>
        </div>
        <div class="signature-box">
            <div class="title">Diterima Oleh</div>
            <div class="line">________________</div>
            <div class="role">Sales</div>
        </div>
    </div>

    <div class="footer">
        <div>Dokumen ini digenerate secara otomatis dari sistem DOME</div>
        <div>Halaman 1 dari 1</div>
    </div>
</body>
</html>
