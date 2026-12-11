-- WZCMS Demo · 示例数据
-- 默认后台账号：admin（初始口令不随仓库提供，导入后用 php/tools/set_admin_password.php 设置）
-- 导入方式：mysql -u 用户名 -p 数据库名 < php/sql/demo_data.sql

INSERT INTO `admin` (`id`, `username`, `name`, `password_hash`, `updated_at`) VALUES
  (1, 'admin', '演示管理员', '$2y$10$7UhuG1GrdF8oNJuHRBPpHebJJZwNMTBzPw6eFMk.uS5x9ZQ/K.VCK', '2026-01-05 10:00:00');

INSERT INTO `settings` (`id`, `site_name`, `company`, `slogan`, `phone`, `phone_display`, `email`, `address`, `icp`, `copyright`, `hours`, `wechat`, `wechat_qr`, `official_qr`, `custom_tags`, `logo`, `template`, `seo_title`, `seo_description`, `keywords`, `mail`) VALUES
  (1, 'WZCMS Demo', '示例科技有限公司', '后台存内容，模板写标签，前台自动显示', '400-000-1234', '400-000-1234', 'hello@example.com', '示例市示例区示例路 88 号', '京ICP备00000000号', '© {year} 示例科技有限公司 · Powered by WZCMS', '周一至周五 9:00 – 18:00', 'demo-wx', '', '', NULL, '/assets/img/logo.svg', 'demo', 'WZCMS Demo — 轻量的企业内容管理系统', 'WZCMS 是一套用模板标签驱动的企业内容管理系统：后台管理栏目与内容，模板里写标签，前台自动渲染。', 'WZCMS,内容管理系统,模板标签,企业官网', NULL);

INSERT INTO `content_types` (`id`, `name`, `title_label`, `icon`, `cat_id`, `fields`, `sort_order`, `visible`, `created_at`, `updated_at`) VALUES
  ('serve', '服务项目', '服务', 'products', 'cat-services', '["summary", "intro", "body", "points", "image"]', 5, 1, '2026-01-05 10:00:00', '2026-01-05 10:00:00');

INSERT INTO `categories` (`id`, `name`, `slug`, `type`, `parent_id`, `template`, `list_template`, `detail_template`, `nav_id`, `cover`, `description`, `custom_title`, `custom_desc`, `seo_title`, `seo_description`, `seo_keywords`, `visible`, `sort_order`) VALUES
  ('cat-news', '资讯中心', 'news', 'news', '', '', '', '', 'cat-news', 'cv-1', '产品动态、行业观察与使用贴士。', '', '', '', '', '', 1, 0),
  ('cat-products', '产品中心', 'products', 'product', '', '', '', '', 'cat-products', 'cv-2', '示例产品与套餐说明。', '', '', '', '', '', 1, 1),
  ('cat-cases', '客户案例', 'cases', 'case', '', '', '', '', 'cat-cases', 'cv-3', '示例项目的做法与成果记录。', '', '', '', '', '', 1, 2),
  ('cat-services', '服务项目', 'services', 'serve', '', '', '', '', 'cat-services', 'cv-4', '自定义内容模型的服务条目。', '', '', '', '', '', 1, 3),
  ('cat-about', '关于我们', 'about', 'page', '', 'about.html', '', '', 'cat-about', 'cv-5', '专题栏目，对应一篇可独立编辑的内容。', '', '', '', '', '', 1, 4);

