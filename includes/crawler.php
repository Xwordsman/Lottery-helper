<?php
/**
 * 开奖数据采集 - 500彩票网
 */

require_once __DIR__ . '/db.php';

class Crawler {
    
    /**
     * 通用请求方法
     */
    private static function fetch($url) {
        // 加上时间戳防止缓存
        $url .= (strpos($url, '?') !== false ? '&' : '?') . '_t=' . time();
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_ENCODING, 'gzip, deflate'); // 支持压缩
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language: zh-CN,zh;q=0.9',
            'Cache-Control: no-cache',
            'Pragma: no-cache',
        ]);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($error) {
            return ['success' => false, 'error' => "cURL错误: {$error}"];
        }
        if ($httpCode != 200) {
            return ['success' => false, 'error' => "HTTP错误: {$httpCode}"];
        }
        
        return ['success' => true, 'data' => $response];
    }
    
    /**
     * 采集双色球
     */
    public static function crawlSSQ($limit = 30) {
        $url = "https://datachart.500.com/ssq/history/newinc/history.php?limit={$limit}";
        $response = self::fetch($url);
        
        if (!$response['success']) {
            return $response;
        }
        
        $html = $response['data'];
        $count = 0;
        
        // 匹配每一行数据
        // 格式: <tr class="t_tr1">...<td>期号</td><td class="t_cfont2">红1</td>...<td class="t_cfont4">蓝</td>...<td>日期</td></tr>
        preg_match_all('/<tr class="t_tr1">(.*?)<\/tr>/s', $html, $rows);
        
        foreach ($rows[1] as $row) {
            // 提取期号 - 第一个<td>标签内容
            if (!preg_match('/<td[^>]*>(\d{5})<\/td>/', $row, $issueMatch)) {
                continue;
            }
            $issueNo = $issueMatch[1];
            
            // 提取红球 - class包含t_cfont2的td
            preg_match_all('/<td class="t_cfont2">(\d{2})<\/td>/', $row, $redMatches);
            if (count($redMatches[1]) < 6) {
                continue;
            }
            $red = array_slice($redMatches[1], 0, 6);
            
            // 提取蓝球 - class包含t_cfont4的第一个td
            if (!preg_match('/<td class="t_cfont4">(\d{2})<\/td>/', $row, $blueMatch)) {
                continue;
            }
            $blue = $blueMatch[1];
            
            // 提取日期 - 最后一个日期格式的td
            preg_match('/(\d{4}-\d{2}-\d{2})<\/td>/', $row, $dateMatch);
            $drawDate = $dateMatch[1] ?? date('Y-m-d');
            
            $numbers = json_encode(['red' => $red, 'blue' => $blue]);
            
            $stmt = db()->prepare("INSERT OR IGNORE INTO lottery_results (lottery_type, issue_no, numbers, draw_date) VALUES (?, ?, ?, ?)");
            if ($stmt->execute(['ssq', $issueNo, $numbers, $drawDate])) {
                if ($stmt->rowCount() > 0) $count++;
            }
        }
        
        return ['success' => true, 'count' => $count, 'message' => "双色球采集完成，新增{$count}期"];
    }
    
    /**
     * 采集大乐透
     */
    public static function crawlDLT($limit = 30) {
        $url = "https://datachart.500.com/dlt/history/newinc/history.php?limit={$limit}";
        $response = self::fetch($url);
        
        if (!$response['success']) {
            return $response;
        }
        
        $html = $response['data'];
        $count = 0;
        
        // 先提取tbody内容
        if (!preg_match('/<tbody id="tdata">(.*?)<\/tbody>/s', $html, $tbodyMatch)) {
            return ['success' => false, 'error' => '未找到数据表格'];
        }
        $tbody = $tbodyMatch[1];
        
        // 匹配每一行数据
        preg_match_all('/<tr class="t_tr1">(.*?)<\/tr>/s', $tbody, $rows);
        
        foreach ($rows[1] as $row) {
            // 跳过表头行
            if (strpos($row, '>1</td>') !== false && strpos($row, '>2</td>') !== false && strpos($row, '>3</td>') !== false) {
                continue;
            }
            
            // 提取期号 - 匹配5位数字
            if (!preg_match('/>(\d{5})</', $row, $issueMatch)) {
                continue;
            }
            $issueNo = $issueMatch[1];
            
            // 提取前区 - class为cfont2的td（5个）
            preg_match_all('/class="cfont2">(\d{2})</', $row, $frontMatches);
            if (count($frontMatches[1]) < 5) {
                continue;
            }
            $front = array_slice($frontMatches[1], 0, 5);
            
            // 提取后区 - class为cfont4的td（2个）
            preg_match_all('/class="cfont4">(\d{2})</', $row, $backMatches);
            if (count($backMatches[1]) < 2) {
                continue;
            }
            $back = array_slice($backMatches[1], 0, 2);
            
            // 提取日期
            preg_match('/(\d{4}-\d{2}-\d{2})</', $row, $dateMatch);
            $drawDate = $dateMatch[1] ?? date('Y-m-d');
            
            $numbers = json_encode(['front' => $front, 'back' => $back]);
            
            $stmt = db()->prepare("INSERT OR IGNORE INTO lottery_results (lottery_type, issue_no, numbers, draw_date) VALUES (?, ?, ?, ?)");
            if ($stmt->execute(['dlt', $issueNo, $numbers, $drawDate])) {
                if ($stmt->rowCount() > 0) $count++;
            }
        }
        
        return ['success' => true, 'count' => $count, 'message' => "大乐透采集完成，新增{$count}期"];
    }

    /**
     * 采集全部
     */
    public static function crawlAll($limit = 30) {
        $ssqResult = self::crawlSSQ($limit);
        $dltResult = self::crawlDLT($limit);
        
        return [
            'ssq' => $ssqResult,
            'dlt' => $dltResult
        ];
    }
}
