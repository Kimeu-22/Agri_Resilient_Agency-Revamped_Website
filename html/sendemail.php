<?php
/* --------------------------------------------------------------------------
 * Agri-Resilient Agency - website enquiry form handler
 *
 * Receives the "Book a site visit" / contact forms and emails them to ARA.
 * Works with PHP mail() on Truehost cPanel hosting.
 *
 * For best delivery, create the mailbox below (noreply@agri-resilient.africa)
 * in cPanel > Email Accounts, so the "From" address exists on this domain.
 * -------------------------------------------------------------------------- */

$MAIL_TO   = "agrisilient89@gmail.com";
$MAIL_FROM = "noreply@agri-resilient.africa";
$SITE_NAME = "Agri-Resilient Agency website";
date_default_timezone_set("Africa/Nairobi");

header("Content-Type: application/json; charset=utf-8");
header("X-Content-Type-Options: nosniff");

function respond($ok, $error = null, $code = 200)
{
    http_response_code($code);
    echo json_encode($error ? ["ok" => $ok, "error" => $error] : ["ok" => $ok]);
    exit;
}

// strip line breaks and control characters from single-line fields (prevents header injection)
// cut text to a maximum length (works even if the mbstring extension is missing)
function cut($value, $max)
{
    return function_exists("mb_substr") ? mb_substr($value, 0, $max, "UTF-8") : substr($value, 0, $max);
}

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
$body = implode("\r\n", $lines);

$subjectText = "Website enquiry: " . ($service ?: $form) . " - " . $name;
$subject = "=?UTF-8?B?" . base64_encode($subjectText) . "?=";

$headers = [
    "MIME-Version: 1.0",
    "Content-Type: text/plain; charset=utf-8",
    "From: " . $SITE_NAME . " <" . $MAIL_FROM . ">",
    "X-Mailer: PHP/" . phpversion(),
];
if ($email !== "") {
    $headers[] = "Reply-To: " . $email;
}

$headerText = implode("\r\n", $headers);
$sent = @mail($MAIL_TO, $subject, $body, $headerText, "-f" . $MAIL_FROM);
if (!$sent) {
    // some hosts refuse the -f sender option; try again without it
    $sent = @mail($MAIL_TO, $subject, $body, $headerText);
}

if (!$sent) {
    $err = error_get_last();
    error_log("ARA contact form: mail() failed" . ($err ? " - " . $err["message"] : ""));
    respond(false, "Sorry, your message didn't go through. Please call or WhatsApp us instead.", 500);
}
respond(true);
