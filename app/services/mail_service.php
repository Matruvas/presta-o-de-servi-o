<?php

declare(strict_types=1);

function sendPasswordResetEmail(string $recipientEmail, string $recipientName, string $resetUrl): void
{
    $host = (string) envValue('SMTP_HOST', '');
    $port = (int) envValue('SMTP_PORT', 587);
    $username = (string) envValue('SMTP_USERNAME', '');
    $password = (string) envValue('SMTP_PASSWORD', '');
    $encryption = strtolower((string) envValue('SMTP_ENCRYPTION', 'tls'));
    $fromAddress = (string) envValue('SMTP_FROM_ADDRESS', '');
    $fromName = (string) envValue('SMTP_FROM_NAME', envValue('APP_NAME', 'Prestadores Locais'));

    if (
        $host === ''
        || $port < 1
        || $port > 65535
        || $username === ''
        || $password === ''
        || !in_array($encryption, ['tls', 'ssl'], true)
        || filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false
        || filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) === false
        || preg_match('/[\r\n]/', $host . $username . $fromAddress . $fromName) === 1
    ) {
        throw new RuntimeException('Configuracao SMTP invalida ou incompleta.');
    }

    $scheme = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
            'SNI_enabled' => true,
        ],
    ]);

    $socket = stream_socket_client(
        $scheme . $host . ':' . $port,
        $errorNumber,
        $errorMessage,
        15,
        STREAM_CLIENT_CONNECT,
        $context
    );

    if (!is_resource($socket)) {
        throw new RuntimeException('Nao foi possivel conectar ao servidor SMTP: ' . $errorMessage, $errorNumber);
    }

    stream_set_timeout($socket, 15);

    try {
        expectSmtpResponse($socket, [220]);
        $domain = (string) parse_url((string) envValue('APP_BASE_URL', ''), PHP_URL_HOST);
        $domain = $domain !== '' ? $domain : 'localhost';

        smtpCommand($socket, 'EHLO ' . $domain, [250]);

        if ($encryption === 'tls') {
            smtpCommand($socket, 'STARTTLS', [220]);

            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Nao foi possivel iniciar TLS no servidor SMTP.');
            }

            smtpCommand($socket, 'EHLO ' . $domain, [250]);
        }

        smtpCommand($socket, 'AUTH LOGIN', [334]);
        smtpCommand($socket, base64_encode($username), [334]);
        smtpCommand($socket, base64_encode($password), [235]);
        smtpCommand($socket, 'MAIL FROM:<' . $fromAddress . '>', [250]);
        smtpCommand($socket, 'RCPT TO:<' . $recipientEmail . '>', [250, 251, 252]);
        smtpCommand($socket, 'DATA', [354]);

        $subject = '=?UTF-8?B?' . base64_encode('Redefinicao de senha') . '?=';
        $body = "Ola, {$recipientName}.\r\n\r\n";
        $body .= "Recebemos uma solicitacao para redefinir a senha da sua conta.\r\n";
        $body .= "Use o link abaixo em ate 1 hora. Ele pode ser utilizado uma unica vez:\r\n\r\n";
        $body .= $resetUrl . "\r\n\r\n";
        $body .= "Se voce nao solicitou esta alteracao, ignore esta mensagem.\r\n";

        $message = [
            'Date: ' . date(DATE_RFC2822),
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromAddress . '>',
            'To: =?UTF-8?B?' . base64_encode($recipientName) . '?= <' . $recipientEmail . '>',
            'Subject: ' . $subject,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            '',
            rtrim(str_replace(["\r\n", "\r", "\n"], "\r\n", $body)),
        ];
        $payload = implode("\r\n", $message);
        $payload = preg_replace('/(^|\r\n)\./', '$1..', $payload);

        if (!is_string($payload) || fwrite($socket, $payload . "\r\n.\r\n") === false) {
            throw new RuntimeException('Nao foi possivel transmitir a mensagem SMTP.');
        }

        expectSmtpResponse($socket, [250]);
        smtpCommand($socket, 'QUIT', [221]);
    } finally {
        fclose($socket);
    }
}

function smtpCommand($socket, string $command, array $expectedCodes): string
{
    if (fwrite($socket, $command . "\r\n") === false) {
        throw new RuntimeException('Falha ao enviar comando SMTP.');
    }

    return expectSmtpResponse($socket, $expectedCodes);
}

function expectSmtpResponse($socket, array $expectedCodes): string
{
    $response = '';

    do {
        $line = fgets($socket, 1024);
        if ($line === false) {
            $metadata = stream_get_meta_data($socket);
            throw new RuntimeException(
                !empty($metadata['timed_out'])
                    ? 'Tempo limite aguardando resposta SMTP.'
                    : 'Conexao SMTP encerrada antes da resposta.'
            );
        }

        $response .= $line;
    } while (isset($line[3]) && $line[3] === '-');

    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException('O servidor SMTP rejeitou uma etapa do envio (codigo ' . $code . ').');
    }

    return $response;
}
