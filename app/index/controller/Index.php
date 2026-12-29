<?php

namespace app\index\controller;

use app\admin\model\ApiArticle as ApiArticleModel;
use app\admin\model\ApiCategory as ApiCategoryModel;
use app\admin\model\ApiConfig as ApiConfigModel;
use app\admin\model\ApiInterface as ApiInterfaceModel;
use app\admin\model\ApiLog as ApiLogModel;
use app\admin\model\ApiNotice as ApiNoticeModel;
use app\admin\model\User as UserModel;
use think\App;

class Index
{
    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function index()
    {
        $interfaces = ApiInterfaceModel::where('status', 1)->order('sort asc,id asc')->limit(12)->select();
        $recentLogs = ApiLogModel::withoutField('request_params,response_body,user_agent')
            ->order('id desc')->limit(8)->select();

        // 平台公告：跑马灯展示公告正文纯文本，标题可后台配置
        $noticeItems = [];
        $noticeRows  = ApiNoticeModel::where('status', 1)->where('target_type', 0)->order('sort asc,id desc')->limit(5)->select();
        foreach ($noticeRows as $row) {
            $text = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode((string)$row->content, ENT_QUOTES, 'UTF-8'))));
            $text = str_replace(["\xc2\xa0", "\xe3\x80\x80"], ' ', $text);
            if ($text === '') $text = (string)$row->title;
            $noticeItems[] = [
                'level' => (int)$row->level,
                'title' => (string)$row->title,
                'text'  => $text,
            ];
        }

        // 首屏控制台：只取最近的成功调用，前端打字机逐条展示
        $heroCalls = $this->successCalls(20);

        return view('index/index', [
            'siteName'        => siteName(),
            'siteKeywords'    => $this->configValue('site_keywords'),
            'siteDescription' => $this->configValue('site_description'),
            'interfaces'      => $interfaces,
            'recentLogs'      => $recentLogs,
            'cates'           => ApiCategoryModel::where('status', 1)->order('sort asc,id asc')->select(),
            'notices'         => $noticeRows,
            'noticeItems'     => $noticeItems,
            'noticeBarTitle'  => apiConfig('notice', 'notice_bar_title', '平台公告'),
            'heroCallsJson'   => json_encode($heroCalls, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
            'interfaceCount'  => ApiInterfaceModel::where('status', 1)->count(),
            'logCount'        => ApiLogModel::count(),
            'todayLogCount'   => ApiLogModel::where('create_time', '>=', strtotime('today'))->count(),
            'userCount'       => UserModel::count(),
        ]);
    }

    /**
     * 首页「实时调用流」轮询接口
     */
    public function live()
    {
        $logs  = ApiLogModel::withoutField('request_params,response_body,user_agent')
            ->order('id desc')->limit(8)->select();
        $items = [];
        foreach ($logs as $log) {
            $items[] = [
                'title'   => (string)$log->title,
                'initial' => (string)$log->title_initial,
                'color'   => (string)$log->icon_color,
                'calls'   => (int)$log->call_count,
            ];
        }
        return json([
            'code'  => 1,
            'items' => $items,
            'today' => ApiLogModel::where('create_time', '>=', strtotime('today'))->count(),
            'hero'  => $this->successCalls(20),
        ]);
    }

    /**
     * 最近的成功调用（首页右上角终端展示用）
     */
    private function successCalls(int $limit = 20): array
    {
        $rows  = ApiLogModel::withoutField('request_params,response_body,user_agent')
            ->whereIn('response_code', [1, 200, 1000])
            ->order('id desc')->limit($limit)->select();
        $calls = [];
        foreach ($rows as $row) {
            $appKey  = (string)$row->app_key;
            $calls[] = [
                'name' => (string)($row->interface_name ?: 'your-api'),
                'key'  => $appKey === '' ? 'ak_••••••••' : (mb_substr($appKey, 0, 7) . '••••••••'),
                'ms'   => max(0, (int)$row->response_time),
            ];
        }
        if (!$calls) {
            $calls[] = ['name' => 'your-api', 'key' => 'ak_••••••••', 'ms' => 0];
        }
        return $calls;
    }

    public function ifaces()
    {
        $kw     = trim((string)$this->app->request->get('kw', ''));
        $cate   = (int)$this->app->request->get('cate', 0);
        $charge = (string)$this->app->request->get('charge', '');
        $page   = max(1, (int)$this->app->request->get('page', 1));
        $limit  = 12;

        $query = ApiInterfaceModel::where('status', 1);
        if ($kw !== '') $query->where('title|name|description', 'like', '%' . $kw . '%');
        if ($cate > 0) $query->where('cate_id', $cate);
        if ($charge === '0') {
            $query->where('charge_type', 0);
        } elseif ($charge === '1') {
            $query->where('charge_type', '<>', 0);
        }

        $total = $query->count();
        $list  = $query->order('sort asc,id asc')->page($page, $limit)->select();

        $cateCount = [];
        $rows = ApiInterfaceModel::where('status', 1)->field('cate_id, COUNT(*) AS num')->group('cate_id')->select();
        foreach ($rows as $row) {
            $cateCount[(int)$row->cate_id] = (int)$row->num;
        }

        $totalPages = max(1, (int)ceil($total / $limit));
        $pageItems  = [];
        for ($i = 1; $i <= $totalPages; $i++) {
            $pageItems[] = ['type' => 'num', 'val' => $i];
        }

        return view('index/ifaces', [
            'siteName'        => siteName(),
            'siteKeywords'    => $this->configValue('site_keywords'),
            'siteDescription' => $this->configValue('site_description'),
            'interfaces'      => $list,
            'cates'           => ApiCategoryModel::where('status', 1)->order('sort asc,id asc')->select(),
            'cate'            => $cate,
            'charge'          => $charge,
            'kw'              => $kw,
            'page'            => $page,
            'totalPages'      => $totalPages,
            'pageItems'       => $pageItems,
            'total'           => $total,
            'interfaceCount'  => ApiInterfaceModel::where('status', 1)->count(),
            'cateCount'       => $cateCount,
            'curCate'         => $cate,
            'q'               => $kw,
            'curPage'         => $page,
        ]);
    }

    public function articles()
    {
        $cate  = (int)$this->app->request->get('cate', 0);
        $page  = max(1, (int)$this->app->request->get('page', 1));
        $limit = 10;

        $query = ApiArticleModel::where('status', 1);
        if ($cate > 0) $query->where('cate', $cate);

        $total = $query->count();
        $list  = $query->order('sort asc,publish_time desc')->page($page, $limit)->select()->toArray();

        $totalPages = max(1, (int)ceil($total / $limit));
        $pageItems  = [];
        for ($i = 1; $i <= $totalPages; $i++) {
            $pageItems[] = ['type' => 'num', 'val' => $i];
        }

        return view('index/articles', [
            'siteName'        => siteName(),
            'siteKeywords'    => $this->configValue('site_keywords'),
            'siteDescription' => $this->configValue('site_description'),
            'list'            => $list,
            'cate'            => $cate,
            'page'            => $page,
            'totalPages'      => $totalPages,
            'pageItems'       => $pageItems,
            'total'           => $total,
        ]);
    }

    public function article($id = 0)
    {
        $row = ApiArticleModel::where('id', (int)$id)->where('status', 1)->find();
        if (!$row) return response('文章不存在', 404);
        return view('index/article', [
            'siteName'     => siteName(),
            'siteKeywords' => $this->configValue('site_keywords'),
            'row'          => $row,
            'article'      => $row,
        ]);
    }

    public function about()
    {
        return view('index/about', ['siteName' => siteName()]);
    }

    public function agreement()
    {
        return view('index/agreement', ['siteName' => siteName()]);
    }

    public function disclaimer()
    {
        return view('index/disclaimer', ['siteName' => siteName()]);
    }

    private function configValue(string $name): string
    {
        return (string)(ApiConfigModel::where(['group' => 'base', 'name' => $name])->value('value') ?: '');
    }
}
