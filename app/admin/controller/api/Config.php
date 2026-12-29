<?php

namespace app\admin\controller\api;

use app\admin\model\ApiConfig as ApiConfigModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;

#[ControllerAnnotation(title: '接口配置')]
class Config extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiConfigModel();
    }

    #[NodeAnnotation(title: '配置页', auth: true)]
    public function index(Request $request): string
    {
        $data = [];
        foreach (ApiConfigModel::select() as $row) {
            $data[$row->group][$row->name] = $row->value;
        }
        $this->assign('data', $data);

        $cacheDriver = (string)($data['cache']['cache_driver'] ?? 'file');
        $this->assign('cache_driver', $cacheDriver);
        $this->assign('redis_host', (string)env('REDIS_HOST', '127.0.0.1'));
        $this->assign('redis_port', (string)env('REDIS_PORT', '6379'));
        $this->assign('redis_pass_set', (string)env('REDIS_PASSWORD', '') !== '');
        $this->assign('redis_ext', extension_loaded('redis'));

        [$queueOk, $queueErr] = $this->checkRedis();
        $this->assign('log_queue_ok', $queueOk);
        $this->assign('log_queue_err', $queueErr);

        return $this->fetch();
    }

    #[NodeAnnotation(title: '保存配置', auth: true)]
    public function save(): void
    {
        $this->checkPostRequest();
        $post  = $this->request->post();
        $group = trim((string)($post['group'] ?? ''));
        if ($group === '') $this->error('缺少配置分组');
        unset($post['group']);

        foreach ($post as $name => $value) {
            if (is_array($value)) $value = implode(',', $value);
            $row = ApiConfigModel::where(['group' => $group, 'name' => $name])->find();
            if ($row) {
                $row->save(['value' => (string)$value]);
            } else {
                (new ApiConfigModel())->save([
                    'group' => $group,
                    'name'  => $name,
                    'value' => (string)$value,
                    'title' => $name,
                ]);
            }
        }
        $this->success('保存成功');
    }

    #[NodeAnnotation(title: '切换缓存', auth: true)]
    public function cacheSave(): void
    {
        $this->checkPostRequest();
        $driver = (string)$this->request->post('cache_driver', 'file');
        if (!in_array($driver, ['file', 'redis'], true)) $this->error('缓存驱动不合法');

        if ($driver === 'redis') {
            [$ok, $err] = $this->checkRedis();
            if (!$ok) $this->error('Redis 连接失败：' . $err);
        }

        $row = ApiConfigModel::where(['group' => 'cache', 'name' => 'cache_driver'])->find();
        if ($row) {
            $row->save(['value' => $driver]);
        } else {
            (new ApiConfigModel())->save([
                'group' => 'cache',
                'name'  => 'cache_driver',
                'value' => $driver,
                'title' => 'cache_driver',
            ]);
        }
        $this->success('保存成功');
    }

    #[NodeAnnotation(title: '测试缓存', auth: true)]
    public function cacheTest(): void
    {
        [$ok, $err] = $this->checkRedis();
        $ok ? $this->success('Redis 连接成功') : $this->error('Redis 连接失败：' . $err);
    }

    #[NodeAnnotation(title: '测试邮件', auth: true)]
    public function testMail(): void
    {
        $this->checkPostRequest();
        $post = $this->request->post();
        $to   = trim((string)($post['to'] ?? ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) $this->error('请输入正确的收件邮箱');

        $cfg = [];
        foreach (['mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_encryption', 'mail_from', 'mail_from_name'] as $key) {
            if (isset($post[$key])) $cfg[$key] = $post[$key];
        }
        $siteName = siteName();
        $html = '<div style="padding:20px;font-family:Arial,\'Microsoft YaHei\',sans-serif">'
            . '<h2 style="margin:0 0 12px;font-size:18px">' . htmlspecialchars((string)$siteName) . ' 邮件配置测试</h2>'
            . '<p style="color:#555;line-height:1.8">收到这封邮件说明 SMTP 配置正确，邮件发送功能已可用。</p>'
            . '</div>';
        try {
            \app\common\service\EmailService::sendWithConfig($cfg, $to, (string)$siteName . ' - 邮件配置测试', $html, '收到这封邮件说明 SMTP 配置正确。', 'test');
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('测试邮件已发送');
    }

    #[NodeAnnotation(title: '测试短信', auth: true)]
    public function testSms(): void
    {
        $this->checkPostRequest();
        $post   = $this->request->post();
        $mobile = trim((string)($post['to'] ?? ''));
        if (!preg_match('/^1[3-9]\d{9}$/', $mobile)) $this->error('请输入正确的手机号');

        $cfg = [];
        foreach (['sms_access_key_id', 'sms_access_key_secret', 'sms_sign_name', 'sms_template_code'] as $key) {
            if (isset($post[$key])) $cfg[$key] = $post[$key];
        }
        try {
            \app\common\service\SmsService::sendCodeWithConfig($cfg, $mobile, (string)random_int(100000, 999999), 'test');
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
        }
        $this->success('测试短信已发送');
    }

    /**
     * 检测 Redis 连通性
     * @return array{0: bool, 1: string}
     */
    private function checkRedis(): array
    {
        $host = (string)env('REDIS_HOST', '127.0.0.1');
        $port = (int)env('REDIS_PORT', 6379);
        try {
            $fp = @fsockopen($host, $port, $errno, $errstr, 2);
            if (!$fp) return [false, $errstr ?: ('无法连接 ' . $host . ':' . $port)];
            fclose($fp);
            return [true, ''];
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }
    }
}
