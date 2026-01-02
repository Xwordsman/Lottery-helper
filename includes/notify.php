<?php
/**
 * 通知功能封装
 */

require_once __DIR__ . '/db.php';

class Notify {
    
    /**
     * 发送通知
     */
    public static function send($title, $content) {
        $results = [];
        
        // 微信通知
        if (getSetting('notify_wechat_enabled') == '1') {
            $key = getSetting('notify_wechat_key');
            if ($key) {
                $results['wechat'] = self::sendWechat($key, $title, $content);
            }
        }
        
        // 邮件通知
        if (getSetting('notify_email_enabled') == '1') {
            $email = getSetting('notify_email_address');
            if ($email) {
                $results['email'] = self::sendEmail($email, $title, $content);
            }
        }
        
        return $results;
    }

    /**
     * Server酱微信通知
     */
    public static function sendWechat($key, $title, $content) {
        $url = "https://sctapi.ftqq.com/{$key}.send";
        
        $data = [
            'title' => $title,
            'desp' => $content
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return ['success' => false, 'error' => $error];
        }
        
        $result = json_decode($response, true);
        return ['success' => isset($result['code']) && $result['code'] == 0, 'response' => $result];
    }

    /**
     * 邮件通知（使用内置mail函数或SMTP）
     */
    public static function sendEmail($to, $title, $content) {
        // 简单实现，使用fsockopen发送SMTP邮件
        $smtpHost = getSetting('smtp_host') ?: SMTP_HOST;
        $smtpPort = getSetting('smtp_port') ?: SMTP_PORT;
        $smtpUser = getSetting('smtp_user') ?: SMTP_USER;
        $smtpPass = getSetting('smtp_pass') ?: SMTP_PASS;
        $fromEmail = getSetting('smtp_from') ?: SMTP_FROM;
        $fromName = SMTP_FROM_NAME;

        if (empty($smtpUser) || empty($smtpPass)) {
            return ['success' => false, 'error' => 'SMTP未配置'];
        }

        try {
            $headers = [
                'MIME-Version: 1.0',
                'Content-type: text/html; charset=UTF-8',
                'From: ' . $fromName . ' <' . $fromEmail . '>',
                'To: ' . $to,
                'Subject: ' . '=?UTF-8?B?' . base64_encode($title) . '?='
            ];

            // 使用简单的SMTP发送
            $result = self::smtpSend($smtpHost, $smtpPort, $smtpUser, $smtpPass, $fromEmail, $to, $title, nl2br($content));
            return $result;
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * SMTP发送邮件
     */
    private static function smtpSend($host, $port, $user, $pass, $from, $to, $subject, $body) {
        $socket = @fsockopen('ssl://' . $host, $port, $errno, $errstr, 10);
        if (!$socket) {
            return ['success' => false, 'error' => "连接失败: $errstr ($errno)"];
        }

        $response = fgets($socket, 512);
        
        // EHLO
        fputs($socket, "EHLO localhost\r\n");
        $response = self::getSmtpResponse($socket);
        
        // AUTH LOGIN
        fputs($socket, "AUTH LOGIN\r\n");
        $response = self::getSmtpResponse($socket);
        
        // Username
        fputs($socket, base64_encode($user) . "\r\n");
        $response = self::getSmtpResponse($socket);
        
        // Password
        fputs($socket, base64_encode($pass) . "\r\n");
        $response = self::getSmtpResponse($socket);
        
        if (strpos($response, '235') === false && strpos($response, '334') === false) {
            fclose($socket);
            return ['success' => false, 'error' => '认证失败'];
        }
        
        // MAIL FROM
        fputs($socket, "MAIL FROM:<{$from}>\r\n");
        self::getSmtpResponse($socket);
        
        // RCPT TO
        fputs($socket, "RCPT TO:<{$to}>\r\n");
        self::getSmtpResponse($socket);
        
        // DATA
        fputs($socket, "DATA\r\n");
        self::getSmtpResponse($socket);
        
        // 邮件内容
        $headers = "From: {$from}\r\n";
        $headers .= "To: {$to}\r\n";
        $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "\r\n";
        $headers .= $body . "\r\n";
        $headers .= ".\r\n";
        
        fputs($socket, $headers);
        $response = self::getSmtpResponse($socket);
        
        // QUIT
        fputs($socket, "QUIT\r\n");
        fclose($socket);
        
        return ['success' => true];
    }

    private static function getSmtpResponse($socket) {
        $response = '';
        while ($str = fgets($socket, 512)) {
            $response .= $str;
            if (substr($str, 3, 1) == ' ') break;
        }
        return $response;
    }
}
