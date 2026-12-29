<?php

namespace app\admin\controller\api;

use app\admin\model\ApiIpWhitelist as ApiIpWhitelistModel;
use app\admin\model\User as UserModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;
use think\facade\Db;

#[ControllerAnnotation(title: 'IP白名单')]
class IpWhitelist extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiIpWhitelistModel();
    }

    #[NodeAnnotation(title: '添加', auth: true)]
    public function add(Request $request): string
    {
        if ($this->request->isPost()) {
            $post     = $this->request->post();
            $username = trim((string)($post['username'] ?? ''));
            if ($username === '') $this->error('请输入用户账号');
            $user = UserModel::where('username', $username)->find();
            empty($user) && $this->error('用户不存在');
            unset($post['username']);
            $post['user_id'] = $user->id;
            $post['app_id']  = $post['app_id'] ?? 0;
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
            $post     = $this->request->post();
            $username = trim((string)($post['username'] ?? ''));
            if ($username === '') $this->error('请输入用户账号');
            $user = UserModel::where('username', $username)->find();
            empty($user) && $this->error('用户不存在');
            unset($post['username']);
            $post['user_id'] = $user->id;
            try {
                $row->save($post);
            } catch (\Throwable $e) {
                $this->error('保存失败：' . $e->getMessage());
            }
            $this->success('保存成功');
        }
        $this->assign('row', $row);
        $this->assign('username', (string)UserModel::where('id', $row->user_id)->value('username'));
        $this->assign('userList', UserModel::field('id,username,nickname')->order('id', 'desc')->limit(500)->select());
        return $this->fetch();
    }
}
