-- 测试数据插入脚本
-- 数据库: game_sell

-- 清空并插入游戏分类
INSERT INTO sys_game (id, parent_id, name, icon, sort, status, required_fields, price_range, commission_rate, create_time, update_time) VALUES
(1, 0, '英雄联盟', '', 1, 1, NULL, NULL, 0.0800, NOW(), NOW()),
(2, 0, '王者荣耀', '', 2, 1, NULL, NULL, 0.0800, NOW(), NOW()),
(3, 0, '和平精英', '', 3, 1, NULL, NULL, 0.0800, NOW(), NOW()),
(4, 0, '原神', '', 4, 1, NULL, NULL, 0.0800, NOW(), NOW()),
(5, 0, '穿越火线', '', 5, 1, NULL, NULL, 0.0800, NOW(), NOW()),
(6, 0, 'CS2', '', 6, 1, NULL, NULL, 0.0800, NOW(), NOW()),
(7, 0, 'Steam账号', '', 7, 1, NULL, NULL, 0.0800, NOW(), NOW()),
(8, 0, '永劫无间', '', 8, 1, NULL, NULL, 0.0800, NOW(), NOW()),
(9, 0, 'DNF', '', 9, 1, NULL, NULL, 0.0800, NOW(), NOW()),
(10, 0, '其他游戏', '', 99, 1, NULL, NULL, 0.0800, NOW(), NOW())
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- 插入Banner
INSERT INTO sys_banner (id, title, image, link_type, link_value, sort, position, status, start_time, end_time, create_time, update_time) VALUES
(1, '新人专享', 'https://images.unsplash.com/photo-1542751371-adc38448a05e?w=1200&h=400&fit=crop', 'page', '/new-user', 1, 'home', 1, NULL, NULL, NOW(), NOW()),
(2, '官方验号保障', 'https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=1200&h=400&fit=crop', 'page', '/inspect', 2, 'home', 1, NULL, NULL, NOW(), NOW()),
(3, '限时特惠', 'https://images.unsplash.com/photo-1511512578047-dfb367046420?w=1200&h=400&fit=crop', 'page', '/sale', 3, 'home', 1, NULL, NULL, NOW(), NOW())
ON DUPLICATE KEY UPDATE title=VALUES(title);

