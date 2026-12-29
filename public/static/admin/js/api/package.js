define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.package/index',
        add_url: 'api.package/add',
        edit_url: 'api.package/edit',
        delete_url: 'api.package/delete',
        export_url: 'api.package/export',
        modify_url: 'api.package/modify',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 70, title: 'ID', searchOp: '='},
                    {field: 'sort', width: 70, title: '排序', edit: 'text'},
                    {field: 'iface_title', minWidth: 120, title: '关联接口', search: false},
                    {field: 'title', minWidth: 150, title: '次数包名称'},
                    {field: 'price', width: 90, title: '价格(元)', search: false},
                    {field: 'quota', width: 100, title: '次数额度', search: false},
                    {field: 'expire_text', width: 90, title: '有效期', search: false},
                    {field: 'hot_text', width: 80, title: '推荐', search: false},
                    {field: 'remark', minWidth: 140, title: '备注'},
                    {field: 'status', title: '状态', width: 90, search: 'select', selectList: {0: '禁用', 1: '启用'}, templet: ea.table.switch},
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
