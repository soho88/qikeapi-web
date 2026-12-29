<?php

namespace app\common\traits;

use think\exception\HttpResponseException;
use think\Response;
use think\response\Json;

trait JumpTrait
{

    protected function success(?string $msg = 'success', mixed $data = '', ?string $url = null, int $wait = 3, array $header = []): void
    {
        if (is_null($url)) {
            $url = app()->request->server('HTTP_REFERER');
        }elseif ($url) {
            $url = (strpos($url, '://') || str_starts_with($url, '/')) ? $url : app('route')->buildUrl($url)->__toString();
        }
        $result = [
            'code'      => 1,
            'msg'       => $msg,
            'data'      => $data,
            'url'       => $url,
            'wait'      => $wait,
            '__token__' => request()->buildToken('__token__'),
        ];

        $type = $this->getResponseType();
        if ($type == 'html') {
            $response = view(config('app.dispatch_success_tmpl'), $result);
        }else {
            $response = json($result);
        }
        throw new HttpResponseException($response);
    }

    protected function error(?string $msg = 'error', mixed $data = '', ?string $url = null, int $wait = 3): void
    {
        if (is_null($url)) {
            $url = request()->isAjax() ? '' : 'javascript:history.back(-1);';
        }elseif ($url) {
            $url = (strpos($url, '://') || str_starts_with($url, '/')) ? $url : app('route')->buildUrl($url)->__toString();
        }

        $type   = $this->getResponseType();
        $result = [
            'code'      => 0,
            'msg'       => $msg,
            'data'      => $data,
            'url'       => $url,
            'wait'      => $wait,
            '__token__' => request()->buildToken('__token__'),
        ];
        if ($type == 'html') {
            $response = view(config('app.dispatch_error_tmpl'), $result);
        }else {
            $response = json($result);
        }
        throw new HttpResponseException($response);
    }

    protected function result(mixed $data, int $code = 0, ?string $msg = '', string $type = '', array $header = []): void
    {
        $result   = [
            'code' => $code,
            'msg'  => $msg,
            'time' => time(),
            'data' => $data,
        ];
        $type     = $type ?: $this->getResponseType();
        $response = Response::create($result, $type)->header($header);
        throw new HttpResponseException($response);
    }

    protected function redirect(string $url = '', int $code = 302): void
    {
        $response = Response::create($url, 'redirect', $code);
        throw new HttpResponseException($response);
    }

    protected function getResponseType(): string
    {
        return (request()->isJson() || request()->isAjax() || request()->isPost()) ? 'json' : 'html';
    }

    protected function jsonSuccess(object|array $data, int|string $count, string $msg = 'success', int $code = 1): Json
    {
        return json(compact('code', 'msg', 'data', 'count'));
    }

}
