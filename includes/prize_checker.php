<?php
/**
 * 中奖检查
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/notify.php';

class PrizeChecker {
    
    /**
     * 双色球中奖规则
     * 返回 [等级, 奖金]
     */
    public static function checkSSQ($myNumbers, $winningNumbers) {
        $myRed = $myNumbers['red'];
        $myBlue = $myNumbers['blue'];
        $winRed = $winningNumbers['red'];
        $winBlue = $winningNumbers['blue'];
        
        // 计算匹配数
        $redMatch = count(array_intersect($myRed, $winRed));
        $blueMatch = ($myBlue == $winBlue) ? 1 : 0;
        
        // 判断等级
        if ($redMatch == 6 && $blueMatch == 1) return [1, 5000000]; // 一等奖（浮动，按500万算）
        if ($redMatch == 6 && $blueMatch == 0) return [2, 100000];  // 二等奖（浮动）
        if ($redMatch == 5 && $blueMatch == 1) return [3, 3000];
        if (($redMatch == 5 && $blueMatch == 0) || ($redMatch == 4 && $blueMatch == 1)) return [4, 200];
        if (($redMatch == 4 && $blueMatch == 0) || ($redMatch == 3 && $blueMatch == 1)) return [5, 10];
        if ($blueMatch == 1) return [6, 5]; // 只中蓝球
        
        return [0, 0]; // 未中奖
    }
    
    /**
     * 大乐透中奖规则（2019年新规则）
     * 前区35选5，后区12选2
     */
    public static function checkDLT($myNumbers, $winningNumbers) {
        $myFront = $myNumbers['front'];
        $myBack = $myNumbers['back'];
        $winFront = $winningNumbers['front'];
        $winBack = $winningNumbers['back'];
        
        $frontMatch = count(array_intersect($myFront, $winFront));
        $backMatch = count(array_intersect($myBack, $winBack));
        
        // 大乐透中奖规则（正确版本）
        // 一等奖：5+2
        if ($frontMatch == 5 && $backMatch == 2) return [1, 10000000];
        // 二等奖：5+1
        if ($frontMatch == 5 && $backMatch == 1) return [2, 500000];
        // 三等奖：5+0
        if ($frontMatch == 5 && $backMatch == 0) return [3, 10000];
        // 四等奖：4+2
        if ($frontMatch == 4 && $backMatch == 2) return [4, 3000];
        // 五等奖：4+1
        if ($frontMatch == 4 && $backMatch == 1) return [5, 300];
        // 六等奖：3+2 或 4+0
        if (($frontMatch == 3 && $backMatch == 2) || ($frontMatch == 4 && $backMatch == 0)) return [6, 200];
        // 七等奖：3+1
        if ($frontMatch == 3 && $backMatch == 1) return [7, 100];
        // 八等奖：2+2 或 3+0
        if (($frontMatch == 2 && $backMatch == 2) || ($frontMatch == 3 && $backMatch == 0)) return [8, 15];
        // 九等奖：2+1 或 1+2 或 0+2
        if (($frontMatch == 2 && $backMatch == 1) || ($frontMatch == 1 && $backMatch == 2) || ($frontMatch == 0 && $backMatch == 2)) return [9, 5];
        
        return [0, 0]; // 未中奖
    }

    /**
     * 检查指定期号的中奖情况
     */
    public static function checkIssue($lotteryType, $issueNo) {
        // 获取开奖结果
        $stmt = db()->prepare("SELECT numbers FROM lottery_results WHERE lottery_type = ? AND issue_no = ?");
        $stmt->execute([$lotteryType, $issueNo]);
        $result = $stmt->fetch();
        
        if (!$result) {
            return ['success' => false, 'error' => '未找到该期开奖结果'];
        }
        
        $winningNumbers = json_decode($result['numbers'], true);
        $prizes = [];
        
        // 检查单期购买的号码
        $stmt = db()->prepare("SELECT id, numbers FROM my_tickets WHERE lottery_type = ? AND issue_no = ?");
        $stmt->execute([$lotteryType, $issueNo]);
        $tickets = $stmt->fetchAll();
        
        foreach ($tickets as $ticket) {
            $myNumbers = json_decode($ticket['numbers'], true);
            $prizeResult = self::checkNumbers($lotteryType, $myNumbers, $winningNumbers);
            
            if ($prizeResult[0] > 0) {
                $prizes[] = [
                    'ticket_id' => $ticket['id'],
                    'my_numbers' => $myNumbers,
                    'prize_level' => $prizeResult[0],
                    'prize_amount' => $prizeResult[1],
                    'is_fixed' => 0
                ];
            }
        }
        
        // 检查守号
        $stmt = db()->prepare("SELECT id, numbers FROM fixed_numbers WHERE lottery_type = ? AND is_active = 1 AND start_issue <= ?");
        $stmt->execute([$lotteryType, $issueNo]);
        $fixedNumbers = $stmt->fetchAll();
        
        foreach ($fixedNumbers as $fixed) {
            $myNumbers = json_decode($fixed['numbers'], true);
            $prizeResult = self::checkNumbers($lotteryType, $myNumbers, $winningNumbers);
            
            if ($prizeResult[0] > 0) {
                $prizes[] = [
                    'fixed_id' => $fixed['id'],
                    'my_numbers' => $myNumbers,
                    'prize_level' => $prizeResult[0],
                    'prize_amount' => $prizeResult[1],
                    'is_fixed' => 1
                ];
            }
        }
        
        return ['success' => true, 'prizes' => $prizes, 'winning_numbers' => $winningNumbers];
    }
    
    /**
     * 根据彩种检查号码
     */
    private static function checkNumbers($lotteryType, $myNumbers, $winningNumbers) {
        if ($lotteryType == 'ssq') {
            return self::checkSSQ($myNumbers, $winningNumbers);
        } else {
            return self::checkDLT($myNumbers, $winningNumbers);
        }
    }
    
    /**
     * 检查所有未检查的期号并保存中奖记录
     */
    public static function checkAllAndSave() {
        $newPrizes = [];
        
        // 获取所有开奖结果
        $results = db()->query("SELECT lottery_type, issue_no, numbers FROM lottery_results ORDER BY issue_no DESC")->fetchAll();
        
        foreach ($results as $result) {
            $lotteryType = $result['lottery_type'];
            $issueNo = $result['issue_no'];
            $winningNumbers = json_decode($result['numbers'], true);
            
            // 检查单期号码
            $stmt = db()->prepare("SELECT id, numbers FROM my_tickets WHERE lottery_type = ? AND issue_no = ?");
            $stmt->execute([$lotteryType, $issueNo]);
            $tickets = $stmt->fetchAll();
            
            foreach ($tickets as $ticket) {
                // 检查是否已有记录
                $checkStmt = db()->prepare("SELECT id FROM prize_records WHERE lottery_type = ? AND issue_no = ? AND my_numbers = ? AND is_fixed = 0");
                $checkStmt->execute([$lotteryType, $issueNo, $ticket['numbers']]);
                if ($checkStmt->fetch()) continue;
                
                $myNumbers = json_decode($ticket['numbers'], true);
                $prizeResult = self::checkNumbers($lotteryType, $myNumbers, $winningNumbers);
                
                if ($prizeResult[0] > 0) {
                    self::savePrizeRecord($lotteryType, $issueNo, $ticket['numbers'], json_encode($winningNumbers), $prizeResult[0], $prizeResult[1], 0);
                    $newPrizes[] = [
                        'lottery_type' => $lotteryType,
                        'issue_no' => $issueNo,
                        'my_numbers' => $myNumbers,
                        'prize_level' => $prizeResult[0],
                        'prize_amount' => $prizeResult[1],
                        'is_fixed' => 0
                    ];
                }
            }
            
            // 检查守号
            $stmt = db()->prepare("SELECT id, numbers FROM fixed_numbers WHERE lottery_type = ? AND is_active = 1 AND start_issue <= ?");
            $stmt->execute([$lotteryType, $issueNo]);
            $fixedNumbers = $stmt->fetchAll();
            
            foreach ($fixedNumbers as $fixed) {
                $checkStmt = db()->prepare("SELECT id FROM prize_records WHERE lottery_type = ? AND issue_no = ? AND my_numbers = ? AND is_fixed = 1");
                $checkStmt->execute([$lotteryType, $issueNo, $fixed['numbers']]);
                if ($checkStmt->fetch()) continue;
                
                $myNumbers = json_decode($fixed['numbers'], true);
                $prizeResult = self::checkNumbers($lotteryType, $myNumbers, $winningNumbers);
                
                if ($prizeResult[0] > 0) {
                    self::savePrizeRecord($lotteryType, $issueNo, $fixed['numbers'], json_encode($winningNumbers), $prizeResult[0], $prizeResult[1], 1);
                    $newPrizes[] = [
                        'lottery_type' => $lotteryType,
                        'issue_no' => $issueNo,
                        'my_numbers' => $myNumbers,
                        'prize_level' => $prizeResult[0],
                        'prize_amount' => $prizeResult[1],
                        'is_fixed' => 1
                    ];
                }
            }
        }
        
        return $newPrizes;
    }
    
    /**
     * 保存中奖记录
     */
    private static function savePrizeRecord($lotteryType, $issueNo, $myNumbers, $winningNumbers, $prizeLevel, $prizeAmount, $isFixed) {
        $stmt = db()->prepare("INSERT INTO prize_records (lottery_type, issue_no, my_numbers, winning_numbers, prize_level, prize_amount, is_fixed) VALUES (?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$lotteryType, $issueNo, $myNumbers, $winningNumbers, $prizeLevel, $prizeAmount, $isFixed]);
    }
    
    /**
     * 发送中奖通知
     */
    public static function sendPrizeNotify($prizes) {
        if (empty($prizes)) return;
        
        $lotteryNames = ['ssq' => '双色球', 'dlt' => '大乐透'];
        
        $title = '🎉 恭喜中奖！';
        $content = "您有新的中奖记录：\n\n";
        
        $totalAmount = 0;
        foreach ($prizes as $prize) {
            $typeName = $lotteryNames[$prize['lottery_type']] ?? $prize['lottery_type'];
            $fixedTag = $prize['is_fixed'] ? '【守号】' : '';
            $content .= "- {$typeName} 第{$prize['issue_no']}期 {$fixedTag}\n";
            $content .= "  {$prize['prize_level']}等奖，奖金：{$prize['prize_amount']}元\n\n";
            $totalAmount += $prize['prize_amount'];
        }
        
        $content .= "本次共中奖：{$totalAmount}元";
        
        Notify::send($title, $content);
        
        // 标记已通知
        foreach ($prizes as $prize) {
            $stmt = db()->prepare("UPDATE prize_records SET notified = 1 WHERE lottery_type = ? AND issue_no = ? AND my_numbers = ?");
            $stmt->execute([$prize['lottery_type'], $prize['issue_no'], json_encode($prize['my_numbers'])]);
        }
    }
}
