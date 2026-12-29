<?php

use think\facade\Route;

// 前台（index 应用）路由：多应用模式下路由目录为 app/index/route/，此处目标地址相对 index 应用命名空间

// 首页
Route::rule('/', 'Index/index');
Route::rule('live', 'Index/live');

// 营销页面
Route::rule('ifaces', 'Index/ifaces');
Route::rule('articles', 'Index/articles');
Route::rule('article/:id', 'Index/article');
Route::rule('about', 'Index/about');
Route::rule('agreement', 'Index/agreement');
Route::rule('disclaimer', 'Index/disclaimer');

// 登录注册
Route::rule('login', 'Login/index', 'GET|POST');
Route::rule('login/captcha', 'Login/captcha');
Route::rule('login/forgotSend', 'Login/forgotSend', 'POST');
Route::rule('login/forgotReset', 'Login/forgotReset', 'POST');
Route::rule('logout', 'Logout/index');
Route::rule('register', 'Register/index', 'GET|POST');
Route::rule('register/captcha', 'Register/captcha');
Route::rule('register/sendCode', 'Register/sendCode', 'POST');

// 接口文档
Route::rule('doc/:name', 'Doc/index');

// 次数包
Route::rule('package', 'Package/index');
Route::rule('package/order', 'Package/order', 'POST');

// 支付
Route::rule('pay', 'Pay/index');
Route::rule('pay/alipay', 'Pay/alipay');
Route::rule('pay/alipayQr', 'Pay/alipayQr');
Route::rule('pay/wechat', 'Pay/wechat');
Route::rule('pay/status', 'Pay/status');
Route::rule('pay/return', 'Pay/returnPage');

// 用户中心
Route::rule('user', 'User/index');
Route::rule('user/panel', 'User/panel');
Route::rule('user/api', 'User/api', 'POST');
Route::rule('user/captcha', 'User/captcha');
Route::rule('user/apiLogDetail', 'User/apiLogDetail');
Route::rule('user/notice', 'User/notice');

// 安装引导
Route::rule('install', 'Install/index');
Route::rule('install/:action', 'Install/:action');
