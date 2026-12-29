<?php

namespace app\index\controller;

use app\admin\model\ApiBalanceLog as ApiBalanceLogModel;
use app\admin\model\ApiConfig as ApiConfigModel;
use app\admin\model\User as UserModel;
use think\App;
use think\facade\Db;
use think\facade\Session;

class Register
{
    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function index()
    {
        if (Session::get('front_user')) return redirect('/user');
        $emailVerify = \app\common\service\EmailService::enabled();
        if ($this->app->request->isPost()) {
            $post     = $this->app->request->post();
            $username = trim((string)($post['username'] ?? ''));
            $password = (string)($post['password'] ?? '');
            $confirm  = (string)($post['password_again'] ?? '');
            $email    = trim((string)($post['email'] ?? ''));
            $captcha  = strtolower(trim((string)($post['captcha'] ?? '')));

            if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) return json(['code' => 0, 'msg' => '账号需为 3-30 位字母、数字或下划线']);
            if (strlen($password) < 6 || strlen($password) > 32) return json(['code' => 0, 'msg' => '密码长度需为 6-32 位']);
            if ($confirm !== '' && $confirm !== $password) return json(['code' => 0, 'msg' => '两次输入的密码不一致']);
            if ($captcha === '' || $captcha !== strtolower((string)Session::get('captcha_register'))) {
                Session::delete('captcha_register');
                return json(['code' => 0, 'msg' => '图形验证码错误']);
            }
            Session::delete('captcha_register');
            if (UserModel::where('username', $username)->find()) return json(['code' => 0, 'msg' => '账号已存在']);
            if ($email !== '' && UserModel::where('email', $email)->find()) return json(['code' => 0, 'msg' => '邮箱已被注册']);

            if ($emailVerify) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return json(['code' => 0, 'msg' => '请输入正确的邮箱']);
                $emailCode = trim((string)($post['email_code'] ?? ''));
                if ($emailCode === '' || !\app\common\service\VerifyCodeService::verify('register', $email, $emailCode)) {
                    return json(['code' => 0, 'msg' => '邮箱验证码错误或已过期']);
                }
            }

            $inviterId = 0;
            $inviteCode = trim((string)($post['ref'] ?? $post['invite_code'] ?? ''));
            if ($inviteCode !== '') {
                $inviter = UserModel::where('invite_code', $inviteCode)->find();
                if ($inviter) $inviterId = (int)$inviter->id;
            }

            $gift = (float)(ApiConfigModel::where(['group' => 'base', 'name' => 'register_gift'])->value('value') ?: 0);
            try {
                $user = Db::transaction(function () use ($username, $password, $email, $inviterId, $gift) {
                    $user = new UserModel();
                    $user->save([
                        'username'    => $username,
                        'password'    => password($password),
                        'email'       => $email,
                        'api_key'     => UserModel::generateApiKey(),
                        'invite_code' => strtoupper(substr(bin2hex(random_bytes(5)), 0, 8)),
                        'inviter_id'  => $inviterId,
                        'balance'     => $gift,
                        'status'      => 1,
                        'register_ip' => request()->ip(),
                    ]);
                    if ($gift > 0) {
                        (new ApiBalanceLogModel())->save([
                            'user_id'         => $user->id,
                            'type'            => 7,
                            'amount'          => $gift,
                            'quota'           => 0,
                            'balance_after'   => $gift,
                            'remark'          => '注册赠送体验金',
                            'relate_order_no' => '',
                        ]);
                    }
                    return $user;
                });
            } catch (\Throwable $e) {
                return json(['code' => 0, 'msg' => '注册失败：' . $e->getMessage()]);
            }

            $data = $user->toArray();
            unset($data['password']);
            Session::set('front_user', $data);
            return json(['code' => 1, 'msg' => '注册成功', 'url' => '/user']);
        }
        return view('register/index', [
            'siteName'    => siteName(),
            'emailVerify' => $emailVerify,
        ]);
    }

    public function captcha()
    {
        $code = (string)random_int(1000, 9999);
        Session::set('captcha_register', $code);
        if (!function_exists('imagecreatetruecolor')) return response($code)->contentType('text/plain');
        $img = imagecreatetruecolor(120, 40);
        $bg  = imagecolorallocate($img, 245, 247, 250);
        imagefilledrectangle($img, 0, 0, 120, 40, $bg);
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

    public function sendCode()
    {
        $post    = $this->app->request->post();
        $email   = trim((string)($post['email'] ?? ''));
        $captcha = strtolower(trim((string)($post['captcha'] ?? '')));
        if (!\app\common\service\EmailService::enabled()) return json(['code' => 0, 'msg' => '未开启邮箱验证']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return json(['code' => 0, 'msg' => '请输入正确的邮箱']);
        if ($captcha === '' || $captcha !== strtolower((string)Session::get('captcha_register'))) {
            Session::delete('captcha_register');
            return json(['code' => 0, 'msg' => '图形验证码错误']);
        }
        if (UserModel::where('email', $email)->find()) return json(['code' => 0, 'msg' => '邮箱已被注册']);
        try {
            \app\common\service\VerifyCodeService::send('register', $email, 'email');
        } catch (\Throwable $e) {
            Session::delete('captcha_register');
            return json(['code' => 0, 'msg' => $e->getMessage()]);
        }
        return json(['code' => 1, 'msg' => '验证码已发送，请查收邮件']);
    }
}
