<?php

namespace app\admin\controller\api;

use app\admin\model\ApiInterface as ApiInterfaceModel;
use app\admin\model\ApiPackage as ApiPackageModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;

#[ControllerAnnotation(title: '次数包')]
class Package extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiPackageModel();
    }

    public function add(Request $request): string
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $post['interface_id'] = (int)($post['interface_id'] ?? 0);
            $post['price']        = (float)($post['price'] ?? 0);
            $post['quota']        = (int)($post['quota'] ?? 0);
            $post['days']         = (int)($post['days'] ?? 0);
            $post['is_hot']       = (int)($post['is_hot'] ?? 0);
            $post['sort']         = (int)($post['sort'] ?? 0);
            $post['status']       = (int)($post['status'] ?? 1);
            try {
                $this->model->save($post);
            } catch (\Throwable $e) {
                $this->error('保存失败：' . $e->getMessage());
            }
            $this->success('保存成功');
        }
        $this->assign('ifaceList', ApiInterfaceModel::order('sort asc,id asc')->select());
        return $this->fetch();
    }

    public function edit(Request $request, $id = 0): string
    {
        $row = $this->model->find($id);
        empty($row) && $this->error('数据不存在');
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $post['interface_id'] = (int)($post['interface_id'] ?? 0);
            $post['price']        = (float)($post['price'] ?? 0);
            $post['quota']        = (int)($post['quota'] ?? 0);
            $post['days']         = (int)($post['days'] ?? 0);
            $post['is_hot']       = (int)($post['is_hot'] ?? 0);
            $post['sort']         = (int)($post['sort'] ?? 0);
            $post['status']       = (int)($post['status'] ?? 1);
            try {
                $row->save($post);
            } catch (\Throwable $e) {
                $this->error('保存失败：' . $e->getMessage());
            }
            $this->success('保存成功');
        }
        $this->assign('row', $row);
        $this->assign('ifaceList', ApiInterfaceModel::order('sort asc,id asc')->select());
        return $this->fetch();
    }
}
