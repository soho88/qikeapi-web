define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.order/index',
        export_url: 'api.order/export',
        confirm_url: 'api.order/confirm',
        delete_url: 'api.order/delete',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                toolbar: ['refresh', 'delete', 'export'],
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 70, title: 'ID', searchOp: '='},
                    {field: 'order_no', minWidth: 190, title: '订单号'},
                    {field: 'order_type', width: 100, title: '类型', search: 'select', selectList: {recharge: '余额充值', package: '次数包购买'}, templet: function (d) { return {recharge: '余额充值', package: '次数包购买'}[d.order_type] || '-'; }},
                    {field: 'user_name', minWidth: 100, title: '用户', search: false},
                    {field: 'title', minWidth: 140, title: '商品'},
                    {field: 'amount', width: 100, title: '金额(元)', search: false, templet: function (d) { return d.amount === '' || d.amount === null || d.amount === undefined ? '-' : parseFloat(d.amount).toString(); }},
                    {field: 'quota', width: 90, title: '次数', search: false},
                    {field: 'pay_type', width: 100, title: '支付方式', search: 'select', selectList: {alipay: '支付宝', wechat: '微信', balance: '余额支付', manual: '手动'}, templet: function (d) { return {alipay: '支付宝', wechat: '微信', balance: '余额支付', manual: '手动'}[d.pay_type] || '-'; }},
                    {field: 'pay_status_text', width: 100, title: '状态', search: false, templet: function (d) { if (d.pay_status === 1) return '<span style="color:#16a34a;font-weight:600">已支付</span>'; if (d.pay_status === 0) return '<span style="color:#dc2626;font-weight:600">待支付</span>'; return '<span style="color:#909399">已关闭</span>'; }},
                    {field: 'pay_time', minWidth: 160, title: '支付时间', search: false, templet: function (d) { if (!d.pay_time) return '-'; var t = new Date(d.pay_time * 1000); var p = function (n) { return n < 10 ? '0' + n : n; }; return t.getFullYear() + '-' + p(t.getMonth() + 1) + '-' + p(t.getDate()) + ' ' + p(t.getHours()) + ':' + p(t.getMinutes()) + ':' + p(t.getSeconds()); }},
                    {field: 'create_time', minWidth: 160, title: '下单时间', search: 'range'},
                    {
                        width: 220,
                        title: '操作',
                        templet: ea.table.tool,
                        operat: [
                            [{
                                text: '确认到账',
                                url: init.confirm_url,
                                method: 'open',
                                auth: 'confirm',
                                class: 'layui-btn layui-btn-success layui-btn-xs',
                                visible: function (d) { return d.pay_status != 1; },
                            }],
                            'delete'
                        ]
                    }
                ]],
            });
            ea.listen();
        },
        confirm: function () {
            ea.listen();
        },
    };
});
