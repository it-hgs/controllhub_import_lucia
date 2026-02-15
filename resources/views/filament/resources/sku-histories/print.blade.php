<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SKU History - {{ $record->inv_out_code }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        @page { size: A4 landscape; margin: 8mm; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 9px;
            color: #1a1a1a;
            background: #fff;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 2px solid #333;
        }

        .header-left h1 { font-size: 16px; font-weight: bold; }
        .header-left p { font-size: 10px; color: #555; margin-top: 2px; }
        .header-right { text-align: right; font-size: 9px; color: #666; }

        .summary-box {
            display: flex;
            gap: 20px;
            padding: 8px 12px;
            margin-bottom: 10px;
            background: #f0f4ff;
            border: 1px solid #c7d2fe;
            border-radius: 4px;
        }

        .summary-item label { font-size: 8px; color: #666; display: block; text-transform: uppercase; letter-spacing: 0.5px; }
        .summary-item .value { font-size: 13px; font-weight: bold; color: #1e3a5f; }
        .summary-item .value.green { color: #16a34a; }
        .summary-item .value.red { color: #dc2626; }
        .summary-item .value.orange { color: #ea580c; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
        }

        thead th {
            background: #1e293b;
            color: #fff;
            padding: 5px 4px;
            text-align: left;
            font-weight: 600;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            white-space: nowrap;
        }

        thead th.text-right { text-align: right; }
        thead th.text-center { text-align: center; }

        tbody td {
            padding: 3px 4px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .row-dispatch { background: #f8fafc; }
        .row-dispatch td { font-weight: 600; border-bottom: 1px solid #cbd5e1; }

        .row-invoice td { color: #334155; }
        .row-invoice .invoice-label { padding-left: 12px; font-weight: 500; color: #059669; }
        .row-invoice .so-label { color: #6b7280; font-size: 8px; }

        .row-sku td { color: #475569; }
        .row-sku .sku-cell { padding-left: 24px; }
        .row-sku .sku-code { font-family: 'Consolas', monospace; font-size: 8px; }
        .row-sku .business-info { font-size: 7px; color: #94a3b8; margin-top: 1px; }
        .row-sku .mismatch { color: #dc2626; font-weight: bold; }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: 'Consolas', monospace; }

        .text-blue { color: #2563eb; }
        .text-orange { color: #ea580c; }
        .text-green { color: #16a34a; }
        .text-red { color: #dc2626; }
        .text-yellow { color: #b45309; }

        .row-subtotal {
            background: #f1f5f9;
            border-top: 2px solid #94a3b8;
            border-bottom: 2px solid #94a3b8;
        }
        .row-subtotal td { font-weight: bold; font-size: 8.5px; padding: 4px; }

        .footer {
            margin-top: 10px;
            padding-top: 5px;
            border-top: 1px solid #ccc;
            font-size: 8px;
            color: #999;
            display: flex;
            justify-content: space-between;
        }

        .no-print { margin-bottom: 10px; }
        .btn-print {
            padding: 8px 20px;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }
        .btn-print:hover { background: #1d4ed8; }
        .btn-back {
            padding: 8px 20px;
            background: #6b7280;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            margin-left: 8px;
            text-decoration: none;
        }
        .btn-back:hover { background: #4b5563; }

        @media print {
            .no-print { display: none !important; }
            body { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            thead th { background: #1e293b !important; color: #fff !important; -webkit-print-color-adjust: exact !important; }
            .summary-box { background: #f0f4ff !important; -webkit-print-color-adjust: exact !important; }
            .row-dispatch { background: #f8fafc !important; -webkit-print-color-adjust: exact !important; }
            .row-subtotal { background: #f1f5f9 !important; -webkit-print-color-adjust: exact !important; }
            .text-blue { color: #2563eb !important; }
            .text-orange { color: #ea580c !important; }
            .text-green { color: #16a34a !important; }
            .text-red { color: #dc2626 !important; }
            .text-yellow { color: #b45309 !important; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak</button>
        <a class="btn-back" href="{{ url()->previous() }}">← Kembali</a>
    </div>

    <div class="header">
        <div class="header-left">
            <h1>SKU History Report</h1>
            <p>{{ $record->inv_out_code }} &mdash; BKB: {{ $record->BKB_code }}</p>
        </div>
        <div class="header-right">
            <div>Tanggal Cetak: {{ now()->format('d/m/Y H:i') }}</div>
            <div>Periode: {{ $record->rec_dateupdate ? \Carbon\Carbon::parse($record->rec_dateupdate)->format('d/m/Y') : '-' }}</div>
        </div>
    </div>

    {{-- Summary Totals --}}
    @if(!empty($totals))
    <div class="summary-box">
        <div class="summary-item">
            <label>Total SKU</label>
            <div class="value">{{ $totals['sku_count'] }}</div>
        </div>
        <div class="summary-item">
            <label>Total Jual (Invoice)</label>
            <div class="value green">Rp {{ number_format($totals['total_net_value'], 0, ',', '.') }}</div>
        </div>
        <div class="summary-item">
            <label>Total Beli (Master)</label>
            <div class="value orange">Rp {{ number_format($totals['total_harga_beli'], 0, ',', '.') }}</div>
        </div>
        <div class="summary-item">
            <label>Overall Margin</label>
            <div class="value {{ $totals['total_margin'] >= 0 ? 'green' : 'red' }}">
                {{ number_format($totals['total_margin'], 2) }}%
            </div>
        </div>
    </div>
    @endif

    {{-- Data Table --}}
    <table>
        <thead>
            <tr>
                <th>Inv Out Code</th>
                <th>Dispatch</th>
                <th>Invoice</th>
                <th>SO Number</th>
                <th>Business & SKU</th>
                <th>Description</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Harga Jual</th>
                <th class="text-right">Harga Beli</th>
                <th class="text-right">Total Jual</th>
                <th class="text-right">Total Beli</th>
                <th class="text-right">Margin %</th>
            </tr>
        </thead>
        <tbody>
            @foreach($hierarchy as $invOutCode => $invData)
                @foreach($invData['dispatches'] as $dispatchCode => $dispatchData)
                    {{-- Dispatch Row --}}
                    <tr class="row-dispatch">
                        <td class="font-mono">{{ $invOutCode }}</td>
                        <td class="font-mono">{{ $dispatchCode }}</td>
                        <td colspan="10"></td>
                    </tr>

                    @foreach($dispatchData['invoices'] ?? [] as $invoiceNumber => $invoiceData)
                        {{-- Invoice Row --}}
                        <tr class="row-invoice">
                            <td></td>
                            <td></td>
                            <td class="invoice-label">{{ $invoiceNumber }}</td>
                            <td class="so-label">{{ $invoiceData['sales_order_number'] ?? '-' }}</td>
                            <td colspan="8"></td>
                        </tr>

                        {{-- SKU Rows --}}
                        @foreach($invoiceData['skus'] ?? [] as $sku)
                            @php
                                $marginClass = '';
                                if ($sku['margin'] !== null) {
                                    if ($sku['margin'] < 0) $marginClass = 'text-red';
                                    elseif ($sku['margin'] < 10) $marginClass = 'text-yellow';
                                    else $marginClass = 'text-green';
                                }
                            @endphp
                            <tr class="row-sku">
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td class="sku-cell">
                                    <div class="sku-code">{{ $sku['sku'] }}</div>
                                    <div class="business-info">
                                        Inv: {{ $sku['business_invoice'] ?? '-' }} | Master: {{ $sku['business_master'] ?? '-' }}
                                        @if(($sku['business_invoice'] ?? '') !== ($sku['business_master'] ?? ''))
                                            <span class="mismatch">⚠ Mismatch</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ $sku['description'] }}</td>
                                <td class="text-center">{{ number_format($sku['qty'], 0) }} {{ $sku['unit'] }}</td>
                                <td class="text-right">Rp {{ number_format($sku['unit_price_invoice'], 0, ',', '.') }}</td>
                                <td class="text-right">Rp {{ number_format($sku['harga_beli_pcs'], 0, ',', '.') }}</td>
                                <td class="text-right text-blue">Rp {{ number_format($sku['net_value'], 0, ',', '.') }}</td>
                                <td class="text-right text-orange">Rp {{ number_format($sku['total_harga_beli'], 0, ',', '.') }}</td>
                                <td class="text-right {{ $marginClass }}">
                                    @if($sku['margin'] !== null)
                                        {{ number_format($sku['margin'], 2) }}%
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach

                        {{-- Invoice Subtotal --}}
                        @php $invTotals = $invoiceData['invoice_totals'] ?? []; @endphp
                        @if(!empty($invTotals) && ($invTotals['sku_count'] ?? 0) > 0)
                            @php
                                $invMarginClass = '';
                                if ($invTotals['total_margin'] < 0) $invMarginClass = 'text-red';
                                elseif ($invTotals['total_margin'] < 10) $invMarginClass = 'text-yellow';
                                else $invMarginClass = 'text-green';
                            @endphp
                            <tr class="row-subtotal">
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td colspan="4" style="text-align: right;">
                                    Subtotal {{ $invoiceNumber }} ({{ $invTotals['sku_count'] }} SKU)
                                </td>
                                <td></td>
                                <td class="text-right text-blue">Rp {{ number_format($invTotals['total_net_value'], 0, ',', '.') }}</td>
                                <td class="text-right text-orange">Rp {{ number_format($invTotals['total_harga_beli'], 0, ',', '.') }}</td>
                                <td class="text-right {{ $invMarginClass }}">{{ number_format($invTotals['total_margin'], 2) }}%</td>
                            </tr>
                        @endif
                    @endforeach
                @endforeach
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <span>DOME System &mdash; SKU History Report</span>
        <span>{{ $record->inv_out_code }}</span>
    </div>

    <script>
        // Auto-print on load
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>
