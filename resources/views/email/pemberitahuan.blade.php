{{-- Tabel dan gaya inline disengaja: Gmail dan Outlook mengabaikan sebagian besar CSS modern. Warna mengikuti app.css. --}}
@php($font = "font-family:Poppins,'Segoe UI',Arial,sans-serif;")
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $kepala }}</title>
    <style>
        @media (max-width: 480px) {
            .tepi { padding-left: 24px !important; padding-right: 24px !important; }
            .tombol { display: block !important; text-align: center !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f5f7fb;">
<div style="display:none;max-height:0;overflow:hidden;">{{ $keterangan }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f5f7fb">
<tr><td align="center" style="padding:32px 12px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width:580px;background-color:#ffffff;border:1px solid #e2e6f0;border-radius:12px;">
        <tr><td class="tepi" style="padding:28px 40px 0;">
            <table role="presentation" cellpadding="0" cellspacing="0"><tr>
                <td style="padding-right:14px;"><img src="{{ $message->embed(public_path('images/logo-email.png')) }}" width="37" height="56" alt="PTGM" style="display:block;border:0;"></td>
                <td style="{{ $font }}font-size:14px;line-height:20px;color:#5b6178;"><strong style="font-size:16px;color:#30318b;">JDIH PTGM</strong><br>PT Gresik Migas</td>
            </tr></table>
        </td></tr>
        <tr><td class="tepi" style="padding:28px 40px 24px;{{ $font }}color:#1b1c3f;">
            <h1 style="margin:0 0 12px;font-size:24px;line-height:32px;font-weight:600;color:#1b1c3f;">{{ $kepala }}</h1>
            @if ($nama)
                <p style="margin:0 0 4px;font-size:15px;line-height:24px;">Halo {{ $nama }},</p>
            @endif
            <p style="margin:0;font-size:15px;line-height:24px;">{{ $keterangan }}</p>
        </td></tr>
        @if ($judul)
            <tr><td class="tepi" bgcolor="#30318b" style="padding:26px 40px 26px 34px;background-color:#30318b;border-left:6px solid #00a2ea;{{ $font }}font-size:18px;line-height:27px;font-weight:600;color:#ffffff;word-break:break-word;">{{ $judul }}</td></tr>
        @endif
        @if ($rincian)
            <tr><td class="tepi" style="padding:20px 40px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                    @foreach ($rincian as $label => $nilai)
                        <tr>
                            <td width="96" valign="top" style="padding:5px 12px 5px 0;{{ $font }}font-size:14px;line-height:22px;color:#5b6178;">{{ $label }}</td>
                            <td valign="top" style="padding:5px 0;{{ $font }}font-size:14px;line-height:22px;color:#1b1c3f;">{{ $nilai }}</td>
                        </tr>
                    @endforeach
                </table>
            </td></tr>
        @endif
        @if ($catatan)
            <tr><td class="tepi" style="padding:20px 40px 0;{{ $font }}font-size:14px;line-height:22px;color:#1b1c3f;">
                <strong>Catatan</strong><br>{!! nl2br(e($catatan)) !!}
            </td></tr>
        @endif
        <tr><td class="tepi" style="padding:28px 40px 36px;">
            <a class="tombol" href="{{ $tautan }}" style="display:inline-block;padding:13px 26px;background-color:#30318b;border-radius:8px;{{ $font }}font-size:15px;line-height:22px;font-weight:600;color:#ffffff;text-decoration:none;">{{ $tombol }}</a>
            <p style="margin:20px 0 0;{{ $font }}font-size:13px;line-height:20px;color:#5b6178;">Tombol tidak berfungsi? Buka tautan ini:<br><a href="{{ $tautan }}" style="color:#0077b6;word-break:break-all;">{{ $tautan }}</a></p>
        </td></tr>
    </table>
    <p style="margin:20px 0 0;{{ $font }}font-size:12px;line-height:18px;color:#5b6178;">Email otomatis dari Jaringan Dokumentasi dan Informasi Hukum PT Gresik Migas.</p>
</td></tr>
</table>
</body>
</html>
