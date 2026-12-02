<?php

// classes/Mail.php

use PHPMailer\PHPMailer\PHPMailer;

use PHPMailer\PHPMailer\Exception;


require __DIR__ . '/../libs/PHPMailer/src/Exception.php';
require __DIR__ . '/../libs/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../libs/PHPMailer/src/SMTP.php';


class Mail {

    private static function configure(PHPMailer $mail): void {
        $cfg = require __DIR__ . '/../config/mail.php';
        $mail->isSMTP();
        $mail->Host       = $cfg['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['username'];
        $mail->Password   = $cfg['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom($cfg['from_email'], $cfg['from_name']);
    }

    public static function sendApplicationUpdate(string $to, string $name, string $status, array $d): bool {
        $e    = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $nm   = $e($name);
        $job  = $e($d['job_title'] ?? '');
        $co   = $e($d['company_name'] ?? '');
        $note = !empty($d['reason'])
            ? "<p style='color:#555;'><strong>Note from employer:</strong> " . $e($d['reason']) . "</p>"
            : '';

        if ($status === 'interview') {
            $resched = ($d['old_status'] ?? '') === 'interview';
            $subject = ($resched ? 'Interview Rescheduled' : 'Interview Invitation') . " - {$d['job_title']}";
            $when    = $e(date('l, F j, Y \a\t g:i A', strtotime($d['interview_at'])));
            $notes   = !empty($d['interview_notes'])
                ? "<p style='margin:4px 0;'><strong>Reminders:</strong> " . $e($d['interview_notes']) . "</p>" : '';
            $contact = '';
            if (!empty($d['contact_person'])) {
                $contact = "<p style='margin:4px 0;'><strong>Contact:</strong> " . $e($d['contact_person'])
                    . (!empty($d['contact']) ? ' · ' . $e($d['contact']) : '') . "</p>";
            }
            $inner = "
                <p>Hi {$nm},</p>
                <p>" . ($resched ? 'Your interview has been rescheduled' : 'Congratulations! You have been invited to an interview') . " for <strong>{$job}</strong> at <strong>{$co}</strong>.</p>
                <div style='background:#FDF2F0;border-radius:8px;padding:14px 16px;margin:12px 0;'>
                  <p style='margin:4px 0;'><strong>When:</strong> {$when}</p>
                  <p style='margin:4px 0;'><strong>Where:</strong> " . $e($d['interview_loc']) . "</p>
                  {$notes}{$contact}
                </div>
                {$note}
                <p>Good luck!</p>";
        } elseif ($status === 'hired') {
            $subject = "Congratulations! You're hired - {$d['job_title']}";
            $inner   = "<p>Hi {$nm},</p>
                <p>Congratulations! <strong>{$co}</strong> has selected you for the position of <strong>{$job}</strong>.</p>
                {$note}
                <p>The employer will contact you regarding next steps.</p>";
        } elseif ($status === 'rejected') {
            $subject = "Update on your application - {$d['job_title']}";
            $inner   = "<p>Hi {$nm},</p>
                <p>Thank you for applying for <strong>{$job}</strong> at <strong>{$co}</strong>. After review, the employer has decided not to move forward with your application at this time.</p>
                {$note}
                <p>Don't be discouraged. Keep exploring other openings on SanTrabaho.</p>";
        } else {
            return false;
        }

        $body = "
          <div style='font-family:sans-serif;max-width:520px;margin:auto;padding:32px;border:1px solid #eee;border-radius:8px;color:#333;'>
            <h2 style='color:#C0392B;margin-bottom:8px;'>SanTrabaho</h2>
            {$inner}
            <hr style='border:none;border-top:1px solid #eee;margin:16px 0;'/>
            <p style='color:#aaa;font-size:0.75rem;'>PESO Santa Rosa · SanTrabaho</p>
          </div>";

        try {
            $mail = new PHPMailer(true);
            self::configure($mail);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->send();
            return true;
        } catch (Exception $ex) {
            return false;
        }
    }

    public static function sendOTP($recipientEmail, $otp) {

        $mail = new PHPMailer(true);



        try {

            self::configure($mail);
            $mail->addAddress($recipientEmail);



            // Content

            $mail->isHTML(true);

            $mail->Subject = 'Your OTP Verification Code';

            $mail->Body = "
              <div style='font-family:sans-serif;max-width:480px;margin:auto;padding:32px;border:1px solid #eee;border-radius:8px;'>
                <h2 style='color:#C0392B;margin-bottom:8px;'>SanTrabaho</h2>
                <p style='color:#333;'>Use the code below to verify your email address:</p>
                <div style='font-size:2rem;font-weight:700;letter-spacing:0.4rem;color:#1A1A18;padding:16px 0;'>$otp</div>
                <p style='color:#888;font-size:0.85rem;'>This code is valid for <strong>10 minutes</strong>. Do not share it with anyone.</p>
                <hr style='border:none;border-top:1px solid #eee;margin:16px 0;'/>
                <p style='color:#aaa;font-size:0.75rem;'>PESO · SanTrabaho</p>
              </div>
            ";



            $mail->send();

            return true;

        } catch (Exception $e) {

            return false;

        }

    }

}