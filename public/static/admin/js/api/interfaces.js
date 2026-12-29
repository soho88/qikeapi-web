define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.interfaces/index',
        add_url: 'api.interfaces/add',
        edit_url: 'api.interfaces/edit',
        delete_url: 'api.interfaces/delete',
        export_url: 'api.interfaces/export',
        modify_url: 'api.interfaces/modify',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 70, title: 'ID', searchOp: '='},
                    {field: 'sort', width: 70, title: '排序', edit: 'text'},
                    {field: 'name', minWidth: 110, title: '接口标识'},
                    {field: 'title', minWidth: 130, title: '接口名称'},
                    {field: 'cate_title', width: 100, title: '分类', search: false},
                    {field: 'type_text', width: 80, title: '类型', search: false, templet: function (d) {
                        var t = d.type_text || '';
                        if (t === '内置') {
                            return '<span style="display:inline-block;padding:0 4px;border-radius:9px;line-height:18px;font-size:11px;white-space:nowrap;color:#16b777;background:#e7f8f1;border:1px solid #b7e9d5">内置</span>';
                        }
                        if (t === '转发') {
                            return '<span style="display:inline-block;padding:0 8px;border-radius:10px;line-height:20px;font-size:12px;color:#d48806;background:#fdf6e3;border:1px solid #f5dfa8">转发</span>';
                        }
                        return t || '-';
                    }},
                    {field: 'charge_text', minWidth: 210, title: '计费', search: false},
                    {field: 'mode_text', width: 100, title: '扣费模式', search: false},
                    {field: 'auth_text', width: 80, title: '鉴权', search: false, templet: function (d) {
                        var t = d.auth_text || '';
                        if (t === '免密钥') {
                            return '<span style="display:inline-block;padding:0 4px;border-radius:9px;line-height:18px;font-size:11px;white-space:nowrap;color:#16b777;background:#e7f8f1;border:1px solid #b7e9d5">免密钥</span>';
                        }
                        if (t === '需密钥') {
                            return '<span style="display:inline-block;padding:0 4px;border-radius:9px;line-height:18px;font-size:11px;white-space:nowrap;color:#e54d42;background:#fdeceb;border:1px solid #f8c9c5">需密钥</span>';
                        }
                        return t || '-';
                    }},
                    {field: 'need_certify', width: 90, title: '实名', search: 'select', selectList: {0: '无需', 1: '需实名'}, templet: function (d) { return d.need_certify == 1 ? '需实名' : '无需'; }},
                    {field: 'qps', width: 70, title: 'QPS', search: false},
                    {field: 'call_count', width: 100, title: '调用次数', search: false},
                    {field: 'status', title: '状态', width: 90, search: 'select', selectList: {0: '禁用', 1: '启用'}, templet: ea.table.switch},
                    {width: 200, title: '操作', templet: ea.table.tool}
                ]],
            });
            ea.listen();
        },
        add: function () {
            ea.listen();
        },
        edit: function () {
            ea.listen();
        },
    };
});
