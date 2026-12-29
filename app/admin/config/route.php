<?php

use app\admin\middleware\CheckInstall;
use app\admin\middleware\CheckLogin;
use app\admin\middleware\CheckAuth;
use app\admin\middleware\SystemLog;
use app\admin\middleware\RateLimiting;

return [
    'middleware' => [
         
        RateLimiting::class,
         
        CheckInstall::class,
         
        CheckLogin::class,
         
        SystemLog::class,
         
        CheckAuth::class,
    ],
];