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
    <body style="margin:0;padding:0;background:#f5f9f6;color:#111b16;font-family:Arial,Helvetica,sans-serif;">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#f5f9f6" style="background:#f5f9f6;">
            <tr><td align="center" style="padding:28px 14px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#ffffff" style="max-width:540px;table-layout:fixed;background:#ffffff;border:1px solid #dde6e1;border-radius:18px;">
                    <tr><td align="center" bgcolor="#edf8f2" style="padding:24px 20px;background:#edf8f2;border-bottom:1px solid #dde6e1;border-radius:17px 17px 0 0;">
                        <div style="font:italic 900 36px/1 Arial,Helvetica,sans-serif;letter-spacing:-2px;color:#081b32;">FacePaw<img src="{$pin}" width="22" height="22" alt="" style="margin-left:7px;vertical-align:top;border:0;"></div>
                        <div style="margin-top:7px;color:#176884;font-size:11px;font-weight:bold;letter-spacing:.7px;text-transform:uppercase;">{$lema}</div>
                    </td></tr>
                    <tr><td align="center" style="padding:30px 24px 24px;">
                        <h1 style="margin:0 0 10px;color:#111b16;font-size:28px;line-height:1.2;letter-spacing:-.5px;">{$titulo}</h1>
                        <p style="margin:0 0 22px;color:#607068;font-size:16px;line-height:1.55;">{$instruccion}</p>
                        <table role="presentation" align="center" cellspacing="0" cellpadding="0"><tr>
                            <td align="center" bgcolor="#c5e8d4" style="background:#c5e8d4;border:1px solid #a8d4bc;border-radius:12px;">
                                <a href="{$url}" style="display:inline-block;padding:14px 20px;color:#0d5c34;font-size:16px;line-height:1.25;font-weight:bold;text-decoration:none;">{$boton}</a>
                            </td>
                        </tr></table>
                        <p style="margin:16px 0 0;color:#607068;font-size:14px;line-height:1.5;">{$vigencia}</p>
                    </td></tr>
                    <tr><td bgcolor="#f5f9f6" style="padding:18px 24px 20px;background:#f5f9f6;border-top:1px solid #dde6e1;border-radius:0 0 17px 17px;color:#607068;font-size:13px;line-height:1.55;overflow-wrap:anywhere;">
                        <p style="margin:0 0 6px;">{$alternativa}</p>
                        <a href="{$url}" style="color:#157a47;word-break:break-all;overflow-wrap:anywhere;">{$url}</a>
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
