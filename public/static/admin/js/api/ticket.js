define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.ticket/index',
        delete_url: 'api.ticket/delete',
        export_url: 'api.ticket/export',
    };

    var catMap  = {tech: '技术咨询', suggest: '功能建议', bug: '问题反馈', other: '其他'};
    var priMap  = {1: '低', 2: '中', 3: '高', 4: '紧急'};
    var stMap   = {0: '待处理', 1: '处理中', 2: '已回复', 3: '已关闭'};
    var stClass = {0: 'layui-bg-orange', 1: 'layui-bg-blue', 2: 'layui-bg-green', 3: 'layui-bg-gray'};

    // 时间兼容：模型返回字符串时间或时间戳
    function fmtTime(v) {
        if (!v) return '-';
        var ts = String(v);
        var t = /^\d+$/.test(ts) ? new Date(Number(ts) * 1000) : new Date(ts.replace(/-/g, '/'));
        if (isNaN(t.getTime())) return ts;
        var p = function (n) { return n < 10 ? '0' + n : n; };
        return t.getFullYear() + '-' + p(t.getMonth() + 1) + '-' + p(t.getDate()) + ' ' + p(t.getHours()) + ':' + p(t.getMinutes());
    }

    return {
        index: function () {
            ea.table.render({
                init: init,
                toolbar: ['refresh', 'delete', 'export'],
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 80, title: 'ID', searchOp: '='},
                    {field: 'title', minWidth: 190, title: '标题', search: true},
                    {field: 'username', width: 110, title: '用户', search: false, templet: function (d) { return d.username || ('用户#' + d.user_id); }},
                    {field: 'category', width: 100, title: '分类', search: 'select', selectList: catMap, templet: function (d) { return catMap[d.category] || d.category; }},
                    {field: 'priority', width: 90, title: '优先级', search: 'select', selectList: priMap, templet: function (d) { return priMap[d.priority] || '-'; }},
                    {field: 'status', width: 90, title: '状态', search: 'select', selectList: stMap, templet: function (d) { return '<span class="layui-badge ' + (stClass[d.status] || '') + '">' + (stMap[d.status] || '-') + '</span>'; }},
                    {field: 'reply_count', width: 80, title: '回复', search: false},
                    {field: 'last_reply_time', width: 120, title: '最后回复', search: false, templet: function (d) { return fmtTime(d.last_reply_time); }},
                    {field: 'create_time', minWidth: 120, title: '提交时间', search: false, templet: function (d) { return fmtTime(d.create_time); }},
                    {width: 190, title: '操作', templet: '<div><a class="layui-btn layui-btn-xs" data-act="view" data-id="{{d.id}}">查看</a><a class="layui-btn layui-btn-xs layui-btn-normal" data-act="close" data-id="{{d.id}}">关闭</a><a class="layui-btn layui-btn-xs layui-btn-danger" data-act="del" data-id="{{d.id}}">删除</a></div>'}
                ]],
            });
            ea.listen();
            // 自定义操作：查看 / 关闭 / 删除（layui 表格渲染在 .layui-table-view，用全局委托）
            $(document).on('click', '.layui-table-view a[data-act]', function () {
                var act = $(this).data('act');
                var id  = $(this).data('id');
                if (act === 'view') { viewTicket(id); }
                else if (act === 'close') { closeTicket(id); }
                else if (act === 'del') { delTicket(id); }
            });
        },
    };

    // 查看工单：对话 + 管理员回复
    function viewTicket(id) {
        $.get(ea.url('api.ticket/detail'), {id: id}, function (res) {
            if (res.code !== 1) { layer.msg(res.msg, {icon: 2}); return; }
            var d = res.data;
            var closed = d.status === 3;
            var closed = d.status === 3;
            // 全局回复函数（content 内联 onclick 调用）
            window.tkReply = function (id) {
                var content = ($('#tkR_content').val() || '').trim();
                if (!content) { layer.msg('请输入回复内容', {icon: 2}); return; }
                $.post(ea.url('api.ticket/reply'), {id: id, content: content}, function (res2) {
                    console.log('[tk] reply resp code=', res2 && res2.code, 'msg=', res2 && res2.msg);
                    if (res2.code === 1) {
                        layer.closeAll();
                        layer.msg('回复成功', {icon: 1, time: 800}, function () { window.location.reload(); });
                    } else {
                        layer.msg(res2.msg, {icon: 2});
                    }
                }, 'json').fail(function (xhr) {
                    layer.msg('回复失败（HTTP ' + xhr.status + '），请刷新页面后重试', {icon: 2});
                });
            };
            var replyBox = closed
                ? '<div style="margin-top:14px;color:#999">该工单已关闭，无法回复。</div>'
                : '<div class="tk-reply-box"><textarea id="tkR_content" maxlength="2000" placeholder="输入回复内容（2000字内）"></textarea>' +
                  '<div style="margin-top:8px;text-align:right"><button type="button" class="layui-btn layui-btn-sm layui-btn-normal" onclick="tkReply(' + d.id + ')">回复</button></div></div>';
            layer.open({
                type: 1,
                title: '工单 #' + d.id + ' · ' + d.title,
                area: ['640px', 'auto'],
                content: '<div style="padding:16px 20px">' +
                    '<div class="tk-detail-meta"><span>用户：' + d.user + '</span><span>分类：' + d.category_text + '</span>' +
                    '<span>优先级：' + d.priority_text + '</span><span>状态：' + d.status_text + '</span>' +
                    '<span>回复：' + d.reply_count + '</span><span>提交：' + d.create_text + '</span></div>' +
                    '<div class="tk-chat">' + d.chat + '</div>' + replyBox + '</div>',
                btn: ['关闭']
            });
        }, 'json').fail(function (xhr) {
            layer.msg('详情加载失败（HTTP ' + xhr.status + '），请刷新页面后重试', {icon: 2});
        });
    }

    // 关闭工单
    function closeTicket(id) {
        layer.confirm('确定关闭该工单吗？关闭后用户无法再回复。', {icon: 3, title: '关闭工单'}, function (idx) {
            $.post(ea.url('api.ticket/close'), {id: id}, function (res) {
                layer.close(idx);
                layer.msg(res.msg, {icon: res.code === 1 ? 1 : 2, time: 800}, function () { if (res.code === 1) window.location.reload(); });
            }, 'json').fail(function (xhr) {
                layer.close(idx);
                layer.msg('关闭失败（HTTP ' + xhr.status + '），请刷新页面后重试', {icon: 2});
            });
        });
    }

    // 删除工单（连同回复）
    function delTicket(id) {
        layer.confirm('确定删除该工单及全部回复吗？此操作不可恢复。', {icon: 3, title: '删除工单'}, function (idx) {
            $.post(ea.url('api.ticket/delete'), {id: id}, function (res) {
                layer.close(idx);
                layer.msg(res.msg, {icon: res.code === 1 ? 1 : 2, time: 800}, function () { if (res.code === 1) window.location.reload(); });
            }, 'json').fail(function (xhr) {
                layer.close(idx);
                layer.msg('删除失败（HTTP ' + xhr.status + '），请刷新页面后重试', {icon: 2});
            });
        });
    }
});
