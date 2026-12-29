<?php

namespace app\index\controller;

use think\App;
use think\facade\Db;

class Install
{
    protected App $app;
    protected string $lockFile;
    protected string $sqlFile;

    public function __construct(App $app)
    {
        $this->app      = $app;
        $this->lockFile = root_path() . 'config/install/lock/install.lock';
        $this->sqlFile  = root_path() . 'config/install/sql/install_qike.sql';
    }

    public function index()
    {
        $request = $this->app->request;
        $locked  = is_file($this->lockFile);
        if ($locked && !$request->isPost()) return redirect('/');
        if ($locked && $request->isPost()) return json(['code' => 0, 'msg' => '系统已安装，如需重装请删除 config/install/lock/install.lock']);

        if ($request->isPost()) {
            $step = (string)$request->post('step', 'test');
            if (in_array($step, ['test', 'testdb'], true)) return $this->testDb();
            return $this->install();
        }

        $checks   = $this->checks();
        $blocking = count(array_filter($checks, static fn($item) => !$item['ok'] && $item['blocking']));

        return view('install/index', [
            'checks'     => $checks,
            'phpVersion' => PHP_VERSION,
            'blocking'   => $blocking,
            'env'        => [
                'db_host'   => (string)env('DB_HOST', '127.0.0.1'),
                'db_port'   => (string)env('DB_PORT', '3306'),
                'db_name'   => (string)env('DB_NAME', ''),
                'db_prefix' => (string)env('DB_PREFIX', 'ea8_'),
                'db_user'   => (string)env('DB_USER', ''),
                'db_pass'   => (string)env('DB_PASS', ''),
            ],
        ]);
    }

    private function checks(): array
    {
        return [
            ['name' => 'PHP 版本 >= 8.3', 'ok' => version_compare(PHP_VERSION, '8.3.0', '>='), 'blocking' => true, 'current' => PHP_VERSION],
            ['name' => 'PDO MySQL 扩展', 'ok' => extension_loaded('pdo_mysql'), 'blocking' => true, 'current' => extension_loaded('pdo_mysql') ? '已安装' : '未安装'],
            ['name' => 'cURL 扩展', 'ok' => extension_loaded('curl'), 'blocking' => false, 'current' => extension_loaded('curl') ? '已安装' : '未安装'],
            ['name' => 'GD 扩展', 'ok' => extension_loaded('gd'), 'blocking' => false, 'current' => extension_loaded('gd') ? '已安装' : '未安装'],
            ['name' => 'fileinfo 扩展（可选）', 'ok' => extension_loaded('fileinfo'), 'blocking' => false, 'current' => extension_loaded('fileinfo') ? '已安装' : '未安装，不影响主流程'],
            ['name' => 'mbstring 扩展', 'ok' => extension_loaded('mbstring'), 'blocking' => false, 'current' => extension_loaded('mbstring') ? '已安装' : '未安装'],
            ['name' => 'zip 扩展', 'ok' => extension_loaded('zip'), 'blocking' => false, 'current' => extension_loaded('zip') ? '已安装' : '未安装'],
            ['name' => 'openssl 扩展', 'ok' => extension_loaded('openssl'), 'blocking' => false, 'current' => extension_loaded('openssl') ? '已安装' : '未安装'],
            ['name' => 'Redis 扩展（可选）', 'ok' => extension_loaded('redis'), 'blocking' => false, 'current' => extension_loaded('redis') ? '已安装' : '未安装，可用文件缓存'],
            ['name' => 'runtime 目录可写', 'ok' => is_writable(root_path() . 'runtime'), 'blocking' => true, 'current' => is_writable(root_path() . 'runtime') ? '可写' : '不可写'],
            ['name' => 'config 目录可写', 'ok' => is_writable(root_path() . 'config'), 'blocking' => true, 'current' => is_writable(root_path() . 'config') ? '可写' : '不可写'],
        ];
    }

