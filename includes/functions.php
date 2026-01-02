<?php
/**
 * 公共函数
 */

/**
 * 格式化号码显示
 */
function formatNumbers($lotteryType, $numbers) {
    if (is_string($numbers)) {
        $numbers = json_decode($numbers, true);
    }
    
    $html = '';
    if ($lotteryType == 'ssq') {
        foreach ($numbers['red'] as $num) {
            $html .= '<span class="ball ball-red">' . str_pad($num, 2, '0', STR_PAD_LEFT) . '</span>';
        }
        $html .= '<span class="ball ball-blue">' . str_pad($numbers['blue'], 2, '0', STR_PAD_LEFT) . '</span>';
    } else {
        foreach ($numbers['front'] as $num) {
            $html .= '<span class="ball ball-front">' . str_pad($num, 2, '0', STR_PAD_LEFT) . '</span>';
        }
        foreach ($numbers['back'] as $num) {
            $html .= '<span class="ball ball-back">' . str_pad($num, 2, '0', STR_PAD_LEFT) . '</span>';
        }
    }
    return $html;
}

/**
 * 彩种名称
 */
function getLotteryName($type) {
    $names = ['ssq' => '双色球', 'dlt' => '大乐透'];
    return $names[$type] ?? $type;
}

/**
 * 彩种标签
 */
function getLotteryTag($type) {
    return '<span class="tag tag-' . $type . '">' . getLotteryName($type) . '</span>';
}