-- 插入测试用户（管理员 + 卖家 + 买家）
-- 密码统一为: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi (即 'password')
INSERT INTO t_user (phone, password, nickname, avatar, real_name, id_card, id_card_last4, is_real_name, real_name_time, role, credit_score, credit_level, balance, frozen_amount, status, last_login_time, last_login_ip, register_source, inviter_id, is_delete, create_time, update_time) VALUES
('13800000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '超级管理员', '', '管', '', '0000', 1, NOW(), 3, 500, 5, 0, 0, 1, NOW(), '127.0.0.1', 1, NULL, 0, NOW(), NOW()),
('13600000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王者卖家', '', '李', '', '1234', 1, NOW(), 2, 120, 4, 500, 0, 1, NOW(), '127.0.0.1', 1, NULL, 0, NOW(), NOW()),
('13600000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '荣耀买家', '', '王', '', '5678', 1, NOW(), 1, 100, 3, 2000, 0, 1, NOW(), '127.0.0.1', 1, NULL, 0, NOW(), NOW()),
('13600000003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '钻石卖家', '', '张', '', '9012', 1, NOW(), 2, 150, 4, 800, 0, 1, NOW(), '127.0.0.1', 1, NULL, 0, NOW(), NOW()),
('13600000004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '新手买家', '', '赵', '', '3456', 0, NULL, 1, 100, 3, 500, 0, 1, NOW(), '127.0.0.1', 1, NULL, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE nickname=VALUES(nickname);

-- 获取卖家ID
SET @seller1 = (SELECT id FROM t_user WHERE phone = '13600000001' LIMIT 1);
SET @seller2 = (SELECT id FROM t_user WHERE phone = '13600000003' LIMIT 1);
SET @buyer1 = (SELECT id FROM t_user WHERE phone = '13600000002' LIMIT 1);
SET @buyer2 = (SELECT id FROM t_user WHERE phone = '13600000004' LIMIT 1);

-- 插入测试账号商品
INSERT INTO t_account (seller_id, game_id, game_name, server_name, role_name, password, `rank`, level, description, price, origin_price, cover_image, images, bind_phone, bind_email, bind_real_name, can_bind_desc, sale_status, audit_status, audit_remark, sales_count, view_count, is_top, top_expire_time, inspect_status, inspect_report_id, is_delete, create_time, update_time) VALUES
(@seller1, 1, '英雄联盟', '艾欧尼亚', '峡谷之光', 'demo_pass_encrypted', '钻石IV', 30, '英雄120个，皮肤360个，包含至臻×5，限定×12。符文全满，天赋全解锁。', 288.00, 350.00, 'https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800&h=600&fit=crop', '["https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800","https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800","https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800","https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800","https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800"]', 1, 1, 1, '支持协助更换绑定手机/邮箱', 2, 1, NULL, 23, 1520, 1, DATE_ADD(NOW(), INTERVAL 7 DAY), 1, NULL, 0, DATE_SUB(NOW(), INTERVAL 3 DAY), NOW()),

(@seller1, 2, '王者荣耀', '微信区', '打野狂魔', 'demo_pass_encrypted', '最强王者', 30, '国服50星，全英雄满级，100+皮肤，赛季限定齐全。', 588.00, 700.00, 'https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800&h=600&fit=crop', '["https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800","https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800","https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800","https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800","https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800"]', 1, 0, 1, '可换绑手机，邮箱未绑定', 2, 1, NULL, 8, 430, 0, NULL, 0, NULL, 0, DATE_SUB(NOW(), INTERVAL 1 DAY), NOW()),

(@seller1, 4, '原神', '天空岛', '旅行者', 'demo_pass_encrypted', '冒险等级60', 60, '满命甘雨、满命胡桃、专武多把，角色池深度账号。', 1288.00, 1500.00, 'https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800&h=600&fit=crop', '["https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800","https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800","https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800","https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800","https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800"]', 1, 1, 0, '未实名，可直接换绑', 2, 1, NULL, 2, 890, 0, NULL, 1, NULL, 0, DATE_SUB(NOW(), INTERVAL 12 HOUR), NOW()),

(@seller2, 1, '英雄联盟', '黑色玫瑰', '暗夜猎手', 'demo_pass_encrypted', '大师', 30, '全英雄，500+皮肤，龙瞎龙虾等稀有皮肤齐全。', 1688.00, 2000.00, 'https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800&h=600&fit=crop', '["https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800","https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800","https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800","https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800","https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800"]', 1, 1, 1, '可换绑', 2, 1, NULL, 5, 2100, 1, DATE_ADD(NOW(), INTERVAL 5 DAY), 1, NULL, 0, DATE_SUB(NOW(), INTERVAL 5 DAY), NOW()),

(@seller2, 5, '穿越火线', '电信一区', '枪王之王', 'demo_pass_encrypted', '枪王', 100, '英雄武器50+，王者武器10+，稀有角色齐全。', 388.00, 500.00, 'https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800&h=600&fit=crop', '["https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800","https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800","https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800","https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800","https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800"]', 1, 1, 1, '可换绑', 2, 1, NULL, 12, 670, 0, NULL, 1, NULL, 0, DATE_SUB(NOW(), INTERVAL 2 DAY), NOW()),

(@seller2, 3, '和平精英', 'QQ区', '战神', 'demo_pass_encrypted', '无敌战神', 80, '12赛季战神，时装200+，载具皮肤10+。', 888.00, 1000.00, 'https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800&h=600&fit=crop', '["https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800","https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800","https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800","https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800","https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800"]', 1, 0, 1, '可换绑手机', 2, 1, NULL, 3, 320, 0, NULL, 0, NULL, 0, DATE_SUB(NOW(), INTERVAL 6 HOUR), NOW()),

(@seller1, 6, 'CS2', '完美平台', '狙击手', 'demo_pass_encrypted', '大地球', 40, '优先账号，库存价值高，龙狙、火蛇等稀有饰品。', 2588.00, 3000.00, 'https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800&h=600&fit=crop', '["https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800","https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800","https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800","https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800","https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800"]', 1, 1, 0, '未实名，可自由换绑', 2, 1, NULL, 1, 150, 0, NULL, 0, NULL, 0, DATE_SUB(NOW(), INTERVAL 1 HOUR), NOW()),

(@seller2, 8, '永劫无间', '网易', '天海大师', 'demo_pass_encrypted', '修罗', 50, '全角色解锁，大量时装武器皮肤，赛季奖励齐全。', 688.00, 800.00, 'https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800&h=600&fit=crop', '["https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800","https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800","https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800","https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800","https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800"]', 1, 1, 1, '可换绑', 2, 1, NULL, 6, 450, 0, NULL, 1, NULL, 0, DATE_SUB(NOW(), INTERVAL 1 DAY), NOW()),

(@seller1, 9, 'DNF', '跨1', '狂战士', 'demo_pass_encrypted', '增幅15', 110, '全身增幅15，神话装备毕业，宠物称号齐全。', 3688.00, 4000.00, 'https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800&h=600&fit=crop', '["https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800","https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800","https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800","https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800","https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800"]', 1, 1, 1, '可换绑', 2, 1, NULL, 0, 230, 0, NULL, 0, NULL, 0, DATE_SUB(NOW(), INTERVAL 3 HOUR), NOW()),

(@seller2, 7, 'Steam账号', '全球', '收藏家', 'demo_pass_encrypted', '500+游戏', 10, '500+游戏库，3A大作齐全，家庭共享已开启。', 1888.00, 2200.00, 'https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800&h=600&fit=crop', '["https://images.unsplash.com/photo-1493711662062-fa541f7f3d24?w=800","https://images.unsplash.com/photo-1542751371-adc38448a05e?w=800","https://images.unsplash.com/photo-1552820728-8b83bb6b2b0f?w=800","https://images.unsplash.com/photo-1511512578047-dfb367046420?w=800","https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800"]', 1, 1, 0, '未实名，账号可自由修改', 2, 1, NULL, 4, 780, 1, DATE_ADD(NOW(), INTERVAL 10 DAY), 0, NULL, 0, DATE_SUB(NOW(), INTERVAL 4 DAY), NOW());

-- 插入测试订单
INSERT INTO t_order (order_no, buyer_id, seller_id, account_id, account_snapshot, order_amount, service_fee, inspect_fee, compensate_fee, pay_amount, pay_channel, pay_status, pay_time, pay_order_no, status, inspect_status, inspector_id, inspect_time, inspect_report_id, bind_status, confirm_time, complete_time, cancel_time, cancel_reason, expire_time, commission_rate, seller_income, platform_income, handler_id, remark, is_delete, create_time, update_time)
SELECT
  CONCAT('ORD', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD(FLOOR(RAND()*100000), 5, '0')),
  @buyer1,
  a.seller_id,
  a.id,
  JSON_OBJECT('game_name', a.game_name, 'server_name', a.server_name, 'rank', a.`rank`, 'price', a.price),
  a.price,
  ROUND(a.price * 0.08, 2),
  9.90,
  CASE WHEN FLOOR(RAND()*2) = 1 THEN ROUND(a.price * 0.03, 2) ELSE 0 END,
  a.price + 9.90 + CASE WHEN FLOOR(RAND()*2) = 1 THEN ROUND(a.price * 0.03, 2) ELSE 0 END,
  FLOOR(1 + RAND()*3),
  1,
  DATE_SUB(NOW(), INTERVAL FLOOR(RAND()*72) HOUR),
  CONCAT('PAY', DATE_FORMAT(NOW(), '%Y%m%d%H%i%S'), FLOOR(RAND()*10000)),
  CASE FLOOR(RAND()*5)
    WHEN 0 THEN 10
    WHEN 1 THEN 15
    WHEN 2 THEN 20
    WHEN 3 THEN 30
    ELSE 40
  END,
  CASE WHEN FLOOR(RAND()*3) = 0 THEN 0 ELSE 1 END,
  NULL,
  NULL,
  NULL,
  CASE WHEN FLOOR(RAND()*3) = 0 THEN 0 ELSE 2 END,
  NULL,
  NULL,
  NULL,
  NULL,
  DATE_ADD(NOW(), INTERVAL 30 MINUTE),
  0.08,
  ROUND(a.price * 0.92, 2),
  ROUND(a.price * 0.08, 2),
  NULL,
  NULL,
  0,
  DATE_SUB(NOW(), INTERVAL FLOOR(RAND()*168) HOUR),
  NOW()
FROM t_account a
WHERE a.sale_status = 2
LIMIT 5;

-- 插入测试消息
INSERT INTO t_message (user_id, user_type, title, content, type, link_type, link_value, is_read, read_time, sms_sent, create_time)
VALUES
(@buyer1, 1, '订单支付成功', '您的订单已支付成功，等待平台验号。', 2, 'order', '1', 0, NULL, 0, NOW()),
(@buyer1, 1, '账号审核通过', '您关注的账号已通过审核并上架。', 2, 'account', '1', 0, NULL, 0, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(@buyer1, 1, '欢迎注册', '欢迎来到游戏账号交易平台，祝您交易愉快！', 1, NULL, NULL, 1, NOW(), 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(@seller1, 2, '新订单提醒', '您的账号有新买家下单，请等待平台处理。', 2, 'order', '1', 0, NULL, 0, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(@seller1, 2, '收益到账', '您的交易收益已结算到账户余额。', 2, 'balance', NULL, 1, NOW(), 0, DATE_SUB(NOW(), INTERVAL 5 HOUR));

-- 插入测试评价
INSERT IGNORE INTO t_review (order_id, order_no, account_id, reviewer_id, reviewee_id, score, item_score, content, images, reply, reply_time, append_content, append_time, status, create_time, update_time)
SELECT
  o.id,
  o.order_no,
  o.account_id,
  o.buyer_id,
  o.seller_id,
  5,
  '{"desc":5,"service":5,"bind":5,"speed":5,"overall":5}',
  '账号非常好，和描述完全一致，卖家配合换绑很顺利，推荐购买！',
  NULL,
  '感谢好评，祝您游戏愉快！',
  DATE_ADD(o.complete_time, INTERVAL 2 HOUR),
  NULL,
  NULL,
  1,
  o.complete_time,
  NOW()
FROM t_order o
WHERE o.status = 40
LIMIT 3;

-- 更新账号统计
UPDATE t_user u SET
  balance = CASE
    WHEN u.phone = '13600000001' THEN 500
    WHEN u.phone = '13600000002' THEN 2000
    WHEN u.phone = '13600000003' THEN 800
    WHEN u.phone = '13600000004' THEN 500
    ELSE balance
  END
WHERE u.phone IN ('13600000001', '13600000002', '13600000003', '13600000004');