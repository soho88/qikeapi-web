<?php

namespace app\admin\controller\api;

use app\admin\model\ApiLog as ApiLogModel;
use app\admin\model\User as UserModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;
use think\response\Json;

#[ControllerAnnotation(title: '调用日志')]
class Log extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiLogModel();
    }

    #[NodeAnnotation(title: '列表', auth: true)]
    public function index(Request $request): Json|string
    {
        if (!$this->request->isAjax()) return $this->fetch();

        $get     = $this->request->get();
        $page    = max(1, (int)($get['page'] ?? 1));
        $limit   = max(1, (int)($get['limit'] ?? 15));
        $filters = json_decode(htmlspecialchars_decode((string)($get['filter'] ?? '{}')), true) ?: [];
        $ops     = json_decode(htmlspecialchars_decode((string)($get['op'] ?? '{}')), true) ?: [];

        $where = [];
        foreach ($filters as $key => $val) {
            $op = strtolower((string)($ops[$key] ?? '%*%'));
            if ($key === 'user_name') {
                $ids = UserModel::where('username', 'like', '%' . $val . '%')->column('id');
                $where[] = ['user_id', 'in', $ids ?: [0]];
                continue;
            }
            if ($key === 'code_text') {
                $success = in_array((string)$val, ['1', '成功'], true);
                $where[] = ['response_code', $success ? 'in' : 'not in', [1, 200, 1000]];
                continue;
            }
            switch ($op) {
                case '=':
                    $where[] = [$key, '=', $val];
                    break;
                case 'range':
                    [$begin, $end] = explode(' - ', (string)$val);
                    $where[] = [$key, '>=', strtotime($begin)];
                    $where[] = [$key, '<=', strtotime($end)];
                    break;
                default:
                    $where[] = [$key, 'like', '%' . $val . '%'];
            }
        }

        $count = $this->model->where($where)->count();
        $list  = $this->model
            ->withoutField('request_params,response_body,user_agent')
            ->where($where)
            ->page($page, $limit)
            ->order($this->sort)
            ->select()
            ->toArray();
        return $this->jsonSuccess($list, $count);
    }

    #[NodeAnnotation(title: '详情', auth: true)]
    public function detail($id = 0): string
    {
        $row = $this->model->find($id);
        empty($row) && $this->error('数据不存在');
        $this->assign('row', $row);
        return $this->fetch();
    }
}
