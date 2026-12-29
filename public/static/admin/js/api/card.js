define(["jquery", "easy-admin"], function ($, ea) {

    var init = {
        table_elem: '#currentTable',
        table_render_id: 'currentTableRenderId',
        index_url: 'api.card/index',
        delete_url: 'api.card/delete',
        modify_url: 'api.card/modify',
    };

    return {

        index: function () {
            ea.table.render({
                init: init,
                toolbar: ['refresh', 'delete', 'export'],
                cols: [[
                    {type: "checkbox"},
                    {field: 'id', width: 70, title: 'ID', searchOp: '='},
                    {field: 'card_no', minWidth: 320, title: '卡密'},
                    {field: 'amount', width: 90, title: '面额(元)', search: false},
                    {field: 'status', width: 90, title: '使用状态', search: 'select', selectList: {0: '未使用', 1: '已使用'}},
                    {field: 'user_name', minWidth: 120, title: '使用者', search: false},
                    {field: 'used_time', minWidth: 160, title: '使用时间', search: false},
                    {field: 'remark', minWidth: 140, title: '备注'},
                    {field: 'create_time', minWidth: 160, title: '生成时间', search: 'range'},
                    {width: 140, title: '操作', templet: ea.table.tool, operat: ['delete']}
                ]],
            });
            ea.listen();

            // 生成卡密
            $('#cardGenBtn').on('click', function () {
                var num = String($('input[name=num]').val()).trim();
                var amount = String($('input[name=amount]').val()).trim();
                var remark = String($('input[name=remark]').val()).trim();
                if (!/^\d+$/.test(num) || parseInt(num, 10) < 1 || parseInt(num, 10) > 200) {
                    ea.msg.error('生成数量需为 1-200 的整数'); return;
                }
                if (!/^\d+(\.\d{1,2})?$/.test(amount) || parseFloat(amount) <= 0) {
                    ea.msg.error('面额必须大于 0，最多2位小数'); return;
                }
                $.ajax({
                    url: ea.url(init.index_url.replace('index', 'generate')),
                    type: 'post',
                    data: {num: num, amount: amount, remark: remark},
                    dataType: 'json',
                    success: function (res) {
                        if (res.code === 1) {
                            ea.msg.success(res.msg);
                            setTimeout(function () { location.reload(); }, 800);
                        } else {
                            ea.msg.error(res.msg);
                        }
                    },
                    error: function () { ea.msg.error('请求失败，请重试'); }
                });
            });
        },
    };
});
