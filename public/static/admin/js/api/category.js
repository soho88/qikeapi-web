define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.category/index',
        add_url: 'api.category/add',
        edit_url: 'api.category/edit',
        delete_url: 'api.category/delete',
        export_url: 'api.category/export',
        modify_url: 'api.category/modify',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 80, title: 'ID', searchOp: '='},
                    {field: 'sort', width: 80, title: '排序', edit: 'text'},
                    {field: 'title', minWidth: 160, title: '分类名称'},
                    {field: 'remark', minWidth: 200, title: '备注'},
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
