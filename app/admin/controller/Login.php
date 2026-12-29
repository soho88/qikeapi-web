<?php

namespace app\admin\controller;

use app\admin\model\SystemAdmin;
use app\common\controller\AdminController;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use app\Request;
use think\Response;

class Login extends AdminController
{

    protected bool $ignoreLogin = true;

    public function initialize(): void
    {
        parent::initialize();
        $action = $this->request->action();
        if (!empty($this->adminUid) && !in_array($action, ['out'])) {
            $adminModuleName = config('admin.alias_name');
            $this->success('已登录，无需再次登录', [], __url("@{$adminModuleName}"));
        }
    }

    /**
     * 用户登录
     * @param Request $request
     * @return string
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function index(Request $request): string
    {
        $captcha = (int)env('EASYADMIN.CAPTCHA', 1);
        if (!function_exists('imagecreatetruecolor')) $captcha = 0;
        if (!$request->isPost()) {
            $cfTurnstile = 0;
            $widget      = null;
            return $this->fetch('', compact('captcha', 'cfTurnstile', 'widget'));
        }
        $post = $request->post();
        $rule = [
            'username|用户名'         => 'require',
            'password|密码'           => 'require',
            'keep_login|是否保持登录' => 'require',
        ];
        if ($captcha === 1) {
            $code = strtolower((string)session('admin_captcha'));
            if ($code === '' || strtolower(trim((string)($post['captcha'] ?? ''))) !== $code) {
                $this->error('验证码错误');
            }
            session('admin_captcha', null);
        }
        $this->validate($post, $rule);
        $admin = SystemAdmin::where(['username' => $post['username']])->find();
        if (empty($admin)) {
            $this->error('用户不存在');
        }
        if (password($post['password']) != $admin->password) {
            $this->error('密码输入有误');
        }
        if ($admin->status == 0) {
            $this->error('账号已被禁用');
        }
        if ($admin->login_type == 2) {
            if (empty($post['ga_code'])) $this->error('请输入谷歌验证码', ['is_ga_code' => true]);
            $ga = new \Wolfcode\Authenticator\google\PHPGangstaGoogleAuthenticator();
            if (!$ga->verifyCode($admin->ga_secret, $post['ga_code'])) $this->error('谷歌验证码错误');;
        }
        $admin->login_num += 1;
        $admin->save();
        $admin = $admin->toArray();
        unset($admin['password']);
        $admin['expire_time'] = !empty($post['keep_login']) ? true : time() + 7200;
        session('admin', $admin);
        $this->success('登录成功');
    }

    /**
     * 用户退出
     */
    public function out(): void
    {
        session('admin', null);
        $this->success('退出登录成功');
    }

    /**
     * 验证码
     * @return Response
     */
    public function captcha(): Response
    {
        if (!function_exists('imagecreatetruecolor')) {
            return response('', 204);
        }
        $code = (string)random_int(1000, 9999);
        session('admin_captcha', $code);

        $width  = 172;
        $height = 48;
        $img    = imagecreatetruecolor($width, $height);
        $bg     = imagecolorallocate($img, 245, 247, 250);
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);
        for ($i = 0; $i < 6; $i++) {
            $color = imagecolorallocate($img, random_int(150, 220), random_int(150, 220), random_int(150, 220));
            imageline($img, 0, random_int(0, $height), $width, random_int(0, $height), $color);
        }
        $x = 24;
        foreach (str_split($code) as $char) {
            $color = imagecolorallocate($img, random_int(0, 120), random_int(0, 120), random_int(0, 120));
            imagestring($img, 5, $x, random_int(10, 22), $char, $color);
            $x += 32;
        }
        ob_start();
        imagepng($img);
        $content = ob_get_clean();
        imagedestroy($img);
        return response($content)->contentType('image/png');
    }
}
