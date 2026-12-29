<?php

namespace app\admin\controller\system;

use app\admin\model\SystemAdminLoginLog as SystemAdminLoginLogModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;
use think\response\Json;

#[ControllerAnnotation(title: '登录日志')]
class LoginLog extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new SystemAdminLoginLogModel();
    }

    #[NodeAnnotation(title: '列表', auth: true)]
    public function index(Request $request): Json|string
    {
        if ($this->request->isAjax()) {
            [$page, $limit, $where] = $this->buildTableParams();
            $count = $this->model->where($where)->count();
            $list  = $this->model->where($where)->page($page, $limit)->order($this->sort)->select()->toArray();
            return $this->jsonSuccess($list, $count);
        }
        return $this->fetch();
    }

    #[NodeAnnotation(title: '清空日志', auth: true)]
    public function clear(): void
    {
        $this->checkPostRequest();
        try {
            $this->model->where('id', '>', 0)->delete();
        } catch (\Throwable $e) {
            $this->error('清空失败：' . $e->getMessage());
        }
        $this->success('清空成功');
    }
}
