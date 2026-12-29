<?php

namespace app\admin\controller\api;

use app\admin\model\ApiCard as ApiCardModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;
use think\facade\Db;

#[ControllerAnnotation(title: '卡密管理')]
class Card extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiCardModel();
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
        $stat = [
            'total'  => $this->model->count(),
            'unused' => $this->model->where('status', 0)->count(),
            'used'   => $this->model->where('status', 1)->count(),
            'sum'    => (float)$this->model->where('status', 0)->sum('amount'),
        ];
        $this->assign('stat', $stat);
        return $this->fetch();
    }

    #[NodeAnnotation(title: '生成卡密', auth: true)]
    public function generate(): void
    {
        $this->checkPostRequest();
        $num    = (int)$this->request->post('num', 0);
        $amount = (float)$this->request->post('amount', 0);
        $remark = trim((string)$this->request->post('remark', ''));
        if ($num < 1 || $num > 200) $this->error('生成数量需为 1-200 的整数');
        if ($amount <= 0) $this->error('面额必须大于 0');

        $now  = time();
        $rows = [];
        for ($i = 0; $i < $num; $i++) {
            $rows[] = [
                'card_no'     => ApiCardModel::generateCardNo(),
                'amount'      => $amount,
                'status'      => 0,
                'remark'      => $remark,
                'create_time' => $now,
                'update_time' => $now,
            ];
        }
        try {
            Db::name('api_card')->insertAll($rows);
        } catch (\Throwable $e) {
            $this->error('生成失败：' . $e->getMessage());
        }
        $this->success('成功生成 ' . $num . ' 张卡密');
    }
}
