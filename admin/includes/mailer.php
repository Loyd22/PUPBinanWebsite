<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Internal helper to bootstrap PHPMailer with configuration.
 */
function build_phpmailer(): array
{
    $configPath = __DIR__ . '/email_config.php';
    if (!file_exists($configPath)) {
        error_log('Mailer config missing at ' . $configPath);
        return [null, null];
    }

    $config = require $configPath;

    $autoload = __DIR__ . '/../../vendor/autoload.php';
    if (file_exists($autoload)) {
        require_once $autoload;
    }

    if (!class_exists(PHPMailer::class)) {
        error_log('PHPMailer not available. Run composer install.');
        return [null, $config];
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $config['smtp_host'] ?? '';
        $mail->SMTPAuth = true;
        $mail->Username = $config['smtp_username'] ?? '';
        $mail->Password = $config['smtp_password'] ?? '';
        if (!empty($config['smtp_encryption'])) {
            $mail->SMTPSecure = $config['smtp_encryption'];
        }
        $mail->Port = (int)($config['smtp_port'] ?? 587);
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($config['from_email'] ?? $config['smtp_username'] ?? '', $config['from_name'] ?? 'PUPBC Admin');
        return [$mail, $config];
    } catch (Exception $e) {
        error_log('Mailer init error: ' . $e->getMessage());
        return [null, $config];
    }
}

/**
 * Lightweight PHPMailer wrapper for admin credential emails.
 *
 * Credentials are loaded from admin/includes/email_config.php.
 * No secrets are hardcoded here—configure them in that file or via your loader.
 */
function send_temp_password_email(
    string $toEmail,
    string $username,
    string $tempPassword,
    string $loginUrl,
    ?string $toName = null,
    string $subject = 'PUPBC Admin Temporary Password'
): bool {
    [$mail, $config] = build_phpmailer();
    if (!$mail) {
        return false;
    }

    try {
        $mail->addAddress($toEmail, $toName ?? $username);

        $mail->isHTML(true);
        $mail->Subject = $subject;

        $cleanLoginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');
        $cleanUser = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
        $cleanPassword = htmlspecialchars($tempPassword, ENT_QUOTES, 'UTF-8');

        $mail->Body = "
            <p>Hello {$cleanUser},</p>
            <p>Your temporary administrator password has been generated.</p>
            <ul>
                <li><strong>Username:</strong> {$cleanUser}</li>
                <li><strong>Temporary Password:</strong> {$cleanPassword}</li>
            </ul>
            <p>Login here: <a href=\"{$cleanLoginUrl}\">{$cleanLoginUrl}</a></p>
            <p><strong>Important:</strong> You must change this password immediately after logging in.</p>
            <p>If you did not expect this email, please contact the Super Admin.</p>
        ";

        $mail->AltBody =
            "Hello {$username},\n\n" .
            "A temporary administrator password has been generated for your account.\n" .
            "Username: {$username}\n" .
            "Temporary Password: {$tempPassword}\n" .
            "Login: {$loginUrl}\n\n" .
            "Important: change this password immediately after logging in.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Send a 6-digit OTP for password reset.
 */
function send_reset_otp_email(
    string $toEmail,
    string $userLabel,
    string $otp,
    string $verifyUrl,
    ?string $toName = null,
    string $subject = 'Your PUPBC Admin password reset code'
): bool {
    [$mail, $config] = build_phpmailer();
    if (!$mail) {
        return false;
    }

    try {
        $mail->addAddress($toEmail, $toName ?? $userLabel);

        $mail->isHTML(true);
        $mail->Subject = $subject;

        $cleanOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
        $cleanUser = htmlspecialchars($userLabel, ENT_QUOTES, 'UTF-8');
        $cleanVerify = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');

        $mail->Body = "
            <p>Hello {$cleanUser},</p>
            <p>Use the one-time password (OTP) below to reset your PUPBC Admin account. It expires in 10 minutes.</p>
            <p style=\"font-size: 22px; letter-spacing: 6px; font-weight: 700;\">{$cleanOtp}</p>
            <p>Enter it here: <a href=\"{$cleanVerify}\">{$cleanVerify}</a></p>
            <p>If you didn't request this, you can ignore this email.</p>
        ";

        $mail->AltBody =
            "Hello {$userLabel},\n\n" .
            "Your one-time password (OTP) for resetting your PUPBC Admin account is: {$otp}\n" .
            "It expires in 10 minutes.\n" .
            "Enter it here: {$verifyUrl}\n\n" .
            "If you didn't request this, you can ignore this email.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer error: ' . $e->getMessage());
        return false;
    }
}
