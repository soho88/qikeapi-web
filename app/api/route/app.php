<?php

use think\facade\Route;

// 支付与认证回调
Route::rule('notify/alipay', 'Notify/alipay', 'GET|POST');
Route::rule('notify/wechat', 'Notify/wechat', 'POST');
Route::rule('certify/callback', 'Certify/callback', 'GET|POST');

// 开放 API 网关：/api/{apiCode}
Route::rule(':code', 'Notify/index')->pattern(['code' => '[A-Za-z0-9_\-]+']);
