<?php

namespace app\index\controller;

use app\admin\model\ApiOrder as ApiOrderModel;
use app\admin\model\User as UserModel;
use app\common\service\AlipayPayService;
use app\common\service\WechatPayService;
use think\App;
use think\facade\Session;

class Pay
{
    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function index()
    {
        $orderNo = (string)$this->app->request->get('order_no', '');
        $order   = ApiOrderModel::where('order_no', $orderNo)->find();
        if (!$order) return response('订单不存在', 404);
        return view('pay/index', [
            'siteName'      => siteName(),
            'order'         => $order,
            'alipayEnabled' => AlipayPayService::enabled(),
            'wechatEnabled' => WechatPayService::enabled(),
        ]);
    }

    /**
     * 当面付：生成支付二维码
     */
    public function alipayQr()
    {
        $orderNo = (string)$this->app->request->get('order_no', '');
        $order   = ApiOrderModel::where('order_no', $orderNo)->find();
        if (!$order) return json(['code' => 0, 'msg' => '订单不存在']);
        if ((int)$order->pay_status !== 0) return json(['code' => 0, 'msg' => '订单已支付或已关闭']);
        if (!AlipayPayService::enabled()) return json(['code' => 0, 'msg' => '支付宝支付未开启']);

        try {
            $qrCode = AlipayPayService::precreate(
                (string)$order->order_no,
                (string)$order->title,
                (string)$order->amount,
                $this->app->request->domain() . '/api/notify/alipay'
            );
        } catch (\Throwable $e) {
            return json(['code' => 0, 'msg' => $e->getMessage()]);
        }
        return json(['code' => 1, 'msg' => 'ok', 'qr_code' => $qrCode]);
    }

    public function alipay()
    {
        $orderNo = (string)$this->app->request->get('order_no', '');
        $order   = ApiOrderModel::where('order_no', $orderNo)->find();
        if (!$order) return response('订单不存在', 404);
        if (!$order->pay_status) {
            if (!AlipayPayService::enabled()) return response('支付宝支付未开启', 400);
            $url = AlipayPayService::pagePayUrl(
                $order->order_no,
                $order->title,
                (string)$order->amount,
                $this->app->request->domain() . '/api/notify/alipay',
                $this->app->request->domain() . '/pay/return?out_trade_no=' . $order->order_no
            );
            return redirect($url);
        }
        return redirect('/pay/return?out_trade_no=' . $order->order_no);
    }

    public function wechat()
    {
        $orderNo = (string)$this->app->request->get('order_no', '');
        $order   = ApiOrderModel::where('order_no', $orderNo)->find();
        if (!$order) return json(['code' => 0, 'msg' => '订单不存在']);
        if ((int)$order->pay_status === 1) return json(['code' => 0, 'msg' => '订单已支付']);
        if (!WechatPayService::enabled()) return json(['code' => 0, 'msg' => '微信支付未开启']);
        try {
            $codeUrl = WechatPayService::nativePay(
                $order->order_no,
                $order->title,
                (string)$order->amount,
                $this->app->request->domain() . '/api/notify/wechat'
            );
        } catch (\Throwable $e) {
            return json(['code' => 0, 'msg' => $e->getMessage()]);
        }
        return json(['code' => 1, 'msg' => 'ok', 'code_url' => $codeUrl]);
    }

    public function status()
    {
        $orderNo = (string)$this->app->request->get('order_no', '');
        $order   = ApiOrderModel::where('order_no', $orderNo)->field('pay_status')->find();
        if (!$order) return json(['code' => 0, 'msg' => '订单不存在']);
        return json(['code' => 1, 'pay_status' => (int)$order->pay_status]);
    }

    public function returnPage()
    {
        $orderNo = (string)($this->app->request->get('out_trade_no') ?: $this->app->request->get('order_no', ''));
        $order   = ApiOrderModel::where('order_no', $orderNo)->find();
        if (!$order) return response('订单不存在', 404);
        return view('pay/return', [
            'siteName' => siteName(),
            'order'    => $order,
            'ucUrl'    => '/user',
        ]);
    }
}
