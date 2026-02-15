<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>COGS Check History Report</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #1f2937;
            background: #f3f4f6;
            padding: 20px;
        }
        .email-container {
            max-width: 650px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #db2777 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
        }
        .header::after {
            content: '';
            position: absolute;
            bottom: -20px;
            left: 0;
            right: 0;
            height: 20px;
            background: white;
            border-radius: 50% 50% 0 0 / 100% 100% 0 0;
        }
        .header-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-bottom: 15px;
            backdrop-filter: blur(10px);
        }
        .header h1 {
            font-size: 28px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.5px;
        }
        .header p {
            margin: 8px 0 0 0;
            opacity: 0.9;
            font-size: 15px;
        }
        .content {
            padding: 40px 30px 30px;
        }
        .greeting {
            font-size: 18px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 15px;
        }
        .intro-text {
            color: #4b5563;
            margin-bottom: 25px;
            font-size: 15px;
        }
        .info-card {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 25px;
            margin: 25px 0;
            position: relative;
            overflow: hidden;
        }
        .info-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, #4f46e5 0%, #7c3aed 100%);
        }
        .info-card-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            color: #6b7280;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: #6b7280;
            font-size: 14px;
            display: flex;
            align-items: center;
        }
        .info-label::before {
            content: '•';
            color: #4f46e5;
            font-weight: bold;
            margin-right: 8px;
            font-size: 18px;
        }
        .info-value {
            font-weight: 600;
            color: #111827;
            font-size: 14px;
        }
        .attachment-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 2px solid #fbbf24;
            border-radius: 10px;
            padding: 20px;
            margin: 25px 0;
            position: relative;
        }
        .attachment-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        .attachment-icon {
            width: 40px;
            height: 40px;
            background: #f59e0b;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-right: 12px;
            color: white;
        }
        .attachment-title {
            font-size: 16px;
            font-weight: 700;
            color: #92400e;
        }
        .feature-list {
            margin: 15px 0;
            padding-left: 0;
            list-style: none;
        }
        .feature-list li {
            padding: 8px 0;
            padding-left: 28px;
            position: relative;
            color: #92400e;
            font-size: 14px;
        }
        .feature-list li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: #f59e0b;
            font-weight: bold;
            font-size: 16px;
        }
        .instructions-box {
            background: #eff6ff;
            border: 2px solid #3b82f6;
            border-radius: 10px;
            padding: 20px;
            margin: 25px 0;
        }
        .instructions-title {
            font-size: 16px;
            font-weight: 700;
            color: #1e40af;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
        }
        .instructions-title::before {
            content: '💡';
            margin-right: 8px;
            font-size: 20px;
        }
        .instructions-list {
            margin: 0;
            padding-left: 20px;
            color: #1e40af;
        }
        .instructions-list li {
            padding: 6px 0;
            font-size: 14px;
        }
        .divider {
            height: 1px;
            background: linear-gradient(90deg, transparent 0%, #e5e7eb 50%, transparent 100%);
            margin: 30px 0;
        }
        .footer {
            background: #f9fafb;
            padding: 25px 30px;
            text-align: center;
            color: #6b7280;
            font-size: 13px;
        }
        .footer-logo {
            font-size: 20px;
            font-weight: 700;
            color: #4f46e5;
            margin-bottom: 8px;
        }
        .footer p {
            margin: 5px 0;
        }
        .footer-links {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            background: #dbeafe;
            color: #1e40af;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 8px;
        }
        @media only screen and (max-width: 600px) {
            body {
                padding: 10px;
            }
            .content {
                padding: 25px 20px;
            }
            .header {
                padding: 30px 20px;
            }
            .info-row {
                flex-direction: column;
            }
            .info-value {
                margin-top: 5px;
                padding-left: 22px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            <div class="header-icon">📊</div>
            <h1>COGS Check History Report</h1>
            <p>Laporan Harga Beli & Margin Produk</p>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="greeting">Halo! 👋</div>
            <p class="intro-text">
                Laporan <strong>COGS Check History</strong> yang Anda minta telah berhasil di-generate dan siap untuk dianalisis.
            </p>

            <!-- Info Card -->
            <div class="info-card">
                <div class="info-card-title">📅 Detail Laporan</div>
                <div class="info-row">
                    <span class="info-label">Periode Data</span>
                    <span class="info-value">{{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} - {{ \Carbon\Carbon::parse($dateUntil)->format('d M Y') }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tanggal Generate</span>
                    <span class="info-value">{{ now()->format('d M Y, H:i:s') }} WIB</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Format File</span>
                    <span class="info-value">CSV<span class="badge">Excel Ready</span></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Status</span>
                    <span class="info-value" style="color: #059669;">✓ Siap Digunakan</span>
                </div>
            </div>

            <!-- Attachment Box -->
            <div class="attachment-box">
                <div class="attachment-header">
                    <div class="attachment-icon">📎</div>
                    <div class="attachment-title">File CSV Terlampir</div>
                </div>
                <p style="color: #92400e; font-size: 14px; margin-bottom: 12px;">
                    File berisi data lengkap analisis COGS dengan informasi berikut:
                </p>
                <ul class="feature-list">
                    <li>Inv Out Code, BKB Code & Dispatch Code</li>
                    <li>SO Number & Invoice Number</li>
                    <li>SKU Code, Product Description & Quantity</li>
                    <li>Harga Jual per Unit (dari Invoice)</li>
                    <li>Harga Beli per Unit (dari Master Product)</li>
                    <li>Kalkulasi Margin per SKU & per Invoice</li>
                    <li>Subtotal otomatis per Invoice Number</li>
                </ul>
            </div>

            <!-- Instructions -->
            <div class="instructions-box">
                <div class="instructions-title">Cara Membuka File</div>
                <ol class="instructions-list">
                    <li>Download file CSV yang terlampir di bawah email ini</li>
                    <li>Buka dengan <strong>Microsoft Excel</strong> atau <strong>Google Sheets</strong></li>
                    <li>File sudah compatible UTF-8 (mendukung karakter Indonesia)</li>
                    <li>Gunakan fitur sort/filter Excel untuk analisis lebih detail</li>
                </ol>
            </div>

            <div class="divider"></div>

            <p style="color: #6b7280; font-size: 14px; text-align: center;">
                Jika ada pertanyaan atau memerlukan bantuan, silakan hubungi tim IT Support.
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-logo">DOME System</div>
            <p style="font-weight: 600;">Distribution Order Management Executable</p>
            <div class="footer-links">
                <p>Email ini dikirim secara otomatis oleh sistem.</p>
                <p style="color: #9ca3af; font-size: 12px; margin-top: 8px;">
                    © {{ now()->year }} Tirta Group. All rights reserved.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
