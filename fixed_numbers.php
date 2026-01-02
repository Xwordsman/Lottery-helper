<?php
/**
 * 守号管理
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$pageTitle = '守号管理';
$message = '';

// 操作处理
if (isset($_GET['action'])) {
    $id = intval($_GET['id'] ?? 0);
    $action = $_GET['action'];
    
    if ($action == 'delete') {
        $stmt = db()->prepare("DELETE FROM fixed_numbers WHERE id = ?");
        $stmt->execute([$id]);
        $message = '删除成功';
    } elseif ($action == 'toggle') {
        $stmt = db()->prepare("UPDATE fixed_numbers SET is_active = 1 - is_active WHERE id = ?");
        $stmt->execute([$id]);
        $message = '状态已更新';
    }
}

$fixedNumbers = db()->query("SELECT * FROM fixed_numbers ORDER BY is_active DESC, created_at DESC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-success"><?php echo $message; ?></div>
<?php endif; ?>

<div class="card">
    <h2>守号管理</h2>
    <p style="color:#666;margin-bottom:15px;font-size:14px;">守号会自动参与每期开奖对比，无需每期录入。</p>
    
    <?php if (empty($fixedNumbers)): ?>
        <p style="color:#999;text-align:center;">暂无守号，<a href="add_ticket.php">去添加</a></p>
    <?php else: ?>
    <table>
        <tr>
            <th>彩种</th>
            <th>号码</th>
            <th>开始期号</th>
            <th>状态</th>
            <th>添加时间</th>
            <th>操作</th>
        </tr>
        <?php foreach ($fixedNumbers as $fixed): ?>
        <tr style="<?php echo $fixed['is_active'] ? '' : 'opacity:0.5;'; ?>">
            <td><?php echo getLotteryTag($fixed['lottery_type']); ?></td>
            <td><?php echo formatNumbers($fixed['lottery_type'], $fixed['numbers']); ?></td>
            <td><?php echo $fixed['start_issue']; ?></td>
            <td>
                <?php if ($fixed['is_active']): ?>
                    <span style="color:#388e3c;">● 启用</span>
                <?php else: ?>
                    <span style="color:#999;">○ 停用</span>
                <?php endif; ?>
            </td>
            <td><?php echo $fixed['created_at']; ?></td>
            <td>
                <a href="?action=toggle&id=<?php echo $fixed['id']; ?>" class="btn btn-sm"><?php echo $fixed['is_active'] ? '停用' : '启用'; ?></a>
                <a href="?action=delete&id=<?php echo $fixed['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('确定删除？')">删除</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
