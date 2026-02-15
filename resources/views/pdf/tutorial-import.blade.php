<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Tutorial Sistem Import Vendor ke RCM - DOME</title>
    <style>
        @page {
            margin: 20mm 15mm;
        }
        
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.6;
            color: #1f2937;
        }
        
        .header {
            text-align: center;
            padding: 25px 0;
            border-bottom: 3px solid #2563eb;
            margin-bottom: 30px;
            background-color: #f8fafc;
        }
        
        .header h1 {
            color: #1e40af;
            font-size: 24px;
            margin: 0 0 8px 0;
            font-weight: bold;
        }
        
        .header .subtitle {
            color: #64748b;
            font-size: 13px;
            margin: 0 0 10px 0;
        }
        
        .header .dome-badge {
            display: inline-block;
            background-color: #1e40af;
            color: white;
            padding: 6px 20px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        
        .step {
            margin-bottom: 25px;
            page-break-inside: avoid;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .step-header {
            padding: 15px 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .step-header.success {
            background-color: #f0fdf4;
            border-left: 5px solid #22c55e;
        }
        
        .step-header.warning {
            background-color: #fffbeb;
            border-left: 5px solid #f59e0b;
        }
        
        .step-header.info {
            background-color: #eff6ff;
            border-left: 5px solid #3b82f6;
        }
        
        .step-header.primary {
            background-color: #faf5ff;
            border-left: 5px solid #8b5cf6;
        }
        
        .step-number {
            display: inline-block;
            background-color: #1e40af;
            color: white;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            text-align: center;
            line-height: 28px;
            font-weight: bold;
            font-size: 14px;
            margin-right: 12px;
        }
        
        .step-title {
            font-size: 15px;
            font-weight: bold;
            color: #1e3a5f;
        }
        
        .step-description {
            color: #64748b;
            font-size: 11px;
            margin-top: 5px;
            margin-left: 40px;
        }
        
        .step-content {
            padding: 15px 20px;
            background-color: #ffffff;
        }
        
        .detail-list {
            margin: 0;
            padding-left: 20px;
        }
        
        .detail-list li {
            margin-bottom: 6px;
            color: #374151;
        }
        
        .tip-box {
            background-color: #fef9c3;
            border: 1px solid #fbbf24;
            border-radius: 6px;
            padding: 12px 15px;
            margin-top: 12px;
        }
        
        .tip-box-title {
            font-weight: bold;
            color: #92400e;
            font-size: 11px;
            margin-bottom: 8px;
        }
        
        .tip-box ul {
            margin: 0;
            padding-left: 18px;
        }
        
        .tip-box li {
            font-size: 10px;
            color: #78350f;
            margin-bottom: 4px;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 9px;
            font-weight: bold;
        }
        
        .badge-red {
            background-color: #fee2e2;
            color: #dc2626;
        }
        
        .badge-yellow {
            background-color: #fef3c7;
            color: #d97706;
        }
        
        .badge-green {
            background-color: #dcfce7;
            color: #16a34a;
        }
        
        .badge-orange {
            background-color: #ffedd5;
            color: #ea580c;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        .faq-section {
            margin-top: 30px;
        }
        
        .faq-title {
            font-size: 18px;
            font-weight: bold;
            color: #1e40af;
            border-bottom: 3px solid #2563eb;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        .faq-item {
            margin-bottom: 18px;
            page-break-inside: avoid;
            border-left: 3px solid #e2e8f0;
            padding-left: 15px;
        }
        
        .faq-question {
            font-weight: bold;
            color: #1f2937;
            font-size: 12px;
            margin-bottom: 6px;
        }
        
        .faq-answer {
            color: #4b5563;
            font-size: 11px;
        }
        
        .footer {
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
            padding: 20px 0;
            border-top: 1px solid #e5e7eb;
            margin-top: 30px;
        }
        
        code {
            background-color: #f1f5f9;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 9px;
            color: #0f172a;
        }
        
        hr {
            border: none;
            border-top: 1px dashed #cbd5e1;
            margin: 10px 0;
        }
        
        .text-red { color: #dc2626; }
        .text-green { color: #16a34a; }
        .font-bold { font-weight: bold; }
        
        .check { color: #22c55e; }
        .cross { color: #ef4444; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Tutorial Sistem Import Vendor ke RCM</h1>
        <div class="subtitle">Panduan Lengkap Proses Import Sales Order</div>
        <div class="dome-badge">DOME - Distribution Order Management Executable</div>
    </div>
    
    @foreach($steps as $step)
    <div class="step">
        <div class="step-header {{ $step['color'] }}">
            <span class="step-number">{{ $step['number'] }}</span>
            <span class="step-title">{{ $step['title'] }}</span>
            <div class="step-description">{{ $step['description'] }}</div>
        </div>
        
        <div class="step-content">
            <ul class="detail-list">
                @foreach($step['details'] as $detail)
                <li>{!! $detail !!}</li>
                @endforeach
            </ul>
            
            @if(!empty($step['tips']))
            <div class="tip-box">
                <div class="tip-box-title">TIPS:</div>
                <ul>
                    @foreach($step['tips'] as $tip)
                    <li>{!! $tip !!}</li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
    </div>
    @endforeach
    
    <div class="page-break"></div>
    
    <div class="faq-section">
        <div class="faq-title">Frequently Asked Questions (FAQ)</div>
        
        @foreach($faqs as $index => $faq)
        <div class="faq-item">
            <div class="faq-question">{{ $index + 1 }}. {{ $faq['question'] }}</div>
            <div class="faq-answer">{{ $faq['answer'] }}</div>
        </div>
        @endforeach
    </div>
    
    <div class="footer">
        <p><strong>DOME System</strong> - Tutorial Import v1.0</p>
        <p>Generated: {{ now()->format('d M Y H:i') }} | PT Tirta Investama {{ date('Y') }}</p>
    </div>
</body>
</html>
