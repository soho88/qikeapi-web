define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'system.login_log/index',
        clear_url: 'system.login_log/clear',
    };

    return {
        index: function () {
            ea.table.render({
                init: init,
                toolbar: ['refresh',
                    [{
                        text: '清空日志',
                        url: 'system.login_log/clear',
                        method: 'post',
                        auth: 'clear',
                        class: 'layui-btn layui-btn-sm layui-btn-danger',
                        icon: 'fa fa-trash'
                    }]
                ],
                cols: [[
                    {field: 'id', width: 80, title: 'ID', search: false},
                    {field: 'username', width: 130, title: '用户名', search: true},
                    {
                        field: 'status', width: 90, title: '结果', templet: function (res) {
                            if (res.status == 1) {
                                return '<span class="layui-badge layui-bg-green">成功</span>';
                            }
                            return '<span class="layui-badge">失败</span>';
                        }
                    },
                    {field: 'ip', width: 150, title: 'IP地址', search: true},
                    {
                        field: 'user_agent', minWidth: 240, title: '浏览器UA', align: 'left', templet: function (res) {
                            return res.user_agent || '-';
                        }
                    },
                    {field: 'msg', minWidth: 150, title: '说明', align: 'left'},
                    {field: 'create_time', width: 170, title: '登录时间', search: 'range'},
                ]]
            });
            ea.listen();
        },
    };
});
