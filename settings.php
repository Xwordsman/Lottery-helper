<?php
/**
 * 系统设置
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/notify.php';

requireLogin();

$pageTitle = '系统设置';
$message = '';
$messageType = '';

// 保存设置
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_notify'])) {
        setSetting('notify_wechat_enabled', isset($_POST['notify_wechat_enabled']) ? '1' : '0');
        setSetting('notify_wechat_key', trim($_POST['notify_wechat_key'] ?? ''));
        setSetting('notify_email_enabled', isset($_POST['notify_email_enabled']) ? '1' : '0');
        setSetting('notify_email_address', trim($_POST['notify_email_address'] ?? ''));
        setSetting('smtp_host', trim($_POST['smtp_host'] ?? ''));
        setSetting('smtp_port', trim($_POST['smtp_port'] ?? ''));
        setSetting('smtp_user', trim($_POST['smtp_user'] ?? ''));
        setSetting('smtp_pass', trim($_POST['smtp_pass'] ?? ''));
        setSetting('smtp_from', trim($_POST['smtp_from'] ?? ''));
        
        $message = '设置已保存';
        $messageType = 'success';
    }
    
    // 测试通知
    if (isset($_POST['test_wechat'])) {
        $key = trim($_POST['notify_wechat_key'] ?? '');
        if ($key) {
            $result = Notify::sendWechat($key, '测试通知', '这是一条测试消息，如果您收到说明配置正确！');
            $message = $result['success'] ? '微信通知发送成功！' : '发送失败：' . ($result['error'] ?? '未知错误');
            $messageType = $result['success'] ? 'success' : 'error';
        } else {
            $message = '请先填写Server酱Key';
            $messageType = 'error';
        }
    }
    
    if (isset($_POST['test_email'])) {
        $email = trim($_POST['notify_email_address'] ?? '');
        if ($email) {
            // 临时保存设置用于测试
            setSetting('smtp_host', trim($_POST['smtp_host'] ?? ''));
            setSetting('smtp_port', trim($_POST['smtp_port'] ?? ''));
            setSetting('smtp_user', trim($_POST['smtp_user'] ?? ''));
            setSetting('smtp_pass', trim($_POST['smtp_pass'] ?? ''));
            setSetting('smtp_from', trim($_POST['smtp_from'] ?? ''));
            
            $result = Notify::sendEmail($email, '测试通知', '这是一条测试消息，如果您收到说明配置正确！');
            $message = $result['success'] ? '邮件发送成功！' : '发送失败：' . ($result['error'] ?? '未知错误');
            $messageType = $result['success'] ? 'success' : 'error';
        } else {
            $message = '请先填写邮箱地址';
            $messageType = 'error';
        }
    }
    // 修改密码
    if (isset($_POST['change_password'])) {
        $oldPass = $_POST['old_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';
        
        if (!verifyPassword($oldPass)) {
            $message = '原密码错误';
            $messageType = 'error';
        } elseif (strlen($newPass) < 6) {
            $message = '新密码至少6位';
            $messageType = 'error';
        } elseif ($newPass !== $confirmPass) {
            $message = '两次输入的密码不一致';
            $messageType = 'error';
        } else {
            setSetting('admin_password', $newPass);
            $message = '密码修改成功';
            $messageType = 'success';
        }
    }
}

// 获取当前设置
$settings = [
    'notify_wechat_enabled' => getSetting('notify_wechat_enabled'),
    'notify_wechat_key' => getSetting('notify_wechat_key'),
    'notify_email_enabled' => getSetting('notify_email_enabled'),
    'notify_email_address' => getSetting('notify_email_address'),
    'smtp_host' => getSetting('smtp_host') ?: 'smtp.qq.com',
    'smtp_port' => getSetting('smtp_port') ?: '465',
    'smtp_user' => getSetting('smtp_user'),
    'smtp_pass' => getSetting('smtp_pass'),
    'smtp_from' => getSetting('smtp_from'),
];

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
<?php endif; ?>

<form method="post">
<div class="card">
    <h2>修改密码</h2>
    
    <div class="form-group">
        <label>原密码</label>
        <input type="password" name="old_password" required>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label>新密码</label>
            <input type="password" name="new_password" required minlength="6">
        </div>
        <div class="form-group">
            <label>确认新密码</label>
            <input type="password" name="confirm_password" required>
        </div>
    </div>
    
    <button type="submit" name="change_password" class="btn btn-primary">修改密码</button>
</div>
</form>

<form method="post">
<div class="card">
    <h2>微信通知（Server酱）</h2>
    <p style="color:#666;font-size:14px;margin-bottom:15px;">
        使用Server酱推送消息到微信。<a href="https://sct.ftqq.com/" target="_blank">点击申请免费Key</a>
    </p>
    
    <div class="form-group">
        <div class="checkbox-group">
            <input type="checkbox" name="notify_wechat_enabled" id="wechatEnabled" <?php echo $settings['notify_wechat_enabled'] == '1' ? 'checked' : ''; ?>>
            <label for="wechatEnabled">启用微信通知</label>
        </div>
    </div>
    
    <div class="form-group">
        <label>Server酱 SendKey</label>
        <input type="text" name="notify_wechat_key" value="<?php echo htmlspecialchars($settings['notify_wechat_key']); ?>" placeholder="SCT...">
    </div>
    
    <button type="submit" name="test_wechat" class="btn btn-sm">测试发送</button>
</div>

<div class="card">
    <h2>邮件通知</h2>
    
    <div class="form-group">
        <div class="checkbox-group">
            <input type="checkbox" name="notify_email_enabled" id="emailEnabled" <?php echo $settings['notify_email_enabled'] == '1' ? 'checked' : ''; ?>>
            <label for="emailEnabled">启用邮件通知</label>
        </div>
    </div>
    
    <div class="form-group">
        <label>接收邮箱</label>
        <input type="email" name="notify_email_address" value="<?php echo htmlspecialchars($settings['notify_email_address']); ?>" placeholder="your@email.com">
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label>SMTP服务器</label>
            <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($settings['smtp_host']); ?>" placeholder="smtp.qq.com">
        </div>
        <div class="form-group">
            <label>端口</label>
            <input type="text" name="smtp_port" value="<?php echo htmlspecialchars($settings['smtp_port']); ?>" placeholder="465">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label>SMTP用户名</label>
            <input type="text" name="smtp_user" value="<?php echo htmlspecialchars($settings['smtp_user']); ?>" placeholder="发件邮箱">
        </div>
        <div class="form-group">
            <label>SMTP密码/授权码</label>
            <input type="password" name="smtp_pass" value="<?php echo htmlspecialchars($settings['smtp_pass']); ?>" placeholder="QQ邮箱用授权码">
        </div>
    </div>
    
    <div class="form-group">
        <label>发件人邮箱</label>
        <input type="text" name="smtp_from" value="<?php echo htmlspecialchars($settings['smtp_from']); ?>" placeholder="与SMTP用户名相同">
    </div>
    
    <button type="submit" name="test_email" class="btn btn-sm">测试发送</button>
</div>

<div style="text-align:center;">
    <button type="submit" name="save_notify" class="btn btn-primary">保存设置</button>
</div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
