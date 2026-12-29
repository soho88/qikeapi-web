<?php

namespace app\index\controller;

use app\admin\model\ApiInterface as ApiInterfaceModel;
use app\admin\model\ApiOrder as ApiOrderModel;
use app\admin\model\ApiPackage as ApiPackageModel;
use app\admin\model\User as UserModel;
use app\common\service\OrderGrantService;
use think\App;
use think\facade\Db;
use think\facade\Session;

class Package
{
    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function index()
    {
        $iface   = (int)$this->app->request->get('iface', 0);
        $query   = ApiPackageModel::where('status', 1);
        if ($iface > 0) $query->where('interface_id', $iface);
        $packages = $query->order('sort asc,is_hot desc,id desc')->select();
        $user     = Session::get('front_user');
        return view('package/index', [
            'siteName'   => siteName(),
            'interfaces' => ApiInterfaceModel::where('status', 1)->order('sort asc,id asc')->select(),
            'packages'   => $packages,
            'curIface'   => $iface,
            'isLogin'    => !empty($user) ? 'true' : 'false',
        ]);
    }

    public function order()
    {
        if (!$this->app->request->isPost()) return json(['code' => 0, 'msg' => '请求方式错误']);
        $sessionUser = Session::get('front_user');
        if (empty($sessionUser)) return json(['code' => 0, 'msg' => '请先登录', 'url' => '/login']);

        $packageId = (int)$this->app->request->post('package_id', 0);
        $payType   = (string)$this->app->request->post('pay_type', 'alipay');
        $package   = ApiPackageModel::where('id', $packageId)->where('status', 1)->find();
        if (!$package) return json(['code' => 0, 'msg' => '次数包不存在或已下架']);

        $user = UserModel::find((int)$sessionUser['id']);
        if (!$user) return json(['code' => 0, 'msg' => '用户不存在']);

        $orderNo = 'P' . date('YmdHis') . random_int(1000, 9999);
        try {
            $order = Db::transaction(function () use ($orderNo, $user, $package, $payType) {
                $order = new ApiOrderModel();
                $order->save([
                    'order_no'   => $orderNo,
                    'order_type' => 'package',
                    'user_id'    => $user->id,
                    'package_id' => $package->id,
                    'title'      => $package->title,
                    'amount'     => $package->price,
                    'quota'      => $package->quota,
                    'pay_type'   => $payType,
                    'pay_status' => 0,
                ]);
                return $order;
            });
        } catch (\Throwable $e) {
            return json(['code' => 0, 'msg' => '下单失败：' . $e->getMessage()]);
        }

        if ($payType === 'balance') {
            if ((float)$user->balance < (float)$package->price) return json(['code' => 0, 'msg' => '余额不足', 'url' => '/user/panel?p=money']);
            $after = round((float)$user->balance - (float)$package->price, 4);
            $user->save(['balance' => $after]);
            [$ok, $err] = OrderGrantService::grant($orderNo, 'balance', '', (float)$package->price);
            if (!$ok) return json(['code' => 0, 'msg' => $err]);
            return json(['code' => 1, 'msg' => '购买成功', 'url' => '/user/panel?p=packages']);
        }

        return json(['code' => 1, 'msg' => '', 'url' => '/pay?order_no=' . $orderNo]);
    }
}