    private function pdo(bool $withDatabase = true): \PDO
    {
        $post = $this->app->request->post();
        $host = trim((string)($post['db_host'] ?? '127.0.0.1'));
        $port = (int)($post['db_port'] ?? 3306);
        $name = trim((string)($post['db_name'] ?? ''));
        $user = trim((string)($post['db_user'] ?? ''));
        $pass = (string)($post['db_pass'] ?? '');
        if ($name === '' || $user === '') throw new \RuntimeException('请填写数据库名和用户名');
        $dsn = "mysql:host={$host};port={$port}" . ($withDatabase ? ";dbname={$name}" : '') . ';charset=utf8mb4';
        return new \PDO($dsn, $user, $pass, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_TIMEOUT => 5,
        ]);
    }

    private function testDb()
    {
        try {
            $this->pdo(false);
        } catch (\Throwable $e) {
            return json(['code' => 0, 'msg' => '数据库连接失败：' . $e->getMessage()]);
        }
        return json(['code' => 1, 'msg' => '数据库连接成功']);
    }

    private function install()
    {
        $post = $this->app->request->post();
        $adminUrl = trim((string)($post['admin_url'] ?? ''));
        $username = trim((string)($post['username'] ?? ''));
        $password = (string)($post['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9]{2,30}$/', $adminUrl)) return json(['code' => 0, 'msg' => '后台地址后缀只能包含字母和数字，长度 2~30 位']);
        if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $username)) return json(['code' => 0, 'msg' => '管理员账号只能包含字母、数字和下划线，长度 4~30 位']);
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            return json(['code' => 0, 'msg' => '管理员密码至少 8 位，且必须同时包含字母和数字']);
        }
        if (!is_file($this->sqlFile)) return json(['code' => 0, 'msg' => '缺少初始化 SQL 文件']);

        $prefix = trim((string)($post['db_prefix'] ?? 'ea8_'));
        $prefix = $prefix === '' ? 'ea8_' : rtrim($prefix, '_') . '_';
        $cover  = (string)($post['cover'] ?? '0') === '1';

        try {
            try {
                // 优先使用宝塔里已创建好的数据库（宝塔数据库用户通常没有 CREATE DATABASE 权限）
                $pdo = $this->pdo(true);
            } catch (\Throwable $e) {
                $server = $this->pdo(false);
                $dbName = (string)$post['db_name'];
                $server->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo = $this->pdo(true);
            }
        } catch (\Throwable $e) {
            return json(['code' => 0, 'msg' => '数据库连接失败，请先在宝塔创建数据库并授权：' . $e->getMessage()]);
        }

        try {
            if ($cover) {
                $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
                $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
                foreach ($tables as $table) $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            }

            $sql = (string)file_get_contents($this->sqlFile);
            if ($prefix !== 'ea8_') $sql = str_replace('ea8_', $prefix, $sql);
            $pdo->exec('SET NAMES utf8mb4');
            foreach (preg_split('/;\s*\n/', $sql) as $statement) {
                $lines = preg_split('/\r?\n/', (string)$statement);
                $lines = array_filter($lines, static fn($line) => !str_starts_with(ltrim($line), '--'));
                $statement = trim(implode("\n", $lines));
                if ($statement === '') continue;
                $pdo->exec($statement);
            }

            $adminTable = $prefix . 'system_admin';
            $stmt = $pdo->prepare("UPDATE `{$adminTable}` SET `username` = ?, `password` = ? WHERE `id` = 1");
            $stmt->execute([$username, password($password)]);

            $this->writeEnv($post, $prefix, $adminUrl);
            $this->writeLock();
        } catch (\Throwable $e) {
            return json(['code' => 0, 'msg' => '安装失败：' . $e->getMessage()]);
        }

        return json(['code' => 1, 'msg' => '安装成功', 'url' => '/' . $adminUrl . '/']);
    }

    private function writeEnv(array $post, string $prefix, string $adminUrl): void
    {
        $lines = [
            'APP_DEBUG = false',
            'DB_TYPE = mysql',
            'DB_HOST = ' . trim((string)($post['db_host'] ?? '127.0.0.1')),
            'DB_PORT = ' . trim((string)($post['db_port'] ?? '3306')),
            'DB_NAME = ' . trim((string)($post['db_name'] ?? '')),
            'DB_USER = ' . trim((string)($post['db_user'] ?? '')),
            'DB_PASS = ' . (string)($post['db_pass'] ?? ''),
            'DB_CHARSET = utf8mb4',
            'DB_PREFIX = ' . $prefix,
            'REDIS_HOST = ' . trim((string)($post['redis_host'] ?? '127.0.0.1')),
            'REDIS_PORT = ' . trim((string)($post['redis_port'] ?? '6379')),
            'REDIS_PASSWORD = ' . (string)($post['redis_pass'] ?? ''),
            'REDIS_DATABASE = ' . trim((string)($post['redis_db'] ?? '0')),
            'CACHE_DRIVER = file',
            '',
            '[EASYADMIN]',
            'ADMIN = ' . $adminUrl,
            'IS_DEMO = false',
            '',
        ];
        file_put_contents(root_path() . '.env', implode("\n", $lines));
    }

    private function writeLock(): void
    {
        $dir = dirname($this->lockFile);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents($this->lockFile, date('Y-m-d H:i:s'));
    }
}
