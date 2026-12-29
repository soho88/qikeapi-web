<?php

namespace app\admin\controller\api;

use app\admin\model\ApiCategory as ApiCategoryModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\common\controller\AdminController;
use think\App;

#[ControllerAnnotation(title: '接口分类')]
class Category extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiCategoryModel();
    }
}
