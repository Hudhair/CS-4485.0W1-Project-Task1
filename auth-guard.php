<?php
// Shared session-based authorization for Art Gallery pages.
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
function gallery_is_logged_in(): bool {
    return isset($_SESSION['username']) && $_SESSION['username'] !== '';
}
function gallery_is_admin(): bool {
    return gallery_is_logged_in() && isset($_SESSION['admin']) && (string)$_SESSION['admin'] === '1';
}
function gallery_require_login(): void {
    if (!gallery_is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
function gallery_require_admin(): void {
    gallery_require_login();
    if (!gallery_is_admin()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Access denied: administrator account required.');
    }
}
