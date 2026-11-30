<?php
/**
 * Mail settings for the Contact and Career forms (no database is used).
 *
 * Default: GoDaddy shared-hosting relay (no auth, port 25) — this is what the
 * site's hosting (.user.ini) is set up for.
 *
 * If mail does not arrive, switch to an authenticated SMTP account, e.g. Gmail
 * (use an App Password) or your cPanel/Plesk mailbox:
 *     'host' => 'smtp.gmail.com', 'port' => 587, 'secure' => 'tls',
 *     'auth' => true, 'username' => 'you@gmail.com', 'password' => 'app-password',
 */
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit;
}

return [
    // 'smtp' = use the SMTP settings below, 'mail' = use PHP's built-in mail()
    'transport' => 'smtp',

    'host'     => 'relay-hosting.secureserver.net',
    'port'     => 25,
    'secure'   => '',      // '', 'tls' or 'ssl'
    'auth'     => false,
    'username' => '',
    'password' => '',

    // Sender address. Use an address on your own domain for best deliverability.
    'from_email' => 'noreply@cresol.in',
    'from_name'  => 'Cresol Website',

    // Where form submissions are delivered.
    'to_email' => 'nitesh@cresol.in',
    'to_name'  => 'Cresol',
    'bcc'      => [],

    // Career form resume upload rules.
    'resume_max_bytes'  => 5 * 1024 * 1024, // 5 MB
    'resume_extensions' => ['pdf', 'doc', 'docx'],

    // Set true temporarily to see the real SMTP error on the page.
    'debug' => false,
];
