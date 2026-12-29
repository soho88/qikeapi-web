<?php

namespace app\admin\controller\api;

use app\admin\model\ApiCategory as ApiCategoryModel;
use app\admin\model\ApiInterface as ApiInterfaceModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;

#[ControllerAnnotation(title: '接口管理')]
class Interfaces extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiInterfaceModel();
    }

    #[NodeAnnotation(title: '添加', auth: true)]
    public function add(Request $request): string
    {
        if ($this->request->isPost()) {
            $post = $this->normalize($this->request->post());
            $this->checkName($post['name'] ?? '');
            try {
                $this->model->save($post);
            } catch (\Throwable $e) {
                $this->error('保存失败：' . $e->getMessage());
            }
            $this->success('保存成功');
        }
        $this->assign('cateList', ApiCategoryModel::order('sort asc,id asc')->select());
        return $this->fetch();
    }

    #[NodeAnnotation(title: '编辑', auth: true)]
    public function edit(Request $request, $id = 0): string
    {
        $row = $this->model->find($id);
        empty($row) && $this->error('数据不存在');
        if ($this->request->isPost()) {
            $post = $this->normalize($this->request->post());
            if (($post['name'] ?? '') !== $row->name) $this->checkName($post['name'] ?? '');
            try {
                $row->save($post);
            } catch (\Throwable $e) {
                $this->error('保存失败：' . $e->getMessage());
            }
            $this->success('保存成功');
        }
        $this->assign('row', $row);
        $this->assign('cateList', ApiCategoryModel::order('sort asc,id asc')->select());
        return $this->fetch();
    }

    private function checkName(string $name): void
    {
        $name = trim($name);
        if ($name === '') $this->error('请输入接口唯一标识');
        if (!preg_match('/^[A-Za-z0-9_\-]+$/', $name)) $this->error('接口标识只能包含字母、数字、下划线和横线');
    }

    private function normalize(array $post): array
    {
        if (isset($post['request_method']) && is_array($post['request_method'])) {
            $post['request_method'] = implode(',', $post['request_method']);
        }
        $post['cate_id']       = (int)($post['cate_id'] ?? 0);
        $post['type']          = (int)($post['type'] ?? 1);
        $post['timeout']       = (int)($post['timeout'] ?? 10);
        $post['sort']          = (int)($post['sort'] ?? 0);
        $post['charge_type']   = (int)($post['charge_type'] ?? 0);
        $post['price']         = (float)($post['price'] ?? 0);
        $post['allow_once']    = (int)($post['allow_once'] ?? 1);
        $post['qps']           = (int)($post['qps'] ?? 10);
        $post['auth_required'] = (int)($post['auth_required'] ?? 1);
        $post['need_certify']  = (int)($post['need_certify'] ?? 0);
        $post['status']        = (int)($post['status'] ?? 1);
        $post['monthly_price'] = (float)($post['monthly_price'] ?? 0);
        return $post;
    }
}
