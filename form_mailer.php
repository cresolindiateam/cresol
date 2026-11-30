<?php
/**
 * Shared helpers for the Contact and Career forms. Sends submissions by email
 * using the bundled PHPMailer — no database involved.
 */
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

function form_config()
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/mail_config.php';
    }
    return $config;
}

/** Trimmed POST value, single line unless $multiline. */
function form_input($key, $multiline = false)
{
    $value = isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
    if (!$multiline) {
        $value = preg_replace('/[\r\n\t]+/', ' ', $value);
    }
    return $value;
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** CSRF token stored in the session. */
function form_token()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['form_token'])) {
        $_SESSION['form_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['form_token'];
}

function form_token_valid()
{
    $sent = isset($_POST['form_token']) ? (string) $_POST['form_token'] : '';
    return $sent !== '' && hash_equals(form_token(), $sent);
}

/** True when the hidden honeypot field was filled in (i.e. a bot). */
function form_is_spam()
{
    return !empty($_POST['website']);
}

/** Render label => value rows as a simple HTML email. */
function form_email_html($title, array $rows)
{
    $html = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222">'
          . '<h2 style="color:#043150;margin:0 0 16px">' . e($title) . '</h2>'
          . '<table cellpadding="8" cellspacing="0" style="border-collapse:collapse;max-width:640px;width:100%">';
    foreach ($rows as $label => $value) {
        $html .= '<tr><td style="border:1px solid #ddd;background:#f6f6f6;font-weight:bold;width:180px;vertical-align:top">'
               . e($label) . '</td><td style="border:1px solid #ddd">' . nl2br(e($value)) . '</td></tr>';
    }
    $html .= '</table><p style="color:#888;font-size:12px;margin-top:16px">Sent from the cresol.in website on '
           . e(date('d M Y, h:i A')) . ' (IP ' . e($_SERVER['REMOTE_ADDR'] ?? '-') . ')</p></div>';
    return $html;
}

/**
 * Send an email to the site owner.
 * @param array $attachments list of ['path' => ..., 'name' => ...]
 * @return array [bool $ok, string $error]
 */
function form_send_mail($subject, $html, $replyEmail = '', $replyName = '', array $attachments = [])
{
    $c = form_config();
    $mail = new PHPMailer(true);

    try {
        $mail->CharSet = PHPMailer::CHARSET_UTF8;

        if ($c['transport'] === 'smtp') {
            $mail->isSMTP();
            $mail->Host = $c['host'];
            $mail->Port = (int) $c['port'];
            $mail->SMTPAuth = (bool) $c['auth'];
            if ($c['auth']) {
                $mail->Username = $c['username'];
                $mail->Password = $c['password'];
            }
            if ($c['secure'] === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($c['secure'] === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            }
            $mail->Timeout = 20;
        } else {
            $mail->isMail();
        }

        $mail->setFrom($c['from_email'], $c['from_name']);
        $mail->addAddress($c['to_email'], $c['to_name']);
        foreach ($c['bcc'] as $bcc) {
            $mail->addBCC($bcc);
        }
        if ($replyEmail !== '' && PHPMailer::validateAddress($replyEmail)) {
            $mail->addReplyTo($replyEmail, $replyName);
        }
        foreach ($attachments as $file) {
            $mail->addAttachment($file['path'], $file['name']);
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = trim(html_entity_decode(strip_tags(str_replace(['</h2>', '</tr>', '</td><td', '<br />'], ["\n\n", "\n", ': </td><td', ''], $html)), ENT_QUOTES, 'UTF-8'));

        $mail->send();
        return [true, ''];
    } catch (MailException $ex) {
        error_log('Cresol form mail failed: ' . $mail->ErrorInfo);
        return [false, $mail->ErrorInfo];
    }
}

/** Generic user-facing failure message (shows the real error only in debug mode). */
function form_failure_message($error)
{
    $msg = 'Sorry, we could not send your message right now. Please try again later or email us at '
         . form_config()['to_email'] . '.';
    if (form_config()['debug'] && $error !== '') {
        $msg .= ' [Debug: ' . $error . ']';
    }
    return $msg;
}
