<?php

// index（前台）应用中间件：应用中间件在多应用解析之后执行，此时 app('http')->getName() 已确定
return [
    // 前台公共模板变量
    \app\index\middleware\ViewShare::class,
];
