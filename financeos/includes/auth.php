<?php
// ================================================
//  includes/auth.php  —  OTP login logic
// ================================================
require_once __DIR__ . '/config.php';

function sendOTP(string $email): array {
    $db    = getDB();
    $email = strtolower(trim($email));

    // Create user if first time
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        $name = ucwords(str_replace(['.','_','-'], ' ', explode('@', $email)[0]));
        $ins  = $db->prepare("INSERT INTO users (name, email) VALUES (?, ?)");
        $ins->bind_param('ss', $name, $email);
        $ins->execute();
    }

    // Expire old codes
    $db->prepare("UPDATE otp_codes SET used=1 WHERE email=?")->bind_param('s',$email) && true;
    $upd = $db->prepare("UPDATE otp_codes SET used=1 WHERE email=?");
    $upd->bind_param('s', $email);
    $upd->execute();

    // New 6-digit code
    $code    = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY . ' minutes'));
    $ins2    = $db->prepare("INSERT INTO otp_codes (email, code, expires_at) VALUES (?,?,?)");
    $ins2->bind_param('sss', $email, $code, $expires);
    $ins2->execute();

    // In production: mail($email, 'FinanceOS OTP', "Your code: $code");
    // For local dev we return it directly so you can log in without SMTP
    return ['success' => true, 'otp' => $code];
}

function verifyOTP(string $email, string $code): array {
    $db    = getDB();
    $email = strtolower(trim($email));
    $now   = date('Y-m-d H:i:s');

    $stmt = $db->prepare(
        "SELECT id FROM otp_codes
         WHERE email=? AND code=? AND expires_at>? AND used=0
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->bind_param('sss', $email, $code, $now);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) return ['success' => false, 'message' => 'Invalid or expired OTP.'];

    // Mark used
    $upd = $db->prepare("UPDATE otp_codes SET used=1 WHERE id=?");
    $upd->bind_param('i', $row['id']);
    $upd->execute();

    // Load user
    $u = $db->prepare("SELECT id, name, email, avatar FROM users WHERE email=?");
    $u->bind_param('s', $email);
    $u->execute();
    $user = $u->get_result()->fetch_assoc();

    startSession();
    $_SESSION['user_id']     = $user['id'];
    $_SESSION['user_name']   = $user['name'];
    $_SESSION['user_email']  = $user['email'];
    $_SESSION['user_avatar'] = $user['avatar'];

    return ['success' => true];
}

function logoutUser(): void {
    startSession();
    session_destroy();
}
