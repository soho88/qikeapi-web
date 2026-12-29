define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.user_quota/index',
        edit_url: 'api.user_quota/edit',
        delete_url: 'api.user_quota/delete',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                toolbar: ['refresh', 'delete'],
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 70, title: 'ID', searchOp: '='},
                    {field: 'username', minWidth: 120, title: '用户账号', search: true},
                    {field: 'iface_title', minWidth: 130, title: '接口', search: true},
                    {field: 'total', width: 100, title: '购买次数', search: false},
                    {field: 'used', width: 100, title: '已调用', search: false},
                    {field: 'left', width: 100, title: '剩余', search: false},
                    {field: 'expire_text', minWidth: 160, title: '到期时间', search: false},
                    {field: 'update_time', minWidth: 160, title: '更新时间', search: false},
                    {
                        width: 160,
                        title: '操作',
                        templet: ea.table.tool,
                        operat: ['edit', 'delete']
                    }
                ]],
            });
            ea.listen();
        },
        edit: function () {
            ea.listen();
        },
        delete: function () {
            ea.listen();
        },
    };
});