INSERT INTO `navs` (`id`, `name`, `url`, `target`, `parent_id`, `model`, `cat_id`, `is_module`, `module_id`, `icon`, `visible`, `sort_order`, `created_at`, `updated_at`) VALUES
  ('nav-home', '首页', '/index.html', '_self', '', 'link', '', 0, '', '', 1, 0, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('nav-news', '资讯中心', '', '_self', '', 'news', 'cat-news', 0, '', '', 1, 1, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('nav-products', '产品中心', '', '_self', '', 'product', 'cat-products', 0, '', '', 1, 2, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('nav-cases', '客户案例', '', '_self', '', 'case', 'cat-cases', 0, '', '', 1, 3, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('nav-services', '服务项目', '', '_self', '', 'serve', 'cat-services', 1, 'serve', '', 1, 4, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('nav-about', '关于我们', '', '_self', '', 'page', 'cat-about', 0, '', '', 1, 5, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('nav-contact', '联系我们', '/contact.html', '_self', '', 'link', '', 0, '', '', 1, 6, '2026-01-05 10:00:00', '2026-01-05 10:00:00');

INSERT INTO `news` (`id`, `nid`, `title`, `mono`, `image`, `cat`, `cat_label`, `date`, `summary`, `intro`, `body`, `body_html`, `points`, `seo_title`, `seo_description`, `seo_keywords`, `published`, `sort_order`, `created_at`, `updated_at`) VALUES
  ('news-welcome', 1, '欢迎使用 WZCMS Demo', 'DEMO', '', 'cat-news', '资讯中心', '2026-01-01', '这是一套可以直接跑起来的内容管理系统演示站。', '把内容放进后台，把版式写进模板，前台访问时自动渲染，不用手工维护重复的 HTML。', '[]', '<p>WZCMS 把「内容」和「版式」彻底分开：栏目、内容、专题、导航都在后台管理，前台模板只用标签取值。</p><p>你可以先在后台改几条内容，看看前台怎么变；再打开模板文件看看标签是怎么写的。</p>', '["标签驱动，模板不改内容", "栏目可多模型复用", "支持栏目级 SEO"]', '', '', '', 1, 0, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('news-tags', 2, '常用标签速记', 'DEMO', '', 'cat-news', '资讯中心', '2026-01-02', '最常用的几组标签，记住就能自己改版式。', '列表用 list，详情用 detail，站点信息用单标签，栏目用 catlist。', '[]', '<p>内容列表：<code>{wzcms:list type=news num=6}</code>，循环里用 <code>[list:title]</code> 取字段。</p><p>详情页：<code>{wzcms:detail}</code>，字段前缀换成 <code>detail</code>。</p><p>当前栏目信息：<code>{wzcms:cat_name}</code> 或 <code>[curcat:url]</code>。</p>', '["list 标签", "detail 标签", "curcat 字段"]', '', '', '', 1, 1, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('news-seo', 3, '每个栏目都能单独配 SEO', 'DEMO', '', 'cat-news', '资讯中心', '2026-01-03', '栏目 SEO、栏目文案、内容 SEO 是三套独立的东西。', '三套各管一段：页头、正文、详情页。', '[]', '<p>「栏目 SEO」只影响页头的 title 与 description；「栏目文案」是给模板正文用的自定义标题与描述；每条内容还有自己的「高级管理」SEO。三者互不干扰。</p>', '["栏目 SEO 与内容 SEO 分开", "自定义文案不影响页头"]', '', '', '', 1, 2, '2026-01-05 10:00:00', '2026-01-05 10:00:00');

INSERT INTO `cases` (`id`, `nid`, `cat`, `title`, `mono`, `cover`, `image`, `tag`, `type`, `date`, `summary`, `intro`, `body`, `body_html`, `points`, `seo_title`, `seo_description`, `seo_keywords`, `published`, `featured`, `sort_order`, `created_at`, `updated_at`) VALUES
  ('case-manufacture', 4, 'cat-cases', '制造行业官网改版', 'DEMO', 'cv-1', '', '制造业', '官网改版', '2026-02-01', '为一家制造企业重做官网，把产品参数与询价路径讲清楚。', '原站信息陈旧、移动端体验差，海外询盘转化率低。这次以「工艺能力 + 快速打样」为核心重构整站内容。', '[]', '<p>改版从产品结构入手：把工艺分层拆解，配合参数表、常见问题与在线询价入口，让采购与工程师能在同一页面完成「看懂 — 比对 — 询价」的闭环。</p>', '["移动端优先布局", "参数可筛选对比", "询价表单自动汇总"]', '', '', '', 1, 1, 0, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('case-brand', 5, 'cat-cases', '消费品牌官网', 'DEMO', 'cv-2', '', '品牌', '展示站', '2026-02-02', '为消费品牌做了一套轻量展示站，突出内容与视觉。', '品牌希望官网承担「作品说话」的角色，把内容与视觉放在最显眼的位置。', '[]', '<p>整体用大图沉浸式布局，保证手机端浏览体验，同时保留完整的后台内容管理能力，新品上架只需在后台新增一条内容。</p>', '["大图沉浸式布局", "后台自助上新"]', '', '', '', 1, 0, 1, '2026-01-05 10:00:00', '2026-01-05 10:00:00');

INSERT INTO `products` (`id`, `nid`, `title`, `mono`, `cover`, `image`, `cat`, `cat_label`, `price`, `unit`, `summary`, `intro`, `body`, `body_html`, `points`, `seo_title`, `seo_description`, `seo_keywords`, `published`, `featured`, `sort_order`, `created_at`, `updated_at`) VALUES
  ('product-site', 6, '标准展示站', 'DEMO', 'cv-2', '', 'cat-products', '产品中心', '9800', '元起', '适合中小企业官网，含内容管理与基础 SEO。', '10 页以内，5 个工作日交付。', '[]', '<p>包含首页、内容列表、详情页与联系表单，后台可自助维护内容与栏目。</p>', '["响应式布局", "基础 SEO", "内容自助维护"]', '', '', '', 1, 1, 0, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('product-shop', 7, '电商系统', 'DEMO', 'cv-3', '', 'cat-products', '产品中心', '29800', '元起', '含商品、订单与基础后台的电商系统。', '含支付对接与物流配置。', '[]', '<p>支持多规格商品、购物车、订单管理与对接第三方支付。</p>', '["商品与订单管理", "支付对接", "库存管理"]', '', '', '', 1, 0, 1, '2026-01-05 10:00:00', '2026-01-05 10:00:00');

INSERT INTO `contents` (`id`, `nid`, `type`, `title`, `mono`, `cover`, `image`, `cat`, `cat_label`, `price`, `unit`, `summary`, `intro`, `body`, `body_html`, `points`, `seo_title`, `seo_description`, `seo_keywords`, `published`, `featured`, `sort_order`, `created_at`, `updated_at`) VALUES
  ('service-brand', 8, 'serve', '品牌官网建设', 'DEMO', 'cv-4', '', 'cat-services', '服务项目', '6800', '元起', '从策略到上线的一站式官网服务。', '先梳理定位与信息结构，再做视觉与开发。', '[]', '<p>交付内容包括：站点信息架构、视觉稿、前后端开发、内容迁移与上线培训。</p>', '["信息架构梳理", "视觉设计", "前后端开发"]', '', '', '', 1, 1, 0, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('service-mini', 9, 'serve', '小程序开发', 'DEMO', 'cv-5', '', 'cat-services', '服务项目', '12800', '元起', '微信小程序从设计到上架。', '覆盖会员、订单与消息通知等常见能力。', '[]', '<p>支持小程序商城、内容展示、表单收集与后台数据导出。</p>', '["上架协助", "支付对接", "数据看板"]', '', '', '', 1, 0, 1, '2026-01-05 10:00:00', '2026-01-05 10:00:00');

INSERT INTO `pages` (`id`, `nid`, `cat`, `slug`, `title`, `subtitle`, `summary`, `content`, `image`, `date`, `seo_title`, `seo_description`, `keywords`, `visible`, `sort_order`, `created_at`, `updated_at`) VALUES
  ('page-about', 10, 'cat-about', 'about', '关于我们', 'WZCMS 是什么', '一套用标签驱动的企业内容管理系统。', '<p>WZCMS 把内容管理、模板渲染与 SEO 配置拆成三块：内容在后台维护，版式写在模板里，SEO 按栏目或按单条内容配置。</p><p>它适合中小企业的官网与展示型站点：栏目可以多个共用一个模板，内容模型可以自定义，字段可以按需启用。</p>', '', '2026-01-01', '', '', '', 1, 0, '2026-01-05 10:00:00', '2026-01-05 10:00:00');

INSERT INTO `friend_links` (`id`, `name`, `url`, `descr`, `logo`, `visible`, `sort_order`, `created_at`, `updated_at`) VALUES
  ('link-1', 'WZCMS 文档站', 'https://example.com/docs', '标签与 API 说明', '', 1, 0, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('link-2', '示例合作方', 'https://example.org', '合作伙伴', '', 1, 1, '2026-01-05 10:00:00', '2026-01-05 10:00:00'),
  ('link-3', '示例技术社区', 'https://example.net', '交流与学习', '', 1, 2, '2026-01-05 10:00:00', '2026-01-05 10:00:00');

-- 文章编号发号器：预置 10 行，新增内容从 11 开始
INSERT INTO article_seq (id, created_at) VALUES (1, '2026-01-05 10:00:00'), (2, '2026-01-05 10:00:00'), (3, '2026-01-05 10:00:00'), (4, '2026-01-05 10:00:00'), (5, '2026-01-05 10:00:00'), (6, '2026-01-05 10:00:00'), (7, '2026-01-05 10:00:00'), (8, '2026-01-05 10:00:00'), (9, '2026-01-05 10:00:00'), (10, '2026-01-05 10:00:00');

