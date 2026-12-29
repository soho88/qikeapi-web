define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.log/index',
        detail_url: 'api.log/detail',
        delete_url: 'api.log/delete',
        export_url: 'api.log/export',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                toolbar: ['refresh', 'delete', 'export'],
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 80, title: 'ID', searchOp: '='},
                    {field: 'user_name', minWidth: 120, title: '用户账号', search: true},
                    {field: 'app_key', minWidth: 180, title: 'API秘钥'},
                    {field: 'interface_name', minWidth: 120, title: '接口'},
                    {field: 'code_text', width: 90, title: '状态', search: 'select', selectList: {'1': '成功', '0': '失败'}, templet: function (d) { return d.code_text === '成功' ? '<span style="color:#16a34a;font-weight:600">成功</span>' : '<span style="color:#dc2626;font-weight:600">失败</span>'; }},
                    {field: 'response_time', width: 100, title: '耗时(ms)', search: false},
                    {field: 'ip', minWidth: 130, title: 'IP'},
                    {field: 'create_time', minWidth: 160, title: '调用时间', search: 'range'},
                    {
                        width: 100,
                        title: '操作',
                        templet: ea.table.tool,
                        operat: [
                            [{
                                text: '详情',
                                url: init.detail_url,
                                method: 'open',
                                auth: 'detail',
                                class: 'layui-btn layui-btn-normal layui-btn-xs',
                            }]
                        ]
                    }
                ]],
            });
            ea.listen();
        },
        detail: function () {
        },
    };
});
