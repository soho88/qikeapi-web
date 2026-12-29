<?php

return [
     
    'alias_name'         => env('EASYADMIN.ADMIN'),

    'no_auth_controller' => [
        'ajax',
        'login',
        'index',
    ],

    'no_auth_node'       => [
        'login/index',
        'login/out',
         
        'api.config/cacheTest',
        'api.config/cacheSave',
    ],

    'upload_types'       => [
        'local' => '本地存储',
    ],

    'editor_types'       => [
        'wangEditor' => 'wangEditor',
    ],

];