<?php
/**
 * 开奖结果
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/crawler.php';
require_once __DIR__ . '/includes/prize_checker.php';

requireLogin();

$pageTitle = '开奖结果';
$message = '';
$messageType = '';

// 手动采集
if (isset($_GET['crawl'])) {
    $type = $_GET['crawl'];
    if ($type == 'all') {
        $result = Crawler::crawlAll(30);
        $ssqMsg = $result['ssq']['message'] ?? ($result['ssq']['error'] ?? '未知错误');
        $dltMsg = $result['dlt']['message'] ?? ($result['dlt']['error'] ?? '未知错误');
        $message = "双色球：{$ssqMsg}；大乐透：{$dltMsg}";
    } elseif ($type == 'ssq') {
        $result = Crawler::crawlSSQ(30);
        $message = $result['message'] ?? ($result['error'] ?? '采集失败');
    } elseif ($type == 'dlt') {
        $result = Crawler::crawlDLT(30);
        $message = $result['message'] ?? ($result['error'] ?? '采集失败');
    }
    $messageType = 'info';
    
    // 采集后自动检查中奖
    $newPrizes = PrizeChecker::checkAllAndSave();
    if (!empty($newPrizes)) {
        $message .= "；发现" . count($newPrizes) . "条新中奖记录！";
        PrizeChecker::sendPrizeNotify($newPrizes);
    }
}

// 清空数据
if (isset($_GET['clear'])) {
    $type = $_GET['clear'];
    if ($type == 'all') {
        db()->exec("DELETE FROM lottery_results");
        $message = '已清空所有开奖数据';
    } elseif ($type == 'ssq') {
        db()->exec("DELETE FROM lottery_results WHERE lottery_type = 'ssq'");
        $message = '已清空双色球数据';
    } elseif ($type == 'dlt') {
        db()->exec("DELETE FROM lottery_results WHERE lottery_type = 'dlt'");
        $message = '已清空大乐透数据';
    }
    $messageType = 'success';
}

// 筛选和分页
$lotteryType = $_GET['type'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];
if ($lotteryType) {
    $where = 'WHERE lottery_type = ?';
    $params[] = $lotteryType;
}

// 获取总数
$countSql = "SELECT COUNT(*) FROM lottery_results $where";
$countStmt = db()->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

// 获取当前页数据
$sql = "SELECT * FROM lottery_results $where ORDER BY draw_date DESC, issue_no DESC LIMIT $perPage OFFSET $offset";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

// 构建分页URL
function buildPageUrl($page, $type = '') {
    $params = ['page' => $page];
    if ($type) $params['type'] = $type;
    return 'results.php?' . http_build_query($params);
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
<?php endif; ?>

<div class="card">
    <h2>开奖结果</h2>
    
    <div style="margin-bottom:15px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <a href="results.php" class="btn btn-sm <?php echo !$lotteryType ? 'btn-primary' : ''; ?>">全部</a>
            <a href="results.php?type=ssq" class="btn btn-sm <?php echo $lotteryType == 'ssq' ? 'btn-primary' : ''; ?>">双色球</a>
            <a href="results.php?type=dlt" class="btn btn-sm <?php echo $lotteryType == 'dlt' ? 'btn-primary' : ''; ?>">大乐透</a>
        </div>
        <div>
            <a href="?crawl=all" class="btn btn-success">采集全部</a>
            <a href="?crawl=ssq" class="btn btn-sm">采集双色球</a>
            <a href="?crawl=dlt" class="btn btn-sm">采集大乐透</a>
            <a href="?clear=ssq" class="btn btn-sm btn-danger" onclick="return confirm('确定清空双色球数据？')">清空双色球</a>
            <a href="?clear=dlt" class="btn btn-sm btn-danger" onclick="return confirm('确定清空大乐透数据？')">清空大乐透</a>
        </div>
    </div>
    
    <?php if (empty($results)): ?>
        <p style="color:#999;text-align:center;">暂无开奖数据，点击上方按钮采集</p>
    <?php else: ?>
    <table>
        <tr>
            <th>彩种</th>
            <th>期号</th>
            <th>开奖号码</th>
            <th>开奖日期</th>
        </tr>
        <?php foreach ($results as $result): ?>
        <tr>
            <td><?php echo getLotteryTag($result['lottery_type']); ?></td>
            <td><?php echo $result['issue_no']; ?></td>
            <td><?php echo formatNumbers($result['lottery_type'], $result['numbers']); ?></td>
            <td><?php echo $result['draw_date']; ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    
    <?php if ($totalPages > 1): ?>
    <div style="margin-top:20px;text-align:center;">
        <?php if ($page > 1): ?>
            <a href="<?php echo buildPageUrl(1, $lotteryType); ?>" class="btn btn-sm">首页</a>
            <a href="<?php echo buildPageUrl($page - 1, $lotteryType); ?>" class="btn btn-sm">上一页</a>
        <?php endif; ?>
        
        <span style="margin:0 15px;color:#666;">第 <?php echo $page; ?> / <?php echo $totalPages; ?> 页，共 <?php echo $total; ?> 条</span>
        
        <?php if ($page < $totalPages): ?>
            <a href="<?php echo buildPageUrl($page + 1, $lotteryType); ?>" class="btn btn-sm">下一页</a>
            <a href="<?php echo buildPageUrl($totalPages, $lotteryType); ?>" class="btn btn-sm">末页</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
