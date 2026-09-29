<?php
/* --------------------------------------------------------------------------
 * Agri-Resilient Agency - website enquiry form handler
 *
 * Receives the "Book a site visit" / contact forms and emails them to ARA.
 *
 * Truehost disables PHP's mail() function, so this script logs in to the
 * noreply@agri-resilient.africa mailbox over SMTP and sends from there.
 *
 * The mailbox password is NOT stored in this file. It lives in
 *     /home/<cpanel-user>/ara-mail-config.php
 * (one level above public_html, so it can never be opened from the web):
 *
 *     <?php
 *     return [
 *         "password" => "the-noreply-mailbox-password",
 *     ];
 * -------------------------------------------------------------------------- */

$MAIL_TO   = "agrisilient89@gmail.com";
$MAIL_FROM = "noreply@agri-resilient.africa";
$SITE_NAME = "Agri-Resilient Agency website";
$SMTP_HOST = "mail.agri-resilient.africa";
date_default_timezone_set("Africa/Nairobi");

header("Content-Type: application/json; charset=utf-8");
header("X-Content-Type-Options: nosniff");

function respond($ok, $error = null, $code = 200)
{
    http_response_code($code);
    echo json_encode($error ? ["ok" => $ok, "error" => $error] : ["ok" => $ok]);
    exit;
}

function fail_log($msg)
{
    error_log("ARA contact form: " . $msg);
}

// cut text to a maximum length (works even if the mbstring extension is missing)
function cut($value, $max)
{
    return function_exists("mb_substr") ? mb_substr($value, 0, $max, "UTF-8") : substr($value, 0, $max);
}

// strip line breaks and control characters from single-line fields (prevents header injection)
function clean_line($value, $max = 150)
{
    $value = is_string($value) ? $value : "";
    $value = preg_replace('/[\r\n\t\x00-\x1F\x7F]+/', " ", $value);
    return cut(trim($value), $max);
}

function clean_text($value, $max = 3000)
{
    $value = is_string($value) ? $value : "";
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', "", $value);
    return cut(trim($value), $max);
}

/* ---------------- minimal SMTP client (no libraries needed) ---------------- */

function smtp_read($fp)
{
    $data = "";
    while (($line = fgets($fp, 1024)) !== false) {
        $data .= $line;
        // the last line of a reply has a space after the 3-digit code
        if (strlen($line) < 4 || $line[3] === " ") {
            break;
        }
    }
    return $data;
}

function smtp_cmd($fp, $cmd, $expect, $label = null)
{
    if ($cmd !== null) {
        fwrite($fp, $cmd . "\r\n");
    }
    $reply = smtp_read($fp);
    $code = (int) substr($reply, 0, 3);
    if (!in_array($code, (array) $expect, true)) {
        $what = $label ?? ($cmd === null ? "reply" : explode(" ", $cmd)[0]);
        throw new Exception("SMTP $what failed: " . trim($reply));
    }
    return $reply;
}

/**
 * Send one plain-text email over SMTP with AUTH LOGIN.
 * $mode: "ssl" (port 465) or "starttls" (port 587).
 */
