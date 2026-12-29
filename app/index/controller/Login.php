<?php

namespace app\index\controller;

use app\admin\model\User as UserModel;
use think\App;
use think\facade\Session;

class Login
{
    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function index()
    {
        if (Session::get('front_user')) return redirect('/user');
        if ($this->app->request->isPost()) {
            $post = $this->app->request->post();
            $account = trim((string)($post['username'] ?? ''));
            $password = (string)($post['password'] ?? '');
            $captcha  = strtolower(trim((string)($post['captcha'] ?? '')));
            if ($account === '' || $password === '') return json(['code' => 0, 'msg' => '请输入账号和密码']);
            if ($captcha === '' || $captcha !== strtolower((string)Session::get('captcha_login'))) {
                Session::delete('captcha_login');
                return json(['code' => 0, 'msg' => '图形验证码错误']);
            }
            Session::delete('captcha_login');

            $user = UserModel::where(function ($q) use ($account) {
                $q->where('username', $account)->whereOr('email', $account);
            })->find();
            if (!$user || password($password) !== (string)$user->password) {
                return json(['code' => 0, 'msg' => '账号或密码错误']);
            }
            if ((int)$user->status !== 1) return json(['code' => 0, 'msg' => '账号已被禁用']);

            $user->save([
                'login_time' => time(),
                'login_ip'   => $this->app->request->ip(),
            ]);
            $data = $user->toArray();
            unset($data['password']);
            Session::set('front_user', $data);
            return json(['code' => 1, 'msg' => '登录成功', 'url' => '/user']);
        }
        return view('login/index', [
            'siteName'    => siteName(),
            'wxEnabled'   => 0,
            'qqEnabled'   => 0,
            'siteBeian'   => sysConfig('site', 'site_beian') ?: '',
        ]);
    }

    public function captcha()
    {
        $k    = (string)$this->app->request->get('k', 'login');
        $k    = in_array($k, ['login', 'forgot'], true) ? $k : 'login';
        $code = (string)random_int(1000, 9999);
        Session::set('captcha_' . $k, $code);
        return $this->renderCaptcha($code);
    }

    public function forgotSend()
    {
        $post    = $this->app->request->post();
        $email   = trim((string)($post['email'] ?? ''));
        $captcha = strtolower(trim((string)($post['captcha'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return json(['code' => 0, 'msg' => '请输入正确的邮箱']);
        if ($captcha === '' || $captcha !== strtolower((string)Session::get('captcha_forgot'))) {
            Session::delete('captcha_forgot');
            return json(['code' => 0, 'msg' => '图形验证码错误']);
        }
        Session::delete('captcha_forgot');

        $user = UserModel::where('email', $email)->find();
        if (!$user) return json(['code' => 0, 'msg' => '该邮箱未注册']);
        if (!\app\common\service\EmailService::enabled()) return json(['code' => 0, 'msg' => '邮件服务未开启，请联系管理员']);
        try {
            \app\common\service\VerifyCodeService::send('forgot', $email, 'email');
        } catch (\Throwable $e) {
            return json(['code' => 0, 'msg' => $e->getMessage()]);
        }
        return json(['code' => 1, 'msg' => '验证码已发送，请查收邮件']);
    }

    public function forgotReset()
    {
        $post     = $this->app->request->post();
        $email    = trim((string)($post['email'] ?? ''));
        $code     = trim((string)($post['code'] ?? ''));
        $password = (string)($post['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return json(['code' => 0, 'msg' => '请输入正确的邮箱']);
        if (strlen($password) < 6 || strlen($password) > 32) return json(['code' => 0, 'msg' => '新密码长度需为 6-32 位']);
        if (!\app\common\service\VerifyCodeService::verify('forgot', $email, $code)) {
            return json(['code' => 0, 'msg' => '验证码错误或已过期']);
        }
        $user = UserModel::where('email', $email)->find();
        if (!$user) return json(['code' => 0, 'msg' => '该邮箱未注册']);
        try {
            $user->save(['password' => password($password)]);
        } catch (\Throwable $e) {
            return json(['code' => 0, 'msg' => '重置失败：' . $e->getMessage()]);
        }
        return json(['code' => 1, 'msg' => '密码已重置，请使用新密码登录']);
    }

    protected function renderCaptcha(string $code)
    {
        if (!function_exists('imagecreatetruecolor')) {
            return response($code)->contentType('text/plain');
        }
        $width = 120; $height = 40;
        $img = imagecreatetruecolor($width, $height);
        $bg  = imagecolorallocate($img, 245, 247, 250);
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);
        for ($i = 0; $i < 5; $i++) {
            $color = imagecolorallocate($img, random_int(150, 220), random_int(150, 220), random_int(150, 220));
            imageline($img, 0, random_int(0, $height), $width, random_int(0, $height), $color);
        }
        $x = 18;
        foreach (str_split($code) as $ch) {
            $color = imagecolorallocate($img, random_int(0, 120), random_int(0, 120), random_int(0, 120));
            imagestring($img, 5, $x, random_int(8, 18), $ch, $color);
            $x += 24;
        }
        ob_start();
        imagepng($img);
        $content = ob_get_clean();
        imagedestroy($img);
        return response($content)->contentType('image/png');
    }
}
