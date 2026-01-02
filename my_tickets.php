<?php
/**
 * 我的号码列表
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$pageTitle = '我的号码';
$message = '';

// 删除操作
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = db()->prepare("DELETE FROM my_tickets WHERE id = ?");
    $stmt->execute([$id]);
    $message = '删除成功';
}

// 筛选
$lotteryType = $_GET['type'] ?? '';
$where = '';
$params = [];
if ($lotteryType) {
    $where = 'WHERE lottery_type = ?';
    $params[] = $lotteryType;
}

$tickets = db()->prepare("SELECT * FROM my_tickets $where ORDER BY issue_no DESC, created_at DESC");
$tickets->execute($params);
$tickets = $tickets->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-success"><?php echo $message; ?></div>
<?php endif; ?>

<div class="card">
    <h2>我的号码</h2>
    
    <div style="margin-bottom:15px;">
        <a href="my_tickets.php" class="btn btn-sm <?php echo !$lotteryType ? 'btn-primary' : ''; ?>">全部</a>
        <a href="my_tickets.php?type=ssq" class="btn btn-sm <?php echo $lotteryType == 'ssq' ? 'btn-primary' : ''; ?>">双色球</a>
        <a href="my_tickets.php?type=dlt" class="btn btn-sm <?php echo $lotteryType == 'dlt' ? 'btn-primary' : ''; ?>">大乐透</a>
    </div>
    
    <?php if (empty($tickets)): ?>
        <p style="color:#999;text-align:center;">暂无号码，<a href="add_ticket.php">去录入</a></p>
    <?php else: ?>
    <table>
        <tr>
            <th>彩种</th>
            <th>期号</th>
            <th>号码</th>
            <th>录入时间</th>
            <th>操作</th>
        </tr>
        <?php foreach ($tickets as $ticket): ?>
        <tr>
            <td><?php echo getLotteryTag($ticket['lottery_type']); ?></td>
            <td><?php echo $ticket['issue_no']; ?></td>
            <td><?php echo formatNumbers($ticket['lottery_type'], $ticket['numbers']); ?></td>
            <td><?php echo $ticket['created_at']; ?></td>
            <td>
                <a href="?delete=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('确定删除？')">删除</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
