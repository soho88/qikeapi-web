<?php

namespace app\admin\controller\system;

use app\admin\model\SendLog as SendLogModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;
use think\response\Json;

#[ControllerAnnotation(title: '发送记录')]
class SendLog extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new SendLogModel();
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

    #[NodeAnnotation(title: '清空', auth: true)]
    public function clear(): void
    {
        $this->checkPostRequest();
        $days = (int)$this->request->post('days', 0);
        try {
            if ($days > 0) {
                $before = time() - $days * 86400;
                do {
                    $count = $this->model->where('create_time', '<', $before)->limit(2000)->delete();
                } while ($count > 0);
            } else {
                do {
                    $count = $this->model->where('id', '>', 0)->limit(2000)->delete();
                } while ($count > 0);
            }
        } catch (\Throwable $e) {
            $this->error('清空失败：' . $e->getMessage());
        }
        $this->success('清空成功');
    }
}
