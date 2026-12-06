<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirme seu endereço de e-mail — SIGEVETEC</title>
</head>
<body style="margin:0;background:#f4f7fb;color:#172033;font-family:Arial,Helvetica,sans-serif;line-height:1.6;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f7fb;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background:#111827;padding:28px 32px;color:#ffffff;">
                            <div style="font-size:22px;font-weight:700;letter-spacing:.02em;">SIGEVETEC</div>
                            <div style="margin-top:6px;font-size:13px;color:#cbd5e1;">Sistema de Gestão e Verificação Técnica</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <h1 style="margin:0 0 18px;font-size:24px;line-height:1.25;color:#111827;">Confirme seu endereço de e-mail</h1>
                            <p style="margin:0 0 14px;">Olá, {{ $user->name }}.</p>
                            <p style="margin:0 0 14px;">Recebemos um cadastro no SIGEVETEC usando este endereço de e-mail. Para concluir a ativação da sua conta, confirme que este endereço pertence a você.</p>
                            <p style="margin:28px 0;text-align:center;">
                                <a href="{{ $verificationUrl }}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;padding:13px 24px;font-weight:700;">Confirmar e-mail</a>
                            </p>
                            <p style="margin:0 0 10px;font-size:14px;color:#475569;">Se o botão não funcionar, copie e cole este endereço no navegador:</p>
                            <p style="margin:0 0 18px;word-break:break-all;font-size:13px;color:#2563eb;">{{ $verificationUrl }}</p>
                            <p style="margin:0;font-size:14px;color:#475569;">Este link é válido por {{ $expirationMinutes }} minutos. Se você não realizou este cadastro, ignore esta mensagem.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="border-top:1px solid #e5e7eb;padding:20px 32px;color:#64748b;font-size:12px;">
                            Mensagem automática do SIGEVETEC. Não responda a este e-mail.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>