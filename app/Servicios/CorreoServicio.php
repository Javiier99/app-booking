<?php

declare(strict_types=1);

namespace App\Servicios;

use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

final class CorreoServicio
{
    public function configurado(array $config): bool
    {
        return trim((string) ($config['mail_address'] ?? '')) !== '';
    }

    public function enviar(array $config, string $destinatario, string $asunto, string $html, string $textoPlano = ''): bool
    {
        if (!$this->configurado($config)) {
            $this->logInterno('envio_omitido_sin_configuracion');
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            $mail->CharSet = 'UTF-8';
            $mail->isSMTP();
            $mail->Host = (string) ($config['mail_host'] ?? '');
            $mail->Port = (int) ($config['mail_port'] ?? 587);
            $mail->SMTPAuth = trim((string) ($config['mail_pass'] ?? '')) !== '';
            $mail->Username = (string) ($config['mail_address'] ?? '');
            $mail->Password = (string) ($config['mail_pass'] ?? '');

            $puerto = (int) ($config['mail_port'] ?? 587);
            if ($puerto === 465) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($puerto === 587) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            }

            $from = (string) ($config['mail_address'] ?? '');
            $fromName = (string) ($config['mail_from_name'] ?? 'MDR Nails');
            $mail->setFrom($from, $fromName);
            $mail->addAddress($destinatario);
            $mail->isHTML(true);
            $mail->Subject = $asunto;
            $mail->Body = $html;
            $mail->AltBody = $textoPlano !== '' ? $textoPlano : strip_tags($html);

            $mail->send();
            return true;
        } catch (Throwable $e) {
            $this->logInterno('envio_fallido');
            return false;
        }
    }

    private function logInterno(string $evento): void
    {
        $linea = '[' . date('Y-m-d H:i:s') . '] correo: ' . $evento . "\n";
        $dir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/app.log', $linea, FILE_APPEND | LOCK_EX);
    }
}
