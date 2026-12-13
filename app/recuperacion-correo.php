<?php

function recuperacion_correo_html(string $enlace): string
{
    $url = h($enlace);
    $pin = h(recuperacion_base() . '/assets/facepaw-pin-correo.png');
    $idioma = h(idioma());
    $lema = h(tr('Conecta | Comparte | Ama'));
    $titulo = h(tr('Crea una nueva contraseña'));
    $instruccion = h(tr('Usa el botón para elegir una nueva contraseña para tu cuenta de FacePaw.'));
    $boton = h(tr('Cambiar mi contraseña'));
    $vigencia = h(tr('Este enlace vence en 15 minutos y se puede usar una sola vez.'));
    $alternativa = h(tr('Si el botón no funciona, copia y pega este enlace en tu navegador.'));
    $aviso = h(tr('Si no solicitaste este cambio, puedes ignorar el mensaje.'));

    return <<<HTML
    <!doctype html>
    <html lang="{$idioma}">
    <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{$titulo}</title></head>
    <body style="margin:0;padding:0;background:#eaf3f0;color:#102034;font-family:Arial,Helvetica,sans-serif;">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#eaf3f0" style="background:#eaf3f0;">
            <tr><td align="center" style="padding:28px 14px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#ffffff" style="max-width:540px;background:#ffffff;border:1px solid #d4e4de;border-top:5px solid #14624d;border-radius:18px;">
                    <tr><td style="padding:30px 24px 0;">
                        <div style="font:italic 900 36px/1 Arial,Helvetica,sans-serif;letter-spacing:-2px;color:#102034;">FacePaw<img src="{$pin}" width="22" height="22" alt="" style="margin-left:7px;vertical-align:top;border:0;"></div>
                        <div style="margin-top:6px;color:#17617a;font-size:10px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;">{$lema}</div>
                    </td></tr>
                    <tr><td style="padding:26px 24px 24px;">
                        <h1 style="margin:0 0 12px;font-size:28px;line-height:1.18;letter-spacing:-.5px;">{$titulo}</h1>
                        <p style="margin:0 0 22px;color:#425466;font-size:16px;line-height:1.55;">{$instruccion}</p>
                        <table role="presentation" cellspacing="0" cellpadding="0"><tr>
                            <td bgcolor="#14624d" style="background:#14624d;border-radius:10px;">
                                <a href="{$url}" style="display:inline-block;padding:15px 19px;border-radius:10px;background:#14624d;color:#ffffff;font-size:16px;font-weight:bold;text-decoration:none;">{$boton}</a>
                            </td>
                        </tr></table>
                        <p style="margin:20px 0 0;padding:12px 14px;border-radius:8px;background:#eaf5ef;color:#1b543f;font-size:14px;line-height:1.5;">{$vigencia}</p>
                    </td></tr>
                    <tr><td style="padding:18px 24px 24px;border-top:1px solid #dce8e4;color:#425466;font-size:13px;line-height:1.55;overflow-wrap:anywhere;">
                        <p style="margin:0 0 6px;">{$alternativa}</p>
                        <a href="{$url}" style="color:#14624d;word-break:break-all;overflow-wrap:anywhere;">{$url}</a>
                        <p style="margin:16px 0 0;">{$aviso}</p>
                    </td></tr>
                </table>
            </td></tr>
        </table>
    </body>
    </html>
    HTML;
}

function recuperacion_correo_mime(string $texto, string $html): array
{
    $limite = 'facepaw-' . bin2hex(random_bytes(16));
    $partes = [];
    foreach (['plain' => $texto, 'html' => $html] as $formato => $contenido) {
        $partes[] = implode("\r\n", [
            '--' . $limite,
            'Content-Type: text/' . $formato . '; charset=UTF-8',
            'Content-Transfer-Encoding: quoted-printable',
            '',
            quoted_printable_encode(preg_replace("/\r\n|\r|\n/", "\r\n", $contenido)),
        ]);
    }
    $partes[] = '--' . $limite . '--';
    return ['multipart/alternative; boundary="' . $limite . '"', implode("\r\n", $partes) . "\r\n"];
}
