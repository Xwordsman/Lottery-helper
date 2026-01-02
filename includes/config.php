<?php
/**
 * 配置文件
 */

// 数据库路径
define('DB_PATH', __DIR__ . '/../data/lottery.db');

// 时区设置
date_default_timezone_set('Asia/Shanghai');

// 采集源配置
define('CRAWL_SSQ_URL', 'https://www.cwl.gov.cn/cwl_admin/front/cwlkj/search/kjxx/findDrawNotice?name=ssq&pageNo=1&pageSize=30&systemType=PC');
define('CRAWL_DLT_URL', 'https://webapi.sporttery.cn/gateway/lottery/getHistoryPageListV1.qry?gameNo=85&provinceId=0&pageSize=30&is498=1&pageNo=1');

// Server酱配置（微信通知）
// 申请地址：https://sct.ftqq.com/
define('SERVERCHAN_KEY', '');

// 邮件SMTP配置
define('SMTP_HOST', 'smtp.qq.com');
define('SMTP_PORT', 465);
define('SMTP_USER', '');
define('SMTP_PASS', ''); // QQ邮箱用授权码
define('SMTP_FROM', '');
define('SMTP_FROM_NAME', '彩票助手');
