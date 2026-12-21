<?php
declare(strict_types=1);

/**
 * Envío de correo. Si hay SMTP configurado (cuenta de correo del cPanel) lo usa;
 * si no, usa mail() de PHP. Devuelve null si se envió o el mensaje de error.
 */
function send_mail(string $to, string $subject, string $body): ?string {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return 'Correo de destino inválido';
    $from = setting('correo_remitente') ?: ('no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $fromName = setting('correo_remitente_nombre', 'INETEC');
    $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    $html = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5;color:#222">' . nl2br(e($body)) . '</div>';
    $boundary = 'b' . bin2hex(random_bytes(8));
    $headers = [
        'From' => "$encName <$from>",
        'Reply-To' => $from,
        'MIME-Version' => '1.0',
        'Content-Type' => "multipart/alternative; boundary=\"$boundary\"",
        'Date' => date('r'),
        'Message-ID' => '<' . bin2hex(random_bytes(12)) . '@' . (explode('@', $from)[1] ?? 'localhost') . '>',
    ];
    $msg = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
         . chunk_split(base64_encode($body))
         . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
         . chunk_split(base64_encode($html)) . "--$boundary--\r\n";

    if (getenv('INETEC_MAIL_LOG')) { // modo pruebas: escribe a archivo
        file_put_contents(getenv('INETEC_MAIL_LOG'), "TO: $to\nSUBJECT: $subject\n$body\n-----\n", FILE_APPEND);
        return null;
    }
    $host = setting('smtp_host');
    if ($host) return smtp_send($host, (int)setting('smtp_puerto', '465'), setting('smtp_seguridad', 'ssl'), setting('smtp_usuario'), setting('smtp_clave'), $from, $to, $encSubject, $headers, $msg);

    $h = '';
    foreach ($headers as $k => $v) $h .= "$k: $v\r\n";
    return @mail($to, $encSubject, $msg, $h, '-f' . $from) ? null : 'mail() falló en el servidor';
}

function smtp_send(string $host, int $port, string $sec, string $user, string $pass, string $from, string $to, string $subject, array $headers, string $msg): ?string {
    $remote = ($sec === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) return "No se pudo conectar a SMTP: $errstr";
    stream_set_timeout($fp, 20);
    $read = function () use ($fp) { $data = ''; while (($line = fgets($fp, 515)) !== false) { $data .= $line; if (isset($line[3]) && $line[3] === ' ') break; } return $data; };
    $cmd = function (string $c, array $ok) use ($fp, $read) { if ($c !== '') fwrite($fp, $c . "\r\n"); $r = $read(); if (!in_array((int)substr($r, 0, 3), $ok, true)) throw new RuntimeException(trim($r)); return $r; };
    try {
        $cmd('', [220]);
        $ehlo = 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost');
        $cmd($ehlo, [250]);
        if ($sec === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('Falló STARTTLS');
            $cmd($ehlo, [250]);
        }
        if ($user !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($user), [334]);
            $cmd(base64_encode($pass), [235]);
        }
        $cmd("MAIL FROM:<$from>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $h = "To: <$to>\r\nSubject: $subject\r\n";
        foreach ($headers as $k => $v) $h .= "$k: $v\r\n";
        $data = preg_replace('/^\./m', '..', $h . "\r\n" . $msg);
        $cmd($data . "\r\n.", [250]);
        $cmd('QUIT', [221]);
        fclose($fp);
        return null;
    } catch (Throwable $ex) {
        @fclose($fp);
        return 'SMTP: ' . mb_substr($ex->getMessage(), 0, 300);
    }
}

/** Envía y registra el correo; devuelve null o el error. */
function send_and_log(?int $estudianteId, string $tipo, string $to, string $subject, string $body, ?int $usuarioId, ?int $cuotaId = null): ?string {
    $err = send_mail($to, $subject, $body);
    q('INSERT INTO correos (estudiante_id, cuota_id, tipo, destinatario, asunto, estado, error, usuario_id) VALUES (?,?,?,?,?,?,?,?)',
      [$estudianteId, $cuotaId, $tipo, $to, $subject, $err ? 'error' : 'enviado', $err, $usuarioId]);
    return $err;
}
