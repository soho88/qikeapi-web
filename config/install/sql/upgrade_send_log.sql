-- ============================================================
-- 升级脚本：新增邮件/短信发送记录审计
-- 适用于已完成安装的数据库；新装请直接使用 install_qike.sql
-- 如使用了自定义表前缀，请把 ea8_ 替换成实际前缀
-- ============================================================

CREATE TABLE IF NOT EXISTS `ea8_send_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `channel` varchar(10) NOT NULL DEFAULT 'email' COMMENT '通道 email/sms',
  `scene` varchar(30) NOT NULL DEFAULT '' COMMENT '业务场景',
  `target` varchar(190) NOT NULL DEFAULT '' COMMENT '接收方（邮箱/手机号）',
  `subject` varchar(190) NOT NULL DEFAULT '' COMMENT '标题/模板CODE',
  `content` text COMMENT '内容摘要（不保存验证码）',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1成功 0失败',
  `error` varchar(500) NOT NULL DEFAULT '' COMMENT '失败原因',
  `ip` varchar(64) NOT NULL DEFAULT '' COMMENT '请求IP',
  `user_id` bigint(20) unsigned NOT NULL DEFAULT '0' COMMENT '操作用户ID',
  `create_time` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '发送时间',
  PRIMARY KEY (`id`),
  KEY `idx_target` (`target`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='邮件短信发送记录';

INSERT INTO `ea8_system_menu` (`id`,`pid`,`title`,`icon`,`href`,`params`,`target`,`sort`,`status`,`remark`,`create_time`,`update_time`,`delete_time`)
SELECT 38, 2, '发送记录', 'fa fa-envelope-circle-check', 'system.send_log/index', '', '_self', 3, 1, '邮件/短信发送审计', 1795300000, 1795300000, NULL
WHERE NOT EXISTS (SELECT 1 FROM `ea8_system_menu` WHERE `id` = 38);

INSERT INTO `ea8_system_node` (`id`,`node`,`title`,`type`,`is_auth`,`create_time`,`update_time`)
SELECT 153, 'system.send_log', '发送记录', 1, 1, 1795300000, 1795300000
WHERE NOT EXISTS (SELECT 1 FROM `ea8_system_node` WHERE `id` = 153);
INSERT INTO `ea8_system_node` (`id`,`node`,`title`,`type`,`is_auth`,`create_time`,`update_time`)
SELECT 154, 'system.send_log/index', '列表', 2, 1, 1795300000, 1795300000
WHERE NOT EXISTS (SELECT 1 FROM `ea8_system_node` WHERE `id` = 154);
INSERT INTO `ea8_system_node` (`id`,`node`,`title`,`type`,`is_auth`,`create_time`,`update_time`)
SELECT 155, 'system.send_log/delete', '删除', 2, 1, 1795300000, 1795300000
WHERE NOT EXISTS (SELECT 1 FROM `ea8_system_node` WHERE `id` = 155);
INSERT INTO `ea8_system_node` (`id`,`node`,`title`,`type`,`is_auth`,`create_time`,`update_time`)
SELECT 156, 'system.send_log/clear', '清空', 2, 1, 1795300000, 1795300000
WHERE NOT EXISTS (SELECT 1 FROM `ea8_system_node` WHERE `id` = 156);

-- 移除原厂官网菜单
DELETE FROM `ea8_system_menu` WHERE `href` LIKE CONCAT('%', 0x616864616f6b652e636f6d, '%');
