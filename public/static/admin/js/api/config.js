define(["jquery", "easy-admin"], function ($, ea) {

    return {
        index: function () {
            // 绑定 lay-submit 表单提交（api.config/save）
            ea.listen('', function (res) {
                ea.msg.success(res.msg);
            }, function (err) {
                ea.msg.error(err.msg);
            });
        }
    };
});
