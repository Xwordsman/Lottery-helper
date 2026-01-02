<?php
/**
 * 录入号码
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/prize_checker.php';

requireLogin();

$pageTitle = '录入号码';
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lotteryType = $_POST['lottery_type'] ?? '';
    $issueNo = trim($_POST['issue_no'] ?? '');
    $isFixed = isset($_POST['is_fixed']) ? 1 : 0;
    
    // 解析号码
    if ($lotteryType == 'ssq') {
        $red = array_filter(array_map('trim', explode(',', $_POST['red_numbers'] ?? '')));
        $blue = trim($_POST['blue_number'] ?? '');
        
        if (count($red) != 6 || empty($blue)) {
            $message = '双色球需要6个红球和1个蓝球';
            $messageType = 'error';
        } else {
            $numbers = json_encode(['red' => array_values($red), 'blue' => $blue]);
        }
    } else {
        $front = array_filter(array_map('trim', explode(',', $_POST['front_numbers'] ?? '')));
        $back = array_filter(array_map('trim', explode(',', $_POST['back_numbers'] ?? '')));
        
        if (count($front) != 5 || count($back) != 2) {
            $message = '大乐透需要5个前区号码和2个后区号码';
            $messageType = 'error';
        } else {
            $numbers = json_encode(['front' => array_values($front), 'back' => array_values($back)]);
        }
    }
    
    if (empty($message)) {
        if ($isFixed) {
            // 守号
            if (empty($issueNo)) {
                // 获取最新期号作为开始期号
                $stmt = db()->prepare("SELECT issue_no FROM lottery_results WHERE lottery_type = ? ORDER BY issue_no DESC LIMIT 1");
                $stmt->execute([$lotteryType]);
                $latest = $stmt->fetch();
                $issueNo = $latest ? $latest['issue_no'] : date('Y') . '001';
            }
            
            $stmt = db()->prepare("INSERT INTO fixed_numbers (lottery_type, numbers, start_issue, created_at) VALUES (?, ?, ?, ?)");
            $stmt->execute([$lotteryType, $numbers, $issueNo, date('Y-m-d H:i:s')]);
            $message = '守号添加成功！';
            $messageType = 'success';
            
            // 自动检查中奖
            $newPrizes = PrizeChecker::checkAllAndSave();
            if (!empty($newPrizes)) {
                $message .= " 发现" . count($newPrizes) . "条中奖记录！";
                PrizeChecker::sendPrizeNotify($newPrizes);
            }
        } else {
            // 单期号码
            if (empty($issueNo)) {
                $message = '请输入期号';
                $messageType = 'error';
            } else {
                $stmt = db()->prepare("INSERT INTO my_tickets (lottery_type, numbers, issue_no, created_at) VALUES (?, ?, ?, ?)");
                $stmt->execute([$lotteryType, $numbers, $issueNo, date('Y-m-d H:i:s')]);
                $message = '号码录入成功！';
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
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
<?php endif; ?>

<div class="card">
    <h2>录入号码</h2>
    <form method="post" id="ticketForm">
        <div class="form-row">
            <div class="form-group">
                <label>彩种</label>
                <select name="lottery_type" id="lotteryType" onchange="toggleFields()">
                    <option value="ssq">双色球</option>
                    <option value="dlt">大乐透</option>
                </select>
            </div>
            <div class="form-group">
                <label>期号 <small style="color:#999;">(守号可不填)</small></label>
                <input type="text" name="issue_no" placeholder="如：2024001">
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
        
        <div class="form-group">
            <div class="checkbox-group">
                <input type="checkbox" name="is_fixed" id="isFixed">
                <label for="isFixed">这是守号（每期自动参与对比）</label>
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
