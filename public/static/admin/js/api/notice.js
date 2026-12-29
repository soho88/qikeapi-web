define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.notice/index',
        add_url: 'api.notice/add',
        edit_url: 'api.notice/edit',
        delete_url: 'api.notice/delete',
        export_url: 'api.notice/export',
        modify_url: 'api.notice/modify',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 80, title: 'ID', searchOp: '='},
                    {field: 'title', minWidth: 220, title: '标题'},
                    {field: 'level', width: 110, title: '等级', search: 'select', selectList: {1: '普通', 2: '重要'}, templet: function (d) { return d.level == 2 ? '<span class="layui-badge">重要</span>' : '<span class="layui-badge layui-bg-cyan">普通</span>'; }},
                    {field: 'content', minWidth: 260, title: '内容摘要', search: false, templet: function (d) { var div = document.createElement('div'); div.innerHTML = d.content || ''; var plain = (div.innerText || div.textContent || '').replace(/\s+/g, ' ').trim(); return plain.length > 60 ? plain.slice(0, 60) + '...' : plain; }},
                    {field: 'sort', width: 90, title: '排序'},
                    {field: 'create_time', minWidth: 160, title: '发布时间', search: 'range', templet: function (d) { if (!d.create_time) return '-'; var ts = String(d.create_time); var t = /^\d+$/.test(ts) ? new Date(Number(ts) * 1000) : new Date(ts.replace(/-/g, '/')); if (isNaN(t.getTime())) return ts; var p = function (n) { return n < 10 ? '0' + n : n; }; return t.getFullYear() + '-' + p(t.getMonth() + 1) + '-' + p(t.getDate()) + ' ' + p(t.getHours()) + ':' + p(t.getMinutes()) + ':' + p(t.getSeconds()); }},
                    {field: 'status', title: '状态', width: 90, search: 'select', selectList: {0: '下架', 1: '发布'}, templet: ea.table.switch},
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
