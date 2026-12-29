define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.balance_log/index',
        delete_url: 'api.balance_log/delete',
        export_url: 'api.balance_log/export',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                toolbar: ['refresh', 'delete', 'export'],
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 80, title: 'ID', searchOp: '='},
                    {field: 'user_id', width: 100, title: '用户ID'},
                    {field: 'type_text', width: 110, title: '类型', search: false},
                    {field: 'amount', width: 110, title: '金额(元)', search: false, templet: function (d) {
                        var v = parseFloat(d.amount);
                        var fmt = String(d.amount).replace(/\.?0+$/, '');
                        if (v < 0) {
                            return '<span style="color:#ff9800">' + fmt + '</span>';
                        }
                        return '<span style="color:#52c41a">' + fmt + '</span>';
                    }},
                    {field: 'quota', width: 100, title: '次数', search: false},
                    {field: 'balance_after', width: 120, title: '变动后余额', search: false},
                    {field: 'remark', minWidth: 200, title: '备注'},
                    {field: 'relate_order_no', minWidth: 180, title: '关联订单', search: false},
                    {field: 'create_time', minWidth: 160, title: '时间', search: 'range'},
                ]],
            });
            ea.listen();
        },
    };
});
