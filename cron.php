<?php
/**
 * 定时任务脚本
 * 
 * 建议配置cron每天晚上22:00执行：
 * 0 22 * * * php /path/to/lottery/cron.php
 * 
 * 或者Windows任务计划程序
 */

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/crawler.php';
require_once __DIR__ . '/includes/prize_checker.php';

echo "[" . date('Y-m-d H:i:s') . "] 开始执行定时任务\n";

// 1. 采集开奖数据
echo "正在采集双色球...\n";
$ssqResult = Crawler::crawlSSQ(10);
echo isset($ssqResult['message']) ? $ssqResult['message'] : $ssqResult['error'];
echo "\n";

echo "正在采集大乐透...\n";
$dltResult = Crawler::crawlDLT(10);
echo isset($dltResult['message']) ? $dltResult['message'] : $dltResult['error'];
echo "\n";

// 2. 检查中奖
echo "正在检查中奖...\n";
$newPrizes = PrizeChecker::checkAllAndSave();

if (!empty($newPrizes)) {
    echo "发现 " . count($newPrizes) . " 条新中奖记录！\n";
    
    // 3. 发送通知
    echo "正在发送通知...\n";
    PrizeChecker::sendPrizeNotify($newPrizes);
    echo "通知已发送\n";
} else {
    echo "暂无新中奖记录\n";
}

echo "[" . date('Y-m-d H:i:s') . "] 定时任务执行完成\n";
