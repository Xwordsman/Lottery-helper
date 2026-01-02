<?php
/**
 * 中奖记录
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/prize_checker.php';

requireLogin();

$pageTitle = '中奖记录';
$message = '';
$messageType = '';

// 重新检查所有中奖
if (isset($_GET['recheck'])) {
    // 清空现有中奖记录
    db()->exec("DELETE FROM prize_records");
    
    // 重新检查
    $newPrizes = PrizeChecker::checkAllAndSave();
    $message = "已重新检查，发现 " . count($newPrizes) . " 条中奖记录";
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
    $where = 'WHERE p.lottery_type = ?';
    $params[] = $lotteryType;
}

// 获取总数
$countSql = "SELECT COUNT(*) FROM prize_records p $where";
$countStmt = db()->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

// 获取当前页数据（关联开奖日期）
$sql = "SELECT p.*, r.draw_date FROM prize_records p 
        LEFT JOIN lottery_results r ON p.lottery_type = r.lottery_type AND p.issue_no = r.issue_no 
        $where ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$prizes = $stmt->fetchAll();

// 统计
$totalAmount = db()->query("SELECT COALESCE(SUM(prize_amount), 0) FROM prize_records")->fetchColumn();

// 构建分页URL
function buildPageUrl($page, $type = '') {
    $params = ['page' => $page];
    if ($type) $params['type'] = $type;
    return 'prizes.php?' . http_build_query($params);
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
<?php endif; ?>

<div class="stats">
    <div class="stat-item">
        <div class="stat-value"><?php echo $total; ?></div>
        <div class="stat-label">中奖次数</div>
    </div>
    <div class="stat-item">
        <div class="stat-value">¥<?php echo number_format($totalAmount, 0); ?></div>
        <div class="stat-label">累计奖金</div>
    </div>
</div>

<div class="card">
    <h2>中奖记录</h2>
    
    <div style="margin-bottom:15px;display:flex;justify-content:space-between;align-items:center;">
        <div>
            <a href="prizes.php" class="btn btn-sm <?php echo !$lotteryType ? 'btn-primary' : ''; ?>">全部</a>
            <a href="prizes.php?type=ssq" class="btn btn-sm <?php echo $lotteryType == 'ssq' ? 'btn-primary' : ''; ?>">双色球</a>
            <a href="prizes.php?type=dlt" class="btn btn-sm <?php echo $lotteryType == 'dlt' ? 'btn-primary' : ''; ?>">大乐透</a>
        </div>
        <div>
            <a href="?recheck=1" class="btn btn-sm btn-danger" onclick="return confirm('将清空现有记录并重新检查所有中奖，确定吗？')">重新检查中奖</a>
        </div>
    </div>
    
    <?php if (empty($prizes)): ?>
        <p style="color:#999;text-align:center;">暂无中奖记录</p>
    <?php else: ?>
    <table>
        <tr>
            <th>彩种</th>
            <th>期号</th>
            <th>我的号码</th>
            <th>奖级</th>
            <th>奖金</th>
            <th>类型</th>
            <th>开奖日期</th>
        </tr>
        <?php foreach ($prizes as $prize): ?>
        <tr>
            <td><?php echo getLotteryTag($prize['lottery_type']); ?></td>
            <td><?php echo $prize['issue_no']; ?></td>
            <td><?php echo formatNumbers($prize['lottery_type'], $prize['my_numbers']); ?></td>
            <td><?php echo $prize['prize_level']; ?>等奖</td>
            <td style="color:#e53935;font-weight:bold;">¥<?php echo number_format($prize['prize_amount'], 0); ?></td>
            <td><?php echo $prize['is_fixed'] ? '<span class="tag tag-fixed">守号</span>' : '单期'; ?></td>
            <td><?php echo $prize['draw_date'] ?? '-'; ?></td>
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
