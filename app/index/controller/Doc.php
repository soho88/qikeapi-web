<?php

namespace app\index\controller;

use app\admin\model\ApiInterface as ApiInterfaceModel;
use app\admin\model\ApiLog as ApiLogModel;
use think\App;

class Doc
{
    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function index($name = '')
    {
        $interface = ApiInterfaceModel::where('name', (string)$name)->where('status', 1)->find();
        if (!$interface) return view('doc/notfound', ['siteName' => siteName()])->code(404);
        // 后台关闭实名认证后，文档里不再出现「需实名」标记
        if (!\app\common\service\AlipayCertifyService::enabled()) {
            $interface->need_certify = 0;
        }

        $params       = json_decode((string)$interface->params, true) ?: [];
        $returnParams = json_decode((string)$interface->return_params, true) ?: [];
        // 上游 URL 里的 {占位符} 也作为请求参数展示，避免文档里看不到必填项
        if (preg_match_all('/\{([a-zA-Z0-9_]+)\}/', (string)$interface->target_url, $pm)) {
            $names = array_column($params, 'name');
            foreach (array_unique($pm[1]) as $ph) {
                if (in_array($ph, $names, true)) continue;
                $params[] = ['name' => $ph, 'type' => 'string', 'required' => 1, 'desc' => '必填，上游占位参数'];
            }
        }
        $url          = $this->app->request->domain() . '/api/' . $interface->name;

        $codeExamples = [
            'php'   => "<?php\n\$url = '{$url}';\n\$res = file_get_contents(\$url);\necho \$res;",
            'js'    => "fetch('{$url}')\n  .then(r => r.json())\n  .then(console.log);",
            'curl'  => "curl '{$url}'",
            'python'=> "import requests\nprint(requests.get('{$url}').text)",
        ];

        return view('doc/index', [
            'siteName'        => siteName(),
            'siteKeywords'    => (string)(\app\admin\model\ApiConfig::where(['group' => 'base', 'name' => 'site_keywords'])->value('value') ?: ''),
            'interface'       => $interface,
            'interfaceUrl'    => $url,
            'params'          => $params,
            'returnParams'    => $returnParams,
            'codeExamples'    => $codeExamples,
            'priceText'       => (int)$interface->charge_type === 0 ? '免费' : number_format((float)$interface->price, 4, '.', ''),
            'succCode'        => (string)($interface->success_code ?: '200'),
            'requestExample'  => (string)($interface->request_example ?: ($url . '?api_key=YOUR_API_KEY')),
            'responseExample' => (string)($interface->response_example ?: "{\n  \"code\": 200,\n  \"msg\": \"success\",\n  \"data\": {}\n}"),
            'todayCount'      => ApiLogModel::where('interface_id', $interface->id)->where('create_time', '>=', strtotime('today'))->count(),
            'updateTime'      => $interface->update_time ? date('Y-m-d H:i:s', (int)$interface->update_time) : '',
        ]);
    }
}
