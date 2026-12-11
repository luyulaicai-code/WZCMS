-- WZCMS MySQL 表结构
-- 字符集 utf8mb4，兼容原 db.json 的所有字段（数组字段用 JSON 列）

CREATE TABLE IF NOT EXISTS admin (
  id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
  username VARCHAR(40) NOT NULL DEFAULT 'admin',
  name VARCHAR(60) NOT NULL DEFAULT '管理员',
  password_hash VARCHAR(255) NOT NULL,
  updated_at DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
  site_name VARCHAR(60) DEFAULT '',
  company VARCHAR(120) DEFAULT '',
  slogan VARCHAR(120) DEFAULT '',
  phone VARCHAR(30) DEFAULT '',
  phone_display VARCHAR(40) DEFAULT '',
  email VARCHAR(120) DEFAULT '',
  address VARCHAR(200) DEFAULT '',
  icp VARCHAR(100) DEFAULT '',
  copyright VARCHAR(200) DEFAULT '',
  hours VARCHAR(100) DEFAULT '',
  wechat VARCHAR(80) DEFAULT '',
  wechat_qr VARCHAR(300) DEFAULT '',
  official_qr VARCHAR(300) DEFAULT '',
  custom_tags JSON DEFAULT NULL,
  logo VARCHAR(300) DEFAULT '',
  template VARCHAR(60) DEFAULT '',
  seo_title VARCHAR(300) DEFAULT '',
  seo_description VARCHAR(600) DEFAULT '',
  keywords VARCHAR(300) DEFAULT '',
  mail JSON DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cases (
  id VARCHAR(60) PRIMARY KEY,
  nid INT UNSIGNED NULL,
  cat VARCHAR(60) NOT NULL DEFAULT '',
  title VARCHAR(200) NOT NULL DEFAULT '',
  mono VARCHAR(40) DEFAULT '',
  cover VARCHAR(40) DEFAULT 'cv-1',
  image VARCHAR(300) DEFAULT '',
  tag VARCHAR(40) DEFAULT '',
  type VARCHAR(40) DEFAULT '',
  date VARCHAR(20) DEFAULT '',
  summary VARCHAR(400) DEFAULT '',
  intro VARCHAR(1600) DEFAULT '',
  body JSON DEFAULT NULL,
  body_html MEDIUMTEXT,
  points JSON DEFAULT NULL,
  tags JSON DEFAULT NULL,
  seo_title VARCHAR(300) DEFAULT '',
  seo_description VARCHAR(600) DEFAULT '',
  seo_keywords VARCHAR(300) DEFAULT '',
  published TINYINT(1) DEFAULT 1,
  featured TINYINT(1) DEFAULT 0,
  sort_order INT DEFAULT 0,
  created_at DATETIME DEFAULT NULL,
  updated_at DATETIME DEFAULT NULL,
  UNIQUE KEY uk_nid (nid),
  KEY idx_cases_order (sort_order),
  KEY idx_cases_pub (published),
  KEY idx_cases_cat (cat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news (
  id VARCHAR(60) PRIMARY KEY,
  nid INT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL DEFAULT '',
  mono VARCHAR(40) DEFAULT '',
  image VARCHAR(300) DEFAULT '',
  cat VARCHAR(60) DEFAULT '',
  cat_label VARCHAR(60) DEFAULT '',
  date VARCHAR(20) DEFAULT '',
  summary VARCHAR(400) DEFAULT '',
  intro VARCHAR(1600) DEFAULT '',
  body JSON DEFAULT NULL,
  body_html MEDIUMTEXT,
  points JSON DEFAULT NULL,
  seo_title VARCHAR(300) DEFAULT '',
  seo_description VARCHAR(600) DEFAULT '',
  seo_keywords VARCHAR(300) DEFAULT '',
  published TINYINT(1) DEFAULT 1,
  sort_order INT DEFAULT 0,
  created_at DATETIME DEFAULT NULL,
  updated_at DATETIME DEFAULT NULL,
  UNIQUE KEY uk_nid (nid),
  KEY idx_news_order (sort_order),
  KEY idx_news_pub (published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inquiries (
  id VARCHAR(60) PRIMARY KEY,
  name VARCHAR(80) DEFAULT '',
  phone VARCHAR(30) DEFAULT '',
  type VARCHAR(60) DEFAULT '',
  budget VARCHAR(60) DEFAULT '',
  message VARCHAR(1600) DEFAULT '',
  status VARCHAR(20) DEFAULT 'new',
  source VARCHAR(120) DEFAULT '',
  form_id VARCHAR(60) DEFAULT '',
  form_data JSON DEFAULT NULL,
  created_at DATETIME DEFAULT NULL,
  updated_at DATETIME DEFAULT NULL,
  KEY idx_inq_status (status),
  KEY idx_inq_created (created_at),
  KEY idx_inq_form (form_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id VARCHAR(60) PRIMARY KEY,
  name VARCHAR(60) DEFAULT '',
  slug VARCHAR(60) DEFAULT '',
  type VARCHAR(20) DEFAULT 'news',
  parent_id VARCHAR(60) DEFAULT '',
  template VARCHAR(80) DEFAULT '',
  list_template VARCHAR(80) DEFAULT '',
  detail_template VARCHAR(80) DEFAULT '',
  nav_id VARCHAR(60) DEFAULT '',
  cover VARCHAR(40) DEFAULT 'cv-1',
  description VARCHAR(200) DEFAULT '',
  custom_title VARCHAR(200) DEFAULT '',
  custom_desc VARCHAR(600) DEFAULT '',
  seo_title VARCHAR(300) DEFAULT '',
  seo_description VARCHAR(600) DEFAULT '',
  seo_keywords VARCHAR(300) DEFAULT '',
  visible TINYINT(1) DEFAULT 1,
  sort_order INT DEFAULT 0,
  UNIQUE KEY uk_cat_slug (slug),
  KEY idx_cat_type (type, sort_order),
  KEY idx_cat_parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 专题内容（内容模型 = page：一个栏目对应一篇文章，如关于我们、联系我们）
CREATE TABLE IF NOT EXISTS pages (
  id VARCHAR(60) PRIMARY KEY,
  nid INT UNSIGNED NULL,
  cat VARCHAR(60) NOT NULL DEFAULT '',
  slug VARCHAR(60) NOT NULL DEFAULT '',
  title VARCHAR(200) NOT NULL DEFAULT '',
  subtitle VARCHAR(200) DEFAULT '',
  summary VARCHAR(400) DEFAULT '',
  content MEDIUMTEXT,
  image VARCHAR(300) DEFAULT '',
  date VARCHAR(20) DEFAULT '',
  seo_title VARCHAR(300) DEFAULT '',
  seo_description VARCHAR(600) DEFAULT '',
  keywords VARCHAR(300) DEFAULT '',
  visible TINYINT(1) DEFAULT 1,
  sort_order INT DEFAULT 0,
  created_at DATETIME DEFAULT NULL,
  updated_at DATETIME DEFAULT NULL,
  UNIQUE KEY uk_page_cat (cat),
  UNIQUE KEY uk_nid (nid),
  KEY idx_page_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 友情链接（首页「友情链接」栏，后台可增删改与排序）
CREATE TABLE IF NOT EXISTS friend_links (
  id VARCHAR(60) PRIMARY KEY,
  name VARCHAR(80) NOT NULL DEFAULT '',
  url VARCHAR(300) NOT NULL DEFAULT '',
  descr VARCHAR(200) DEFAULT '',
  logo VARCHAR(300) DEFAULT '',
  visible TINYINT(1) DEFAULT 1,
  sort_order INT DEFAULT 0,
  created_at DATETIME DEFAULT NULL,
  updated_at DATETIME DEFAULT NULL,
  KEY idx_link_order (sort_order),
  KEY idx_link_visible (visible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 会话表（替代 Node 版的内存会话，PHP 请求间不共享内存）
CREATE TABLE IF NOT EXISTS sessions (
  token VARCHAR(80) PRIMARY KEY,
  username VARCHAR(60) DEFAULT '',
  expires_at INT UNSIGNED DEFAULT 0,
  KEY idx_sess_exp (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 登录失败限流（替代 Node 版内存 Map）
CREATE TABLE IF NOT EXISTS login_attempts (
  ip VARCHAR(64) PRIMARY KEY,
  attempt_count INT DEFAULT 0,
  reset_at INT UNSIGNED DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 通用访问限流（登录、询盘提交等），bucket 形如 login:1.2.3.4 / inq:1.2.3.4
CREATE TABLE IF NOT EXISTS rate_limits (
  bucket VARCHAR(80) PRIMARY KEY,
  hits INT DEFAULT 0,
  reset_at BIGINT UNSIGNED DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 登录图片验证码（token 一次一用，过期自动清理）
CREATE TABLE IF NOT EXISTS captcha (
  token VARCHAR(64) PRIMARY KEY,
  code VARCHAR(16) NOT NULL DEFAULT '',
  expires_at BIGINT UNSIGNED DEFAULT 0,
  KEY idx_captcha_exp (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================================================================
--  wzCMS 标准 CMS 扩展（导航 / 单页）
-- ==================================================================

-- 站点导航（后台「栏目与导航」维护，前台用 {wzcms:nav} 输出）
-- cat_id / is_module / module_id 让导航项可以同时是内容栏目，并生成后台管理入口
CREATE TABLE IF NOT EXISTS navs (
  id VARCHAR(60) PRIMARY KEY,
  name VARCHAR(60) NOT NULL DEFAULT '',
  url VARCHAR(300) NOT NULL DEFAULT '',
  target VARCHAR(10) DEFAULT '_self',
  parent_id VARCHAR(60) DEFAULT '',
  model VARCHAR(60) DEFAULT 'link',
  cat_id VARCHAR(60) DEFAULT '',
  is_module TINYINT(1) DEFAULT 0,
  module_id VARCHAR(60) DEFAULT '',
  icon VARCHAR(60) DEFAULT '',
  visible TINYINT(1) DEFAULT 1,
  sort_order INT DEFAULT 0,
  created_at DATETIME DEFAULT NULL,
  updated_at DATETIME DEFAULT NULL,
  KEY idx_nav_parent (parent_id, sort_order),
  KEY idx_nav_visible (visible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 产品（产品展示 / 维护，分类复用 categories 表 type=product）
CREATE TABLE IF NOT EXISTS products (
  id VARCHAR(60) PRIMARY KEY,
  nid INT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL DEFAULT '',
  mono VARCHAR(40) DEFAULT '',
  cover VARCHAR(40) DEFAULT 'cv-1',
  image VARCHAR(300) DEFAULT '',
  cat VARCHAR(60) DEFAULT '',
  cat_label VARCHAR(60) DEFAULT '',
  price VARCHAR(40) DEFAULT '',
  unit VARCHAR(20) DEFAULT '',
  summary VARCHAR(400) DEFAULT '',
  intro VARCHAR(1600) DEFAULT '',
  body JSON DEFAULT NULL,
  body_html MEDIUMTEXT,
  points JSON DEFAULT NULL,
  seo_title VARCHAR(300) DEFAULT '',
  seo_description VARCHAR(600) DEFAULT '',
  seo_keywords VARCHAR(300) DEFAULT '',
  published TINYINT(1) DEFAULT 1,
  featured TINYINT(1) DEFAULT 0,
  sort_order INT DEFAULT 0,
  created_at DATETIME DEFAULT NULL,
  updated_at DATETIME DEFAULT NULL,
  UNIQUE KEY uk_nid (nid),
  KEY idx_products_order (sort_order),
  KEY idx_products_pub (published),
  KEY idx_products_cat (cat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================================================================
--  wzCMS 自定义内容类型 + 自定义表单
-- ==================================================================

-- 自定义内容类型：用户在「栏目管理」新建栏目时勾选「同时创建内容管理入口」，
-- 由本表登记入口名称、图标与字段配置，后台侧边栏据此动态渲染入口。
CREATE TABLE IF NOT EXISTS content_types (
  id VARCHAR(60) PRIMARY KEY,
  name VARCHAR(60) NOT NULL DEFAULT '',
  title_label VARCHAR(40) DEFAULT '',
  icon VARCHAR(40) DEFAULT 'blocks',
  cat_id VARCHAR(60) DEFAULT '',
  fields JSON DEFAULT NULL,
  sort_order INT DEFAULT 0,
  visible TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT NULL,
  updated_at DATETIME DEFAULT NULL,
  KEY idx_ct_order (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 自定义内容类型的数据表：所有自定义模块的内容统一存这里，用 type 区分
CREATE TABLE IF NOT EXISTS contents (
  id VARCHAR(60) PRIMARY KEY,
  nid INT UNSIGNED NULL,
  type VARCHAR(60) NOT NULL DEFAULT '',
  title VARCHAR(200) NOT NULL DEFAULT '',
  mono VARCHAR(40) DEFAULT '',
  cover VARCHAR(40) DEFAULT 'cv-1',
  image VARCHAR(300) DEFAULT '',
  cat VARCHAR(60) DEFAULT '',
  cat_label VARCHAR(60) DEFAULT '',
  price VARCHAR(40) DEFAULT '',
  unit VARCHAR(20) DEFAULT '',
  summary VARCHAR(400) DEFAULT '',
  intro VARCHAR(1600) DEFAULT '',
  body JSON DEFAULT NULL,
  body_html MEDIUMTEXT,
  points JSON DEFAULT NULL,
  seo_title VARCHAR(300) DEFAULT '',
  seo_description VARCHAR(600) DEFAULT '',
  seo_keywords VARCHAR(300) DEFAULT '',
  published TINYINT(1) DEFAULT 1,
  featured TINYINT(1) DEFAULT 0,
  sort_order INT DEFAULT 0,
  created_at DATETIME DEFAULT NULL,
  updated_at DATETIME DEFAULT NULL,
  UNIQUE KEY uk_nid (nid),
  KEY idx_contents_type (type, sort_order),
  KEY idx_contents_pub (published),
  KEY idx_contents_cat (cat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 自定义表单：后台可视化搭建，前台 {wzcms:form id="..."} 输出并收集
CREATE TABLE IF NOT EXISTS custom_forms (
  id VARCHAR(60) PRIMARY KEY,
  name VARCHAR(80) NOT NULL DEFAULT '',
  fields JSON DEFAULT NULL,
  notice VARCHAR(300) DEFAULT '',
  visible TINYINT(1) DEFAULT 1,
  sort_order INT DEFAULT 0,
  created_at DATETIME DEFAULT NULL,
  updated_at DATETIME DEFAULT NULL,
  KEY idx_cf_order (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 文章编号发号器：每条内容（资讯/案例/产品/自定义/专题）从中取一个全局唯一数字编号
-- 前台地址 /{栏目标识}/{编号}；编号不复用，删除后作废
CREATE TABLE IF NOT EXISTS article_seq (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  created_at DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
