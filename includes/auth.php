<?php
/**
 * 登录验证
 */

session_start();

// 默认密码，首次使用请修改
define('ADMIN_PASSWORD', 'lottery123');

/**
 * 检查是否已登录
 */
function isLoggedIn() {
    return isset($_SESSION['lottery_logged_in']) && $_SESSION['lottery_logged_in'] === true;
}

/**
 * 要求登录，未登录则跳转
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * 验证密码
 */
function verifyPassword($password) {
    // 优先使用数据库中的密码
    $dbPassword = getSetting('admin_password');
    $correctPassword = $dbPassword ?: ADMIN_PASSWORD;
    return $password === $correctPassword;
}

/**
 * 登录
 */
function login($password) {
    if (verifyPassword($password)) {
        $_SESSION['lottery_logged_in'] = true;
        $_SESSION['lottery_login_time'] = time();
        return true;
    }
    return false;
}

/**
 * 登出
 */
function logout() {
    $_SESSION['lottery_logged_in'] = false;
    unset($_SESSION['lottery_logged_in']);
    unset($_SESSION['lottery_login_time']);
    session_destroy();
}
