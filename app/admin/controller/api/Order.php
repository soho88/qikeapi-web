<?php

namespace app\admin\controller\api;

use app\admin\model\ApiOrder as ApiOrderModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\common\service\OrderGrantService;
use think\App;

#[ControllerAnnotation(title: '订单管理')]
class Order extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiOrderModel();
    }

    #[NodeAnnotation(title: '确认到账', auth: true)]
    public function confirm($id = 0): string
    {
        $row = $this->model->find($id);
        empty($row) && $this->error('数据不存在');

        if ($this->request->isPost()) {
            if ((int)$row->pay_status === 1) $this->error('该订单已支付，请勿重复操作');
            try {
                [$ok, $err] = OrderGrantService::grant((string)$row->order_no, 'manual', '', (float)$row->amount);
                if (!$ok) $this->error($err);
            } catch (\Throwable $e) {
                $this->error('确认失败：' . $e->getMessage());
            }
            $this->success('确认成功');
        }

        $this->assign('row', $row);
        return $this->fetch();
    }
}
