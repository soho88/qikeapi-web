<?php

namespace app\admin\controller\api;

use app\admin\model\ApiBalanceLog as ApiBalanceLogModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\common\controller\AdminController;
use think\App;

#[ControllerAnnotation(title: '余额明细')]
class BalanceLog extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiBalanceLogModel();
    }
}
