define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'system.send_log/index',
        delete_url: 'system.send_log/delete',
        clear_url: 'system.send_log/clear',
    };

    var channelMap = {email: '邮件', sms: '短信'};
    var sceneMap = {
        register: '注册验证',
        forgot: '找回密码',
        bind_email: '绑定邮箱',
        bind_mobile: '绑定手机',
        test: '后台测试'
    };

    return {
        index: function () {
            ea.table.render({
                init: init,
                toolbar: ['refresh', 'delete', [{
                    text: '清空记录',
                    url: init.clear_url,
                    method: 'post',
                    auth: 'clear',
                    class: 'layui-btn layui-btn-sm layui-btn-danger',
                    icon: 'fa fa-trash'
                }]],
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 80, title: 'ID', searchOp: '='},
                    {field: 'channel', width: 90, title: '通道', search: 'select', selectList: channelMap, templet: function (d) {
                        return channelMap[d.channel] || d.channel;
                    }},
                    {field: 'scene', width: 120, title: '场景', search: 'select', selectList: sceneMap, templet: function (d) {
                        return sceneMap[d.scene] || (d.scene || '-');
                    }},
                    {field: 'target', minWidth: 200, title: '接收方'},
                    {field: 'subject', minWidth: 180, title: '标题/模板'},
                    {field: 'content', minWidth: 160, title: '内容摘要', search: false},
                    {field: 'status', width: 90, title: '结果', search: 'select', selectList: {1: '成功', 0: '失败'}, templet: function (d) {
                        return d.status == 1
                            ? '<span class="layui-badge layui-bg-green">成功</span>'
                            : '<span class="layui-badge">失败</span>';
                    }},
                    {field: 'error', minWidth: 220, title: '失败原因', search: false},
                    {field: 'ip', width: 140, title: 'IP'},
                    {field: 'user_id', width: 90, title: '用户ID', search: '='},
                    {field: 'create_time', width: 170, title: '发送时间', search: 'range'},
                    {width: 100, title: '操作', templet: ea.table.tool, operat: ['delete']}
                ]],
            });
            ea.listen();
        },
    };
});
