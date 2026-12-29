<?php

namespace app\admin\controller\api;

use app\admin\model\ApiInterface as ApiInterfaceModel;
use app\admin\model\ApiUserQuota as ApiUserQuotaModel;
use app\admin\model\User as UserModel;
use app\admin\service\annotation\ControllerAnnotation;
use app\admin\service\annotation\NodeAnnotation;
use app\common\controller\AdminController;
use app\Request;
use think\App;
use think\response\Json;

#[ControllerAnnotation(title: '用户次数包')]
class UserQuota extends AdminController
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new ApiUserQuotaModel();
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
            $op = (string)($ops[$key] ?? '%*%');
            if ($key === 'username') {
                $ids = UserModel::where('username', 'like', '%' . $val . '%')->column('id');
                $where[] = ['q.user_id', 'in', $ids ?: [0]];
                continue;
            }
            if ($key === 'iface_title') {
                if (str_contains((string)$val, '全站')) {
                    $where[] = ['q.interface_id', '=', 0];
                } else {
                    $ids = ApiInterfaceModel::where('title', 'like', '%' . $val . '%')->column('id');
                    $where[] = ['q.interface_id', 'in', $ids ?: [0]];
                }
                continue;
            }
            switch (strtolower($op)) {
                case '=':
                    $where[] = ['q.' . $key, '=', $val];
                    break;
                case 'range':
                    [$begin, $end] = explode(' - ', (string)$val);
                    $where[] = ['q.' . $key, '>=', strtotime($begin)];
                    $where[] = ['q.' . $key, '<=', strtotime($end)];
                    break;
                default:
                    $where[] = ['q.' . $key, 'like', '%' . $val . '%'];
            }
        }

        $count = $this->model->alias('q')->where($where)->count();
        $list  = $this->model->alias('q')->where($where)->page($page, $limit)->order('q.id desc')->select()->toArray();
        return $this->jsonSuccess($list, $count);
    }
}