function smtp_send($host, $port, $mode, $verify, $user, $pass, $from, $fromName, $to, $replyTo, $subject, $body)
{
    $ctx = stream_context_create(["ssl" => [
        "verify_peer" => $verify,
        "verify_peer_name" => $verify,
        "allow_self_signed" => !$verify,
    ]]);
    $target = ($mode === "ssl" ? "ssl://" : "tcp://") . $host . ":" . $port;
    $fp = @stream_socket_client($target, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        throw new Exception("connect $target failed: $errstr ($errno)");
    }
    stream_set_timeout($fp, 15);
    $me = $_SERVER["SERVER_NAME"] ?? "agri-resilient.africa";

    try {
        smtp_cmd($fp, null, 220, "greeting ($target)");
        smtp_cmd($fp, "EHLO " . $me, 250);
        if ($mode === "starttls") {
            smtp_cmd($fp, "STARTTLS", 220);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception("STARTTLS negotiation failed ($target)");
            }
            smtp_cmd($fp, "EHLO " . $me, 250);
        }
        smtp_cmd($fp, "AUTH LOGIN", 334);
        smtp_cmd($fp, base64_encode($user), 334, "username");
        smtp_cmd($fp, base64_encode($pass), 235, "password ($target)");
        smtp_cmd($fp, "MAIL FROM:<" . $from . ">", 250);
        smtp_cmd($fp, "RCPT TO:<" . $to . ">", [250, 251]);
        smtp_cmd($fp, "DATA", 354);

        $headers = [
            "Date: " . date("r"),
            "From: " . $fromName . " <" . $from . ">",
            "To: <" . $to . ">",
            "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
            "Message-ID: <" . bin2hex(random_bytes(12)) . "@agri-resilient.africa>",
            "MIME-Version: 1.0",
            "Content-Type: text/plain; charset=utf-8",
            "Content-Transfer-Encoding: 8bit",
        ];
        if ($replyTo !== "") {
            $headers[] = "Reply-To: <" . $replyTo . ">";
        }
        // normalise line endings and dot-stuff lines that start with "."
        $text = preg_replace("/\r\n|\r|\n/", "\r\n", $body);
        $text = preg_replace("/^\./m", "..", $text);
        fwrite($fp, implode("\r\n", $headers) . "\r\n\r\n" . $text . "\r\n.\r\n");
        smtp_cmd($fp, null, 250, "message");
        smtp_cmd($fp, "QUIT", [221, 250]);
    } finally {
        fclose($fp);
    }
}

/* ------------------------------- the form ---------------------------------- */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(false, "Method not allowed.", 405);
}

// honeypot: real people never fill this hidden field
if (!empty($_POST["website"])) {
    respond(true);
}

$form         = clean_line($_POST["form"] ?? "Website enquiry", 60);
$name         = clean_line($_POST["name"] ?? "", 80);
$phone        = clean_line($_POST["phone"] ?? "", 40);
$email        = clean_line($_POST["email"] ?? "", 120);
$organisation = clean_line($_POST["organisation"] ?? "", 120);
$service      = clean_line($_POST["service"] ?? "", 80);
$location     = clean_line($_POST["location"] ?? "", 80);
$message      = clean_text($_POST["message"] ?? "");

if ($name === "" || $phone === "") {
    respond(false, "Please fill in your name and phone number.", 422);
}
if (!preg_match('/^[0-9+()\-\s]{7,20}$/', $phone)) {
    respond(false, "Please check your phone number.", 422);
}
if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, "Please check your email address.", 422);
}

$lines = [
    "New enquiry from the ARA website",
    "Form: $form",
    "",
    "Name: $name",
    "Phone: $phone",
    "Email: " . ($email ?: "-"),
    "School / farm / organisation: " . ($organisation ?: "-"),
    "Interested in: " . ($service ?: "-"),
    "Location: " . ($location ?: "-"),
    "",
    "Message:",
    $message ?: "-",
    "",
    "--",
    "Sent " . date("D j M Y, H:i") . " from " . ($_SERVER["HTTP_HOST"] ?? "the website"),
];
$body = implode("\n", $lines);
$subject = "Website enquiry: " . ($service ?: $form) . " - " . $name;

$sorry = "Sorry, your message didn't go through. Please call or WhatsApp us instead.";

// mailbox password, stored outside public_html
$configFile = dirname(__DIR__) . "/ara-mail-config.php";
$config = is_file($configFile) ? (include $configFile) : null;
if (!is_array($config) || empty($config["password"])) {
    fail_log("missing $configFile with the noreply mailbox password");
    respond(false, $sorry, 500);
}
$user = $config["user"] ?? $MAIL_FROM;
$host = $config["host"] ?? $SMTP_HOST;

if (!function_exists("stream_socket_client")) {
    fail_log("stream_socket_client() is disabled on this server");
    respond(false, $sorry, 500);
}

// try the usual cPanel mail settings in turn until one works
$attempts = $config["attempts"] ?? [
    [$host, 465, "ssl", true],
    [$host, 587, "starttls", true],
    ["localhost", 465, "ssl", false],
    ["localhost", 587, "starttls", false],
];
$errors = [];
foreach ($attempts as [$h, $p, $mode, $verify]) {
    try {
        smtp_send($h, $p, $mode, $verify, $user, $config["password"], $MAIL_FROM, $SITE_NAME, $MAIL_TO, $email, $subject, $body);
        respond(true);
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}

fail_log("could not send: " . implode(" | ", $errors));
respond(false, $sorry, 500);
