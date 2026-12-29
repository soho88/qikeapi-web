define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.ip_whitelist/index',
        add_url: 'api.ip_whitelist/add',
        edit_url: 'api.ip_whitelist/edit',
        delete_url: 'api.ip_whitelist/delete',
        export_url: 'api.ip_whitelist/export',
        modify_url: 'api.ip_whitelist/modify',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 70, title: 'ID', searchOp: '='},
                    {field: 'user_name', minWidth: 120, title: '用户账号', search: false},
                    {field: 'ip', minWidth: 160, title: 'IP地址'},
                    {field: 'remark', minWidth: 200, title: '备注'},
                    {field: 'create_time', minWidth: 160, title: '创建时间', search: 'range'},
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
