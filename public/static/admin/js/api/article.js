define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.article/index',
        add_url: 'api.article/add',
        edit_url: 'api.article/edit',
        delete_url: 'api.article/delete',
        export_url: 'api.article/export',
        modify_url: 'api.article/modify',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 80, title: 'ID', searchOp: '='},
                    {field: 'cate', width: 110, title: '分类', search: 'select', selectList: {2: '平台解答', 1: '相关文章', 3: '资源分享'}, templet: function (d) { return {2: '平台解答', 3: '资源分享'}[d.cate] || '相关文章'; }},
                    {field: 'thumb', width: 120, title: '缩略图', search: false, templet: function (d) { return d.thumb ? '<img src="' + d.thumb + '" style="width:90px;height:54px;object-fit:cover;border-radius:4px">' : '<span style="color:#9aa6b8">无</span>'; }},
                    {field: 'title', minWidth: 200, title: '标题'},
                    {field: 'summary', minWidth: 220, title: '摘要', search: false},
                    {field: 'publish_time', minWidth: 160, title: '发布时间', search: 'range', templet: function (d) { if (!d.publish_time) return '-'; var t = new Date(d.publish_time * 1000); var p = function (n) { return n < 10 ? '0' + n : n; }; return t.getFullYear() + '-' + p(t.getMonth() + 1) + '-' + p(t.getDate()) + ' ' + p(t.getHours()) + ':' + p(t.getMinutes()) + ':' + p(t.getSeconds()); }},
                    {field: 'status', title: '状态', width: 90, search: 'select', selectList: {0: '下架', 1: '发布'}, templet: ea.table.switch},
                    {width: 200, title: '操作', templet: ea.table.tool}
                ]],
            });
            ea.listen();
        },
        add: function () {
            ea.listen(function (dataField) {
                return dealForm(dataField);
            });
        },
        edit: function () {
            ea.listen(function (dataField) {
                return dealForm(dataField);
            });
        },
    };

    // 提交前统一处理：publish_time 字符串转时间戳、自动摘要提取
    function dealForm(dataField) {
        if (dataField.publish_time) {
            var ts = Date.parse(dataField.publish_time.replace(/-/g, '/'));
            dataField.publish_time = ts ? Math.floor(ts / 1000) : 0;
        }
        var auto = document.getElementById('auto_summary');
        if (auto && auto.checked) {
            var html = dataField.content || '';
            var div = document.createElement('div');
            div.innerHTML = html;
            var plain = (div.innerText || div.textContent || '').replace(/\s+/g, ' ').trim();
            dataField.summary = plain.slice(0, 80);
        }
        return dataField;
    }
});
