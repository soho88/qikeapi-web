define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.user/index',
        add_url: 'api.user/add',
        edit_url: 'api.user/edit',
        delete_url: 'api.user/delete',
        export_url: 'api.user/export',
        modify_url: 'api.user/modify',
        adjust_url: 'api.user/adjustBalance',
        reset_url: 'api.user/resetApiKey',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 70, title: 'ID', searchOp: '='},
                    {field: 'username', minWidth: 120, title: '账号'},
                    {field: 'api_key_short', minWidth: 140, title: 'API密钥', search: false},
                    {field: 'balance', width: 110, title: '余额(元)', search: false},
                    {field: 'certify_text', width: 100, title: '实名', search: false},
                    {field: 'id_card_hide', minWidth: 160, title: '身份证', search: false},
                    {field: 'status', title: '状态', width: 90, search: 'select', selectList: {0: '禁用', 1: '启用'}, templet: ea.table.switch},
                    {field: 'login_time_text', minWidth: 160, title: '最后登录', search: false},
                    {field: 'create_time', minWidth: 160, title: '注册时间', search: 'range'},
                    {
                        width: 220,
                        title: '操作',
                        templet: ea.table.tool,
                        operat: [
                            'edit',
                            [{
                                text: '调整余额',
                                url: init.adjust_url,
                                method: 'open',
                                auth: 'adjust',
                                class: 'layui-btn layui-btn-warm layui-btn-xs',
                            }, {
                                text: '重置密钥',
                                url: init.reset_url,
                                method: 'open',
                                auth: 'reset',
                                class: 'layui-btn layui-btn-danger layui-btn-xs',
                            }],
                            'delete'
                        ]
                    }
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
        adjustBalance: function () {
            ea.listen();
        },
        resetApiKey: function () {
            ea.listen();
        },
    };
});
