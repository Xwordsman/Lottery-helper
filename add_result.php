<?php
/**
 * 手动录入开奖号码
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/prize_checker.php';

requireLogin();

$pageTitle = '录入开奖号码';
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lotteryType = $_POST['lottery_type'] ?? '';
    $issueNo = trim($_POST['issue_no'] ?? '');
    $drawDate = trim($_POST['draw_date'] ?? '') ?: date('Y-m-d');
    
    if (empty($issueNo)) {
        $message = '请输入期号';
        $messageType = 'error';
    } else {
        // 解析号码
        if ($lotteryType == 'ssq') {
            $red = array_filter(array_map('trim', explode(',', $_POST['red_numbers'] ?? '')));
            $blue = trim($_POST['blue_number'] ?? '');
            
            if (count($red) != 6 || empty($blue)) {
                $message = '双色球需要6个红球和1个蓝球';
                $messageType = 'error';
            } else {
                // 补零
                $red = array_map(function($n) { return str_pad($n, 2, '0', STR_PAD_LEFT); }, $red);
                $blue = str_pad($blue, 2, '0', STR_PAD_LEFT);
                $numbers = json_encode(['red' => array_values($red), 'blue' => $blue]);
            }
        } else {
            $front = array_filter(array_map('trim', explode(',', $_POST['front_numbers'] ?? '')));
            $back = array_filter(array_map('trim', explode(',', $_POST['back_numbers'] ?? '')));
            
            if (count($front) != 5 || count($back) != 2) {
                $message = '大乐透需要5个前区号码和2个后区号码';
                $messageType = 'error';
            } else {
                $front = array_map(function($n) { return str_pad($n, 2, '0', STR_PAD_LEFT); }, $front);
                $back = array_map(function($n) { return str_pad($n, 2, '0', STR_PAD_LEFT); }, $back);
                $numbers = json_encode(['front' => array_values($front), 'back' => array_values($back)]);
            }
        }
        
        if (empty($message)) {
            // 检查是否已存在
            $stmt = db()->prepare("SELECT id FROM lottery_results WHERE lottery_type = ? AND issue_no = ?");
            $stmt->execute([$lotteryType, $issueNo]);
            
            if ($stmt->fetch()) {
                // 更新
                $stmt = db()->prepare("UPDATE lottery_results SET numbers = ?, draw_date = ? WHERE lottery_type = ? AND issue_no = ?");
                $stmt->execute([$numbers, $drawDate, $lotteryType, $issueNo]);
                $message = '开奖号码已更新！';
            } else {
                // 插入
                $stmt = db()->prepare("INSERT INTO lottery_results (lottery_type, issue_no, numbers, draw_date) VALUES (?, ?, ?, ?)");
                $stmt->execute([$lotteryType, $issueNo, $numbers, $drawDate]);
                $message = '开奖号码录入成功！';
            }
            $messageType = 'success';
            
            // 自动检查中奖
            $newPrizes = PrizeChecker::checkAllAndSave();
            if (!empty($newPrizes)) {
                $message .= " 发现" . count($newPrizes) . "条中奖记录！";
                PrizeChecker::sendPrizeNotify($newPrizes);
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
<?php endif; ?>

<div class="card">
    <h2>手动录入开奖号码</h2>
    <p style="color:#666;font-size:14px;margin-bottom:15px;">当自动采集失败时，可以手动录入开奖号码</p>
    
    <form method="post" id="resultForm">
        <div class="form-row">
            <div class="form-group">
                <label>彩种</label>
                <select name="lottery_type" id="lotteryType" onchange="toggleFields()">
                    <option value="ssq">双色球</option>
                    <option value="dlt">大乐透</option>
                </select>
            </div>
            <div class="form-group">
                <label>期号</label>
                <input type="text" name="issue_no" placeholder="如：2024153" required>
            </div>
            <div class="form-group">
                <label>开奖日期</label>
                <input type="date" name="draw_date" value="<?php echo date('Y-m-d'); ?>">
            </div>
        </div>
        
        <!-- 双色球 -->
        <div id="ssqFields">
            <div class="form-group">
                <label>红球 (6个，用逗号分隔)</label>
                <input type="text" name="red_numbers" placeholder="如：01,05,12,18,25,32">
            </div>
            <div class="form-group">
                <label>蓝球 (1个)</label>
                <input type="text" name="blue_number" placeholder="如：07">
            </div>
        </div>
        
        <!-- 大乐透 -->
        <div id="dltFields" style="display:none;">
            <div class="form-group">
                <label>前区 (5个，用逗号分隔)</label>
                <input type="text" name="front_numbers" placeholder="如：02,08,15,22,35">
            </div>
            <div class="form-group">
                <label>后区 (2个，用逗号分隔)</label>
                <input type="text" name="back_numbers" placeholder="如：03,10">
            </div>
        </div>
        
        <button type="submit" class="btn btn-primary">保存</button>
    </form>
</div>

<script>
function toggleFields() {
    var type = document.getElementById('lotteryType').value;
    document.getElementById('ssqFields').style.display = type === 'ssq' ? 'block' : 'none';
    document.getElementById('dltFields').style.display = type === 'dlt' ? 'block' : 'none';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
