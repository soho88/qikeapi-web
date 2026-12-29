<?php

namespace app\admin\controller\api;

use app\admin\model\ApiBalanceLog as ApiBalanceLogModel;
use app\admin\model\User as UserModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;
use think\facade\Db;
use think\response\Json;

#[ControllerAnnotation(title: '用户管理')]
class User extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new UserModel();
    }

    #[NodeAnnotation(title: '列表', auth: true)]
    public function index(Request $request): Json|string
    {
        if ($this->request->isAjax()) {
            [$page, $limit, $where] = $this->buildTableParams();
            $count = $this->model->where($where)->count();
            $list  = $this->model->withoutField('password')->where($where)->page($page, $limit)->order($this->sort)->select()->toArray();
            return $this->jsonSuccess($list, $count);
        }
        return $this->fetch();
    }

    #[NodeAnnotation(title: '添加', auth: true)]
    public function add(Request $request): string
    {
        if ($this->request->isPost()) {
            $post     = $this->request->post();
            $username = trim((string)($post['username'] ?? ''));
            $password = (string)($post['password'] ?? '');
            if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) $this->error('账号需为 3-30 位字母、数字或下划线');
            if (strlen($password) < 6 || strlen($password) > 32) $this->error('密码长度需为 6-32 位');
            if (UserModel::where('username', $username)->find()) $this->error('账号已存在');
            unset($post['password']);
            $post['username']    = $username;
            $post['password']    = password($password);
            $post['api_key']     = UserModel::generateApiKey();
            $post['invite_code'] = strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
            $post['balance']     = 0;
            $post['status']      = (int)($post['status'] ?? 1);
            try {
                $this->model->save($post);
            } catch (\Throwable $e) {
                $this->error('保存失败：' . $e->getMessage());
            }
            $this->success('保存成功');
        }
        return $this->fetch();
    }

    #[NodeAnnotation(title: '编辑', auth: true)]
    public function edit(Request $request, $id = 0): string
    {
        $row = $this->model->find($id);
        empty($row) && $this->error('数据不存在');
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $password = (string)($post['password'] ?? '');
            if ($password !== '') {
                if (strlen($password) < 6 || strlen($password) > 32) $this->error('密码长度需为 6-32 位');
                $post['password'] = password($password);
            } else {
                unset($post['password']);
            }
            if (isset($post['inviter_username'])) {
                $inviterName = trim((string)$post['inviter_username']);
                if ($inviterName === '') {
                    $post['inviter_id'] = 0;
                } else {
                    $inviter = UserModel::where('username', $inviterName)->find();
                    empty($inviter) && $this->error('上级用户不存在');
                    if ((int)$inviter->id === (int)$row->id) $this->error('不能绑定自己为上级');
                    $post['inviter_id'] = $inviter->id;
                }
                unset($post['inviter_username']);
            }
            try {
                $row->save($post);
            } catch (\Throwable $e) {
                $this->error('保存失败：' . $e->getMessage());
            }
            $this->success('保存成功');
        }
        $this->assign('row', $row);
        $this->assign('inviterName', $row->inviter_id ? (string)UserModel::where('id', $row->inviter_id)->value('username') : '');
        return $this->fetch();
    }

    #[NodeAnnotation(title: '调整余额', auth: true)]
    public function adjustBalance($id = 0): string
    {
        $row = $this->model->find($id);
        empty($row) && $this->error('数据不存在');
        if ($this->request->isPost()) {
            $amount = (float)$this->request->post('amount', 0);
            $remark = trim((string)$this->request->post('remark', '后台调整'));
            if ($amount == 0.0) $this->error('调整金额不能为 0');
            $balanceAfter = round((float)$row->balance + $amount, 4);
            if ($balanceAfter < 0) $this->error('调整后余额不能为负数');
            try {
                Db::transaction(function () use ($row, $amount, $balanceAfter, $remark) {
                    $row->save(['balance' => $balanceAfter]);
                    (new ApiBalanceLogModel())->save([
                        'user_id'       => $row->id,
                        'type'          => 3,
                        'amount'        => $amount,
                        'quota'         => 0,
                        'balance_after' => $balanceAfter,
                        'remark'        => $remark ?: '后台调整',
                        'relate_order_no' => '',
                    ]);
                });
            } catch (\Throwable $e) {
                $this->error('调整失败：' . $e->getMessage());
            }
            $this->success('调整成功');
        }
        $this->assign('row', $row);
        return $this->fetch();
    }

    #[NodeAnnotation(title: '重置密钥', auth: true)]
    public function resetApiKey($id = 0): string
    {
        $row = $this->model->find($id);
        empty($row) && $this->error('数据不存在');
        if ($this->request->isPost()) {
            $newKey = UserModel::generateApiKey();
            try {
                $row->save(['api_key' => $newKey]);
            } catch (\Throwable $e) {
                $this->error('重置失败：' . $e->getMessage());
            }
            $this->success('重置成功', ['api_key' => $newKey]);
        }
        $this->assign('row', $row);
        return $this->fetch();
    }
}
