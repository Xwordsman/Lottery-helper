<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? '彩票助手'; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f5f5f5; color: #333; line-height: 1.6; }
        .container { max-width: 900px; margin: 0 auto; padding: 20px; }
        
        /* 导航 */
        .nav { background: #1976d2; padding: 15px 20px; margin-bottom: 20px; border-radius: 8px; }
        .nav a { color: white; text-decoration: none; margin-right: 20px; font-size: 14px; }
        .nav a:hover { text-decoration: underline; }
        .nav a.active { font-weight: bold; }
        
        /* 卡片 */
        .card { background: white; border-radius: 8px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .card h2 { font-size: 18px; margin-bottom: 15px; color: #1976d2; }
        
        /* 表单 */
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #1976d2; }
        .form-row { display: flex; gap: 15px; }
        .form-row .form-group { flex: 1; }
        
        /* 按钮 */
        .btn { display: inline-block; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; text-decoration: none; }
        .btn-primary { background: #1976d2; color: white; }
        .btn-primary:hover { background: #1565c0; }
        .btn-success { background: #388e3c; color: white; }
        .btn-danger { background: #d32f2f; color: white; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        
        /* 表格 */
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f9f9f9; font-weight: 500; }
        tr:hover { background: #f5f5f5; }
        
        /* 号码球 */
        .ball { display: inline-block; width: 28px; height: 28px; line-height: 28px; text-align: center; border-radius: 50%; color: white; font-size: 12px; margin: 2px; }
        .ball-red { background: #e53935; }
        .ball-blue { background: #1976d2; }
        .ball-front { background: #e53935; }
        .ball-back { background: #1976d2; }
        
        /* 消息 */
        .alert { padding: 12px 15px; border-radius: 4px; margin-bottom: 15px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; }
        .alert-error { background: #ffebee; color: #c62828; }
        .alert-info { background: #e3f2fd; color: #1565c0; }
        
        /* 标签 */
        .tag { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 12px; }
        .tag-ssq { background: #ffebee; color: #c62828; }
        .tag-dlt { background: #e3f2fd; color: #1565c0; }
        .tag-fixed { background: #fff3e0; color: #e65100; }
        
        /* 统计 */
        .stats { display: flex; gap: 15px; margin-bottom: 20px; }
        .stat-item { flex: 1; background: white; padding: 15px; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-value { font-size: 24px; font-weight: bold; color: #1976d2; }
        .stat-label { font-size: 12px; color: #666; }
        
        /* 复选框 */
        .checkbox-group { display: flex; align-items: center; gap: 8px; }
        .checkbox-group input[type="checkbox"] { width: auto; }
    </style>
</head>
<body>
<div class="container">
    <div class="nav">
        <a href="index.php" <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : ''; ?>>首页</a>
        <a href="add_ticket.php" <?php echo basename($_SERVER['PHP_SELF']) == 'add_ticket.php' ? 'class="active"' : ''; ?>>录入号码</a>
        <a href="my_tickets.php" <?php echo basename($_SERVER['PHP_SELF']) == 'my_tickets.php' ? 'class="active"' : ''; ?>>我的号码</a>
        <a href="fixed_numbers.php" <?php echo basename($_SERVER['PHP_SELF']) == 'fixed_numbers.php' ? 'class="active"' : ''; ?>>守号管理</a>
        <a href="results.php" <?php echo basename($_SERVER['PHP_SELF']) == 'results.php' ? 'class="active"' : ''; ?>>开奖结果</a>
        <a href="add_result.php" <?php echo basename($_SERVER['PHP_SELF']) == 'add_result.php' ? 'class="active"' : ''; ?>>录入开奖</a>
        <a href="prizes.php" <?php echo basename($_SERVER['PHP_SELF']) == 'prizes.php' ? 'class="active"' : ''; ?>>中奖记录</a>
        <a href="settings.php" <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'class="active"' : ''; ?>>设置</a>
        <a href="logout.php" style="float:right;">退出</a>
    </div>
