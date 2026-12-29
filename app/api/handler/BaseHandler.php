<?php

namespace app\api\handler;

use think\Request;

/**
 * 内置接口基类
 */
abstract class BaseHandler
{

    /**
     * 处理请求
     * @param Request $request 当前请求
     * @param array $interface 接口配置
     * @return array 统一格式 ['code'=>200,'msg'=>'success','data'=>...]
     */
    abstract public function handle(Request $request, array $interface): array;

    /**
     * 成功返回
     */
    protected function success($data, string $msg = 'success'): array
    {
        return ['code' => 200, 'msg' => $msg, 'data' => $data];
    }

    /**
     * 失败返回
     */
    protected function error(int $code, string $msg): array
    {
        return ['code' => $code, 'msg' => $msg, 'data' => null];
    }

    /**
     * 读取请求参数（GET/POST 合并，可设默认值）
     */
    protected function param(Request $request, string $name, $default = null)
    {
        $value = $request->param($name);
        return ($value === null || $value === '') ? $default : $value;
    }
}
