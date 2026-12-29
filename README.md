# 启科API

基于 ThinkPHP 8 的 API 接口聚合与计费管理系统：接口转发/本地接口、按次计费、余额与次数包、卡密充值、订单与支付、用户中心、在线调试、调用日志、公告文章、RBAC 后台等。

## 功能特性

- **接口管理**：支持本地实现类与套用上游接口（URL 占位符转发），成功判定字段/状态码、超时、请求方式可配
- **计费体系**：按次计费、免费接口、包月/次数包、余额充值、后台手动调账
- **用户中心**：工作台、我的接口、在线测试、API 日志、请求历史、余额明细、我的卡密、我的订单、工单、邀请返佣、实名认证（可开关）
- **支付与卡密**：支付宝、微信支付、卡密生成与核销
- **运营能力**：公告、文章、友情链接、备案号、邮件/短信通知、IP 白名单、QPS 限制
- **管理后台**：EasyAdmin 风格后台，RBAC 权限、菜单、节点、系统日志、登录日志、操作日志
- **前台**：首页、全部接口、相关文章、接口文档、用户协议/免责声明等，自适应 PC 与移动端

## 环境要求

- PHP >= 8.3（扩展：pdo、mysqli、curl、mbstring、json、openssl、fileinfo、gd 建议开启）
- MySQL 5.7+ / 8.0（字符集 utf8mb4）
- Nginx 或 Apache（需配置伪静态）
- Composer 2.x
- Redis（可选）

## 快速安装

1. 上传代码，将站点运行目录指向 `public/`
2. 安装依赖：

```bash
composer install --no-dev
```

3. 配置伪静态（Nginx）：

```nginx
location / {
    if (!-e $request_filename) {
        rewrite ^(.*)$ /index.php?s=$1 last;
    }
}
```

4. 浏览器访问 `http://你的域名/install`，按向导填写数据库信息并设置后台管理员账号与密码（密码至少 8 位且包含字母和数字），完成后访问 `/qikeadmin/` 进入后台

> 也可以在根目录复制 `.env.example` 为 `.env` 手动配置数据库后访问安装页导入数据。

## 目录结构

```
app/
├── admin/        管理后台（应用）
├── api/          API 网关（应用）：接口调用、扣费、日志
├── common/       公共模型、服务、工具
└── index/        前台与用户中心（应用）
config/           应用与数据库配置、安装 SQL
extend/           扩展库（二维码识别、IP 库等）
public/           Web 根目录（index.php、静态资源）
composer.json     依赖声明
```

## 接口调用

在后台「接口管理」中新增接口并配置参数、计费与鉴权后，用户可通过以下方式调用：

```
https://你的域名/api/接口标识?api_key=用户密钥&参数=值
```

套用接口填写上游 `target_url` 时，使用 `{参数名}` 占位符，网关会自动替换并转发。

## 安全建议

- 生产环境保持 `APP_DEBUG = false`
- 数据库账号使用最小权限，勿使用 root
- 定期备份数据库与 `public/storage/`
- 后台修改默认入口路径与管理员密码，开启 HTTPS
- 不要将 `.env`、`runtime/`、`public/storage/`、备份文件提交到版本库

## 许可证

本项目基于 [MIT License](LICENSE) 开源。

## 致谢

后台脚手架基于 [EasyAdmin8](https://easydoc.net/)（MIT），主要开源依赖：

- [ThinkPHP 8](https://github.com/top-think/framework)（Apache-2.0）
- Layui、wangEditor、UEditor、Vue 2 等前端组件（各自许可证）
- topthink/think-orm、phpoffice/phpspreadsheet、phpmailer、支付宝/微信 SDK 等 Composer 包（见 `composer.lock`）
