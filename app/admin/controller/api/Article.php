<?php

namespace app\admin\controller\api;

use app\admin\model\ApiArticle as ApiArticleModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\common\controller\AdminController;
use think\App;

#[ControllerAnnotation(title: '文章管理')]
class Article extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiArticleModel();
    }
}
