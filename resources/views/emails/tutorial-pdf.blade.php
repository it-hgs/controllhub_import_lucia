<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutorial Import DOME</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f3f4f6;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background-color: #ffffff;">
        <!-- Header with Gradient -->
        <tr>
            <td style="background: linear-gradient(135deg, #3b82f6 0%, #1e40af 50%, #1e3a8a 100%); padding: 40px 30px; text-align: center;">
                <div style="font-size: 48px; margin-bottom: 10px;">📚</div>
                <h1 style="color: #ffffff; font-size: 24px; margin: 0 0 10px 0; font-weight: 700;">
                    Tutorial Import Vendor
                </h1>
                <p style="color: #bfdbfe; font-size: 14px; margin: 0;">
                    Panduan Lengkap Sistem DOME
                </p>
            </td>
        </tr>
        
        <!-- Main Content -->
        <tr>
            <td style="padding: 40px 30px;">
                <p style="color: #374151; font-size: 15px; line-height: 1.6; margin: 0 0 20px 0;">
                    Halo! 👋
                </p>
                
                <p style="color: #374151; font-size: 15px; line-height: 1.6; margin: 0 0 25px 0;">
                    Berikut kami lampirkan <strong>Tutorial Lengkap Sistem Import Vendor ke RCM</strong> dalam format PDF. 
                    Panduan ini berisi langkah-langkah detail untuk memproses Sales Order dari vendor hingga terkirim ke sistem RCM.
                </p>
                
                <!-- PDF Attachment Box -->
                <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f0f9ff; border: 2px solid #3b82f6; border-radius: 12px; margin-bottom: 25px;">
                    <tr>
                        <td style="padding: 25px;">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td width="60" style="vertical-align: top;">
                                        <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #3b82f6, #1e40af); border-radius: 10px; text-align: center; line-height: 50px;">
                                            <span style="font-size: 24px;">📄</span>
                                        </div>
                                    </td>
                                    <td style="vertical-align: top; padding-left: 15px;">
                                        <h3 style="color: #1e40af; font-size: 16px; margin: 0 0 5px 0;">
                                            tutorial-import-dome.pdf
                                        </h3>
                                        <p style="color: #6b7280; font-size: 13px; margin: 0;">
                                            Panduan lengkap 6 langkah + FAQ
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
                
                <!-- Content Summary -->
                <div style="background-color: #f9fafb; border-radius: 8px; padding: 20px; margin-bottom: 25px;">
                    <h3 style="color: #1f2937; font-size: 14px; margin: 0 0 15px 0;">
                        📋 Isi Panduan:
                    </h3>
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="padding: 5px 0;">
                                <span style="display: inline-block; width: 20px; height: 20px; background: #3b82f6; color: white; border-radius: 50%; text-align: center; line-height: 20px; font-size: 11px; margin-right: 10px;">1</span>
                                <span style="color: #4b5563; font-size: 13px;">Import CSV Vendor (Header & Detail)</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 5px 0;">
                                <span style="display: inline-block; width: 20px; height: 20px; background: #3b82f6; color: white; border-radius: 50%; text-align: center; line-height: 20px; font-size: 11px; margin-right: 10px;">2</span>
                                <span style="color: #4b5563; font-size: 13px;">Validasi Data Otomatis</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 5px 0;">
                                <span style="display: inline-block; width: 20px; height: 20px; background: #3b82f6; color: white; border-radius: 50%; text-align: center; line-height: 20px; font-size: 11px; margin-right: 10px;">3</span>
                                <span style="color: #4b5563; font-size: 13px;">Review & Perbaiki Data Bermasalah</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 5px 0;">
                                <span style="display: inline-block; width: 20px; height: 20px; background: #3b82f6; color: white; border-radius: 50%; text-align: center; line-height: 20px; font-size: 11px; margin-right: 10px;">4</span>
                                <span style="color: #4b5563; font-size: 13px;">Pilih SO untuk Draft Siap Kirim</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 5px 0;">
                                <span style="display: inline-block; width: 20px; height: 20px; background: #3b82f6; color: white; border-radius: 50%; text-align: center; line-height: 20px; font-size: 11px; margin-right: 10px;">5</span>
                                <span style="color: #4b5563; font-size: 13px;">Verifikasi dan Lock Invoice</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 5px 0;">
                                <span style="display: inline-block; width: 20px; height: 20px; background: #3b82f6; color: white; border-radius: 50%; text-align: center; line-height: 20px; font-size: 11px; margin-right: 10px;">6</span>
                                <span style="color: #4b5563; font-size: 13px;">Kirim ke SQL Server RCM</span>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0 0 0;">
                                <span style="display: inline-block; width: 20px; height: 20px; background: #f59e0b; color: white; border-radius: 50%; text-align: center; line-height: 20px; font-size: 11px; margin-right: 10px;">❓</span>
                                <span style="color: #4b5563; font-size: 13px;">FAQ (13 Pertanyaan Umum)</span>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <p style="color: #374151; font-size: 15px; line-height: 1.6; margin: 0;">
                    Jika ada pertanyaan, silakan hubungi tim IT atau balas email ini.
                </p>
            </td>
        </tr>
        
        <!-- Footer -->
        <tr>
            <td style="background-color: #1f2937; padding: 30px; text-align: center;">
                <p style="color: #9ca3af; font-size: 12px; margin: 0 0 5px 0;">
                    <strong style="color: #60a5fa;">DOME</strong> - Distribution Order Management Executable
                </p>
                <p style="color: #6b7280; font-size: 11px; margin: 0;">
                    © {{ date('Y') }} PT Tirta Investama. All rights reserved.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
