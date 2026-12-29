<?php

namespace app\index\middleware;

use Closure;
use think\facade\View;

/**
 * 前台公共模板变量
 * 避免各控制器漏传变量时，PHP 8 下模板抛“未定义变量”异常
 * 注：本中间件挂在 app/index/middleware.php（应用中间件），执行时应用已解析完成
 */
class ViewShare
{
    public function handle($request, Closure $next)
    {
        // 未安装时不做任何模板注入，避免读不存在的配置表
        if (!is_file(root_path() . 'config/install/lock/install.lock')) {
            return $next($request);
        }

        $friendLinks = [];
        $rawLinks    = apiConfig('links', 'friend_links');
        foreach (preg_split('/\r\n|\r|\n/', $rawLinks) as $line) {
            $line = trim($line);
            if ($line === '' || !str_contains($line, '|')) continue;
            [$linkName, $linkUrl] = array_map('trim', explode('|', $line, 2));
            if ($linkName === '' || $linkUrl === '') continue;
            $friendLinks[] = ['name' => $linkName, 'url' => $linkUrl];
        }

        // 浏览器图标：读取后台「网站设置」上传的 ico，并附带修改时间避免浏览器缓存
        $siteIco = (string)(sysConfig('site', 'site_ico') ?: '/favicon.ico');
        if ($siteIco !== '' && !preg_match('#^https?://#i', $siteIco)) {
            $icoFile = public_path() . ltrim((string)parse_url($siteIco, PHP_URL_PATH), '/');
            if (is_file($icoFile)) {
                $siteIco .= (str_contains($siteIco, '?') ? '&' : '?') . 'v=' . filemtime($icoFile);
            }
        }

        View::assign([
            'siteName'          => siteName(),
            'siteIco'           => $siteIco,
            'logoTitle'         => (string)(sysConfig('site', 'logo_title') ?: siteName()),
            'siteBeian'         => apiConfig('base', 'beian', (string)(sysConfig('site', 'site_beian') ?: '')),
            'friendLinks'       => $friendLinks,
            'fl'                => [],
            'wxEnabled'         => 0,
            'qqEnabled'         => 0,
            'unreadCount'       => 0,
            'unreadNoticeCount' => 0,
            'kwType'            => 0,
            'ucUrl'             => '/user',
            'example'           => '',
            'stKey'             => 0,
            'stName'            => '',
        ]);

        return $next($request);
    }
}
