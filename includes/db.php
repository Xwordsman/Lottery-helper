<?php
/**
 * 数据库操作封装
 */

require_once __DIR__ . '/config.php';

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $dbDir = dirname(DB_PATH);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0755, true);
        }
        
        $this->pdo = new PDO('sqlite:' . DB_PATH);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        
        $this->initTables();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getPdo() {
        return $this->pdo;
    }

    private function initTables() {
        // 单期购买的号码
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS my_tickets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            lottery_type VARCHAR(10) NOT NULL,
            numbers TEXT NOT NULL,
            issue_no VARCHAR(20) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_tickets_issue ON my_tickets(issue_no)");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_tickets_type ON my_tickets(lottery_type)");

        // 守号
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS fixed_numbers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            lottery_type VARCHAR(10) NOT NULL,
            numbers TEXT NOT NULL,
            start_issue VARCHAR(20) NOT NULL,
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // 开奖结果
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS lottery_results (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            lottery_type VARCHAR(10) NOT NULL,
            issue_no VARCHAR(20) NOT NULL,
            numbers TEXT NOT NULL,
            draw_date DATE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(lottery_type, issue_no)
        )");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_results_issue ON lottery_results(issue_no)");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_results_date ON lottery_results(draw_date)");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_results_type ON lottery_results(lottery_type)");

        // 中奖记录
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS prize_records (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            lottery_type VARCHAR(10) NOT NULL,
            issue_no VARCHAR(20) NOT NULL,
            my_numbers TEXT NOT NULL,
            winning_numbers TEXT NOT NULL,
            prize_level INTEGER NOT NULL,
            prize_amount DECIMAL(10,2) NOT NULL,
            is_fixed INTEGER DEFAULT 0,
            notified INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_prize_issue ON prize_records(issue_no)");

        // 系统设置
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS settings (
            key VARCHAR(50) PRIMARY KEY,
            value TEXT
        )");

        // 初始化默认设置
        $this->initSettings();
    }

    private function initSettings() {
        $defaults = [
            'notify_wechat_enabled' => '0',
            'notify_wechat_key' => '',
            'notify_email_enabled' => '0',
            'notify_email_address' => '',
        ];
        
        $stmt = $this->pdo->prepare("INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)");
        foreach ($defaults as $key => $value) {
            $stmt->execute([$key, $value]);
        }
    }

    public function getSetting($key) {
        $stmt = $this->pdo->prepare("SELECT value FROM settings WHERE key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['value'] : null;
    }

    public function setSetting($key, $value) {
        $stmt = $this->pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
        return $stmt->execute([$key, $value]);
    }
}

function db() {
    return Database::getInstance()->getPdo();
}

function getSetting($key) {
    return Database::getInstance()->getSetting($key);
}

function setSetting($key, $value) {
    return Database::getInstance()->setSetting($key, $value);
}
