<?php

namespace app\admin\controller\api;

use app\admin\model\ApiNotice as ApiNoticeModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\common\controller\AdminController;
use think\App;

#[ControllerAnnotation(title: '公告管理')]
class Notice extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiNoticeModel();
    }
}
