<?php

namespace app\api\controller;

use think\App;

class Shot
{
    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function index()
    {
        return json(['code' => 404, 'msg' => '接口不存在']);
    }
}
