<?php

namespace app\index\controller;

use think\App;
use think\facade\Session;

class Logout
{
    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function index()
    {
        Session::delete('front_user');
        return redirect('/login');
    }
}
