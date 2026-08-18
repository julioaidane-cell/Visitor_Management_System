<?php

require_once __DIR__ . '/PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendOtpEmail($recipientEmail, $recipientName, $otpCode)
{
    if (!isNotificationEnabled('email_notifications')) {
        return false;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = SMTP_PORT;
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ];
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($recipientEmail, $recipientName);
        $mail->isHTML(true);
        $mail->Subject = 'Your OTP Code - Visitor Management System';

        $mailBody = "
            <p>Hello <strong>" . htmlspecialchars($recipientName) . "</strong>,</p>
            <p>We received a request to reset your password. Use the OTP code below to proceed:</p>
            <div style='text-align: center; margin: 30px 0;'>
                <div style='font-size: 36px; font-weight: bold; letter-spacing: 8px; color: #667eea; background: #f5f7fa; padding: 20px 40px; border-radius: 10px; display: inline-block;'>
                    " . htmlspecialchars($otpCode) . "
                </div>
            </div>
            <p>This code will expire in 10 minutes.</p>
            <p>If you did not request a password reset, please ignore this email.</p>
        ";

        $mail->Body = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; background: #f5f7fa; margin: 0; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center;">
            <h1 style="color: #fff; margin: 0; font-size: 24px;">Password Reset OTP</h1>
        </div>
        <div style="padding: 30px;">
            $mailBody
            <hr style="border: none; border-top: 1px solid #e0e0e0; margin: 20px 0;">
            <p style="color: #999; font-size: 12px; text-align: center;">
                Visitor Management System &bull; Automated Notification
            </p>
        </div>
    </div>
</body>
</html>
HTML;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer error: " . $e->getMessage());
        return false;
    }
}
