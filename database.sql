
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin` (
  `id` tinyint unsigned NOT NULL DEFAULT '1',
  `username` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'admin',
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '管理员',
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` (`id`, `username`, `name`, `password_hash`, `updated_at`) VALUES (1,'admin','管理员','scrypt$16384$cb5f88af4469404a8f4188b2ef675b5b$4572a5d0a384a2103ac649af2e2ea4b8c6f77b261805dd31927087586b186772131226b799d5ef192d280567b3fde30293d57b32b846071aec9c160f2585d0c2','2026-12-09 23:34:12');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `article_seq`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `article_seq` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `article_seq` WRITE;
/*!40000 ALTER TABLE `article_seq` DISABLE KEYS */;
INSERT INTO `article_seq` (`id`, `created_at`) VALUES (1,'2026-12-11 01:29:59'),(2,'2026-12-11 01:29:59'),(3,'2026-12-11 01:30:00'),(4,'2026-12-11 01:30:00'),(5,'2026-12-11 01:30:00'),(6,'2026-12-11 01:30:00'),(7,'2026-12-11 01:30:00'),(8,'2026-12-11 01:30:00'),(9,'2026-12-11 01:30:01'),(10,'2026-12-11 01:30:01'),(11,'2026-12-11 01:30:01'),(12,'2026-12-11 01:30:01'),(13,'2026-12-11 01:30:02'),(14,'2026-12-11 01:30:03'),(15,'2026-12-11 01:30:03'),(16,'2026-12-11 01:30:03'),(17,'2026-12-11 01:30:03'),(18,'2026-12-11 01:30:03'),(19,'2026-12-11 01:30:03'),(20,'2026-12-11 01:30:03'),(21,'2026-12-11 01:30:06'),(22,'2026-12-11 01:30:07'),(23,'2026-12-11 01:30:07'),(24,'2026-12-11 01:30:07'),(25,'2026-12-11 01:40:06'),(26,'2026-12-11 01:50:26'),(27,'2026-12-11 02:03:25'),(28,'2026-12-11 02:54:18'),(29,'2026-12-11 12:03:58'),(30,'2026-12-11 12:04:08'),(31,'2026-12-11 12:05:30'),(32,'2026-12-11 13:01:27'),(33,'2026-12-11 13:55:13');
/*!40000 ALTER TABLE `article_seq` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `captcha`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `captcha` (
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `expires_at` bigint unsigned DEFAULT '0',
  PRIMARY KEY (`token`),
  KEY `idx_captcha_exp` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `captcha` WRITE;
/*!40000 ALTER TABLE `captcha` DISABLE KEYS */;
/*!40000 ALTER TABLE `captcha` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cases` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nid` int unsigned DEFAULT NULL,
  `cat` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mono` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `cover` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT 'cv-1',
  `image` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `tag` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `date` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `summary` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `intro` varchar(1600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `body` json DEFAULT NULL,
  `body_html` mediumtext COLLATE utf8mb4_unicode_ci,
  `points` json DEFAULT NULL,
  `seo_title` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_description` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_keywords` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `tags` json DEFAULT NULL,
  `published` tinyint(1) DEFAULT '1',
  `featured` tinyint(1) DEFAULT '0',
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_nid` (`nid`),
  KEY `idx_cases_order` (`sort_order`),
  KEY `idx_cases_pub` (`published`),
  KEY `idx_cases_cat` (`cat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cases` WRITE;
/*!40000 ALTER TABLE `cases` DISABLE KEYS */;
INSERT INTO `cases` (`id`, `nid`, `cat`, `title`, `mono`, `cover`, `image`, `tag`, `type`, `date`, `summary`, `intro`, `body`, `body_html`, `points`, `seo_title`, `seo_description`, `seo_keywords`, `tags`, `published`, `featured`, `sort_order`, `created_at`, `updated_at`) VALUES ('blindbox',13,'cat-c574c6c1','星宇盲盒系统 — H5 页面与第三方支付对接','H5 / PAY','cv-2','/assets/img/covers/blindbox.jpg','电商','盲盒系统','2024-01-23','全终端自适应的盲盒 H5 商城，完成第三方支付对接，库存、概率、订单三重校验避免超卖。','在盲盒经济的这轮增长中，从品牌商、设计师（IP 生产者）、无人零售设备，到中游代理工厂，再到销售与二手交易环节，都分享到了市场红利。星宇希望快速搭建一套可独立运营的盲盒 H5 商城。','[\"项目核心是「快」与「稳」：一是要在较短时间内完成 H5 商城上线，适配微信内分享与外部浏览器访问；二是要保证支付、发货、库存三者的数据一致，避免超卖与重复支付。\", \"微站基于响应式 H5 方案完成页面搭建，并完成第三方支付接口对接，覆盖下单、支付回调、订单状态同步、退款等完整链路。\"]','','[\"H5 页面全终端自适应，微信内可直接分享\", \"第三方支付接口对接，支持支付回调验签与幂等处理\", \"盲盒概率、库存、订单三重校验，规避超卖\", \"后台可配置商品池、活动时间与限购规则\"]','','','','[\"盲盒电商\", \"H5\", \"支付对接\"]',1,1,1,'2026-12-09 23:34:12','2026-12-11 02:05:02'),('boxu',14,'cat-c574c6c1','博旭机电 — 通风型电缆防火膨胀材料','FIREPROOF','cv-8','/assets/img/covers/boxu.jpg','机电','工业产品','2023-08-31','围绕产品参数、检测认证与施工案例搭建站点，技术资料支持 PDF 下载。','博旭机电专注通风型电缆防火膨胀材料及膨胀阻燃产品，服务电力、轨道交通、数据中心等对防火要求严格的场景。','[\"防火材料属于强合规品类，客户关心的是检测报告、适用标准与施工方式。微站围绕「产品参数 + 检测认证 + 施工案例」三块内容搭建站点。\", \"技术资料支持 PDF 下载，方便设计院与施工方留存归档。\"]','','[\"产品参数表与适用标准说明\", \"检测报告、认证证书在线上传\", \"技术资料 PDF 下载\", \"施工案例与工程实景展示\"]','','','','[\"机电\", \"工业产品\", \"技术资料\"]',1,0,7,'2026-12-09 23:34:12','2026-12-11 02:05:02'),('hemei',15,'cat-c574c6c1','深圳市和美兴业科技 — 专业电路板研发与批量生产','PCB / SMT','cv-4','/assets/img/covers/hemei.jpg','制造业','企业官网','2024-01-23','高精密双面、多层电路板及铝基板制造企业，重构产品结构并新增英文站点承接海外询盘。','深圳市和美兴业科技有限公司成立于 2015 年 3 月，是一家专业电路板研发及批量生产企业，致力于高精密双面、多层电路板及各类铝基板的生产制造，专门为国内外高科技企业、科研单位及电子产品企业服务。','[\"客户原有站点信息陈旧、移动端体验差，且缺乏英文版本，海外询盘转化率低。微站以「工艺能力 + 快速打样」为核心卖点重构了整站内容。\", \"新版站点上线后，页面加载速度与移动端可用性显著改善，海外客户可直接通过英文页面提交打样需求。\"]','','[\"工艺能力矩阵：双面板、多层板、铝基板分类呈现\", \"英文站点独立部署，适配 Google 收录\", \"打样与批量询价双入口设计\", \"图片懒加载与资源压缩，首屏更快\"]','','','','[\"电路板\", \"企业官网\", \"外贸获客\"]',1,0,3,'2026-12-09 23:34:12','2026-12-11 02:05:02'),('jinmi',16,'cat-c574c6c1','广东金密电子有限公司 — PCB / PCBA 全流程制造','PCBA','cv-5','/assets/img/covers/jinmi.jpg','制造业','中英双语','2024-01-23','从 PCB 设计、制板、元器件采购、SMT 贴片到成品组装，六步流程可视化展示。','广东金密电子有限公司专业从事 PCB、PCBA 生产及服务，从 PCB 设计、PCB 制作、元器件采购、SMT 贴片加工到成品组装，提供全流程制造服务。建站需求为中文 / 英文双语官网，并需要官方电子元件展示。','[\"项目需求非常明确：双语、元件库、全流程展示。微站将「设计 — 制板 — 采购 — 贴片 — 组装 — 测试」拆成六个可视化环节，配合元器件分类展示，让客户一眼看懂能力边界。\", \"考虑到后续会有大量元器件与产品更新，后台采用灵活的栏目与字段配置，运营人员无需技术支持即可上架新品。\"]','','[\"中英文双语切换，内容结构完全对齐\", \"元器件分类展示，支持型号检索\", \"六步全流程制造能力可视化\", \"模块化后台，栏目与字段可自由扩展\"]','','','','[\"PCBA\", \"中英双语\", \"元器件展示\"]',1,0,4,'2026-12-09 23:34:12','2026-12-11 02:05:02'),('pcb',17,'cat-c574c6c1','PCB 制造企业官网案例','','cv-1','/assets/img/covers/pcb.jpg','制造业','企业官网','2026-01-01','案例对象为一家 PCB 电路板生产制造企业的官方网站，面向 B 端工业客户，业务聚焦 PCB 电路板定制、打样与批量生产，服务工控、汽车电子、照明、通信设备等行业客户。','PCB 行业属于典型的 B2B 工业领域，采购决策链长、专业度高。客户希望官网承担三件事：把工艺能力讲清楚、把交付能力讲可信、把询价路径做短。','[]','<p>微站从产品结构入手，将单双面板、多层板、铝基板、HDI 等按工艺分层拆解，配合工艺参数表、常见问题与在线询价入口，让采购与工程师在同一页面内完成「看懂 — 比对 — 询价」的闭环。</p>','[\"按板层与工艺划分产品线，支持参数筛选\", \"中英文双语站点，适配海外客户访问\", \"在线询价表单自动汇总板厚、层数、数量等关键字段\", \"移动端优先布局，工程师现场也能快速查阅工艺能力\"]','','','','[\"电路板\", \"企业官网\", \"外贸获客\"]',1,1,0,'2026-12-09 23:34:12','2026-12-11 02:05:02'),('shahua',18,'cat-c574c6c1','天成沙画艺术中心 — 艺术机构品牌官网','SAND ART','cv-6','/assets/img/covers/shahua.jpg','文化','品牌官网','2023-08-31','沉浸式作品集与演出视频展示，课程与演出预约入口，移动端全屏浏览优化。','天成沙画艺术中心是一家专注沙画艺术创作、演出与教学的机构，业务涵盖商业演出、婚礼定制、沙画培训与作品定制。','[\"艺术类机构官网的关键是「作品说话」。微站采用大图沉浸式布局，把演出视频、作品集与课程信息放在最显眼的位置，同时保证手机端的浏览体验。\", \"页面节奏放慢，留白增加，让访客在浏览作品时不被多余信息打扰。\"]','','[\"沉浸式作品集与演出视频展示\", \"课程与演出预约入口\", \"移动端全屏浏览优化\", \"后台可自助更新作品与排期\"]','','','','[\"文化艺术\", \"品牌官网\", \"移动端\"]',1,0,5,'2026-12-09 23:34:12','2026-12-11 02:05:02'),('weibang',19,'cat-c574c6c1','南通为邦电气工程有限公司 — 实体制造企业官网','ELECTRIC','cv-3','/assets/img/covers/weibang.jpg','装备制造','企业官网','2024-01-23','江苏省高新技术企业，产品涵盖预制式远程控制终端电气房、电气房、司机室与控制柜。','南通为邦电气工程有限公司是江苏省高新技术企业，成立于 2011 年，是一家集研发、生产、销售为一体的实体企业，主要从事大型电气装备的研发和制造，包括预制式远程控制终端电气房、电气房、司机室、控制柜等。','[\"大型装备类企业的官网，难点在于「体积感」与「信任感」。设备动辄数米，普通产品图很难表达，客户需要的是整体方案、项目案例与资质背书。\", \"微站将产品按电气房、控制柜、预制舱等模块拆分，配合工程项目案例与资质证书展示，并用图文长页讲述从设计、制造到现场安装的交付流程。\"]','','[\"大型装备产品图集与工程案例栏目\", \"企业资质、专利证书在线展示\", \"交付流程可视化，降低客户沟通成本\", \"后台可自主维护产品与案例内容\"]','','','','[\"电气装备\", \"企业官网\", \"产品展示\"]',1,1,2,'2026-12-09 23:34:12','2026-12-11 02:05:02'),('yizhanbang',20,'cat-c574c6c1','壹站邦 — 腾讯云产品与服务门户','CLOUD','cv-7','/assets/img/covers/yizhanbang.jpg','云服务','企业官网','2023-08-31','以「场景 — 产品 — 价格」三层结构组织内容，接入在线咨询与线索表单缩短转化路径。','壹站邦为客户提供全面的腾讯云产品和服务，业务覆盖云服务器、对象存储、CDN、数据库、企业邮箱与备案服务等。','[\"云服务类站点的信息密度高、产品线多，容易让访客迷失。微站用「场景 — 产品 — 价格」三层结构重新组织内容，访客可以从自己的业务场景出发，快速找到对应产品。\", \"同时接入在线咨询与线索表单，把咨询路径压缩到两步以内。\"]','','[\"按业务场景组织的产品导航\", \"价格对比表与配置推荐\", \"在线咨询与线索表单\", \"备案指引与常见问题支撑\"]','','','','[\"云服务\", \"企业官网\", \"获客\"]',1,0,6,'2026-12-09 23:34:12','2026-12-11 02:05:02');
/*!40000 ALTER TABLE `cases` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `slug` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'news',
  `parent_id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `template` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `list_template` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `detail_template` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `nav_id` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `cover` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT 'cv-1',
  `description` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `custom_title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `custom_desc` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_title` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_description` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_keywords` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `visible` tinyint(1) DEFAULT '1',
  `sort_order` int DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cat_slug` (`slug`),
  KEY `idx_cat_type` (`type`,`sort_order`),
  KEY `idx_cat_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` (`id`, `name`, `slug`, `type`, `parent_id`, `template`, `list_template`, `detail_template`, `nav_id`, `cover`, `description`, `custom_title`, `custom_desc`, `seo_title`, `seo_description`, `seo_keywords`, `visible`, `sort_order`) VALUES ('baike','微站百科','baike','news','','','','','nav-news-sub3','cv-7','','','','','','',1,1),('cat-0ca52bbb','关于微站','c53b5a','page','','about.html','','','nav-about-sub6','cv-1','','','','','','',1,2),('cat-c574c6c1','客户案例','ccde03','case','','','','','nav-cases-sub0','cv-1','客户案例栏目简介','','','','','',1,2),('cjwt','常见问题','cjwt','news','','','','','','cv-6','','','','','','',1,3),('dongtai','微站动态','dongtai','news','','','','','nav-news-sub4','cv-1','','','','','','',1,2),('hangye','行业资讯','hangye','news','','','','','nav-news-sub2','cv-2','','','','','','',1,0),('page-about','关于我们','about','page','','about.html','','','','cv-1','','','','','','',1,0),('page-contact','联系我们','contact','page','','contact.html','','','','cv-1','','','','','','',1,1),('prod-all','全部产品','all','product','','','','','','cv-1','产品总分类','','','','','',1,0),('shop','电商与零售','shop','case','','','','','','cv-2','','','','','','',1,1),('vertical','行业垂直','vertical','case','','','','','','cv-3','','','','','','',1,2);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `content_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `content_types` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `title_label` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `icon` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT 'blocks',
  `cat_id` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `fields` json DEFAULT NULL,
  `sort_order` int DEFAULT '0',
  `visible` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ct_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `content_types` WRITE;
/*!40000 ALTER TABLE `content_types` DISABLE KEYS */;
/*!40000 ALTER TABLE `content_types` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `contents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contents` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nid` int unsigned DEFAULT NULL,
  `type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mono` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `cover` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT 'cv-1',
  `image` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `cat` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `cat_label` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `price` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `summary` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `intro` varchar(1600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `body` json DEFAULT NULL,
  `body_html` mediumtext COLLATE utf8mb4_unicode_ci,
  `points` json DEFAULT NULL,
  `seo_title` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_description` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_keywords` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `published` tinyint(1) DEFAULT '1',
  `featured` tinyint(1) DEFAULT '0',
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_nid` (`nid`),
  KEY `idx_contents_type` (`type`,`sort_order`),
  KEY `idx_contents_pub` (`published`),
  KEY `idx_contents_cat` (`cat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `contents` WRITE;
/*!40000 ALTER TABLE `contents` DISABLE KEYS */;
/*!40000 ALTER TABLE `contents` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `custom_forms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `custom_forms` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `fields` json DEFAULT NULL,
  `notice` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `visible` tinyint(1) DEFAULT '1',
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cf_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `custom_forms` WRITE;
/*!40000 ALTER TABLE `custom_forms` DISABLE KEYS */;
/*!40000 ALTER TABLE `custom_forms` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `friend_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `friend_links` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `url` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `descr` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `logo` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `visible` tinyint(1) DEFAULT '1',
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_link_order` (`sort_order`),
  KEY `idx_link_visible` (`visible`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `friend_links` WRITE;
/*!40000 ALTER TABLE `friend_links` DISABLE KEYS */;
INSERT INTO `friend_links` (`id`, `name`, `url`, `descr`, `logo`, `visible`, `sort_order`, `created_at`, `updated_at`) VALUES ('link-aliyun','阿里云','https://www.aliyun.com','云服务器 · 域名与 CDN','',1,0,'2026-12-10 01:35:29','2026-12-10 01:35:29'),('link-bt','宝塔面板','https://www.bt.cn','服务器运维面板','',1,2,'2026-12-10 01:35:29','2026-12-10 01:35:29'),('link-d6c9bad2','微站云','http://cloud.wzwz.net/','虚拟主机丨企业邮箱','',1,3,'2026-12-10 14:00:08','2026-12-10 14:00:13'),('link-mp','微信公众平台','https://mp.weixin.qq.com','公众号与小程序管理','',1,5,'2026-12-10 01:35:29','2026-12-10 14:00:11'),('link-tencent','腾讯云','https://cloud.tencent.com','云主机 · 对象存储','',1,1,'2026-12-10 01:35:29','2026-12-10 01:35:29'),('link-west','西部数码','https://www.west.cn','域名注册 · 虚拟主机','',1,4,'2026-12-10 01:35:29','2026-12-10 14:00:13');
/*!40000 ALTER TABLE `friend_links` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `inquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inquiries` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `type` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `budget` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `message` varchar(1600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'new',
  `source` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `form_id` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `form_data` json DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_inq_status` (`status`),
  KEY `idx_inq_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `inquiries` WRITE;
/*!40000 ALTER TABLE `inquiries` DISABLE KEYS */;
INSERT INTO `inquiries` (`id`, `name`, `phone`, `type`, `budget`, `message`, `status`, `source`, `form_id`, `form_data`, `created_at`, `updated_at`) VALUES ('inq-24a018d4','李女士','13900002222','电商系统','8000 – 30000 元','现有微商团队 200 人左右，想换成独立部署的分销商城，需要三级分销和佣金提现。','processing','contact.html','',NULL,'2026-12-07 23:34:12',NULL),('inq-3a3b59bd','张经理','13700003333','小程序搭建','1000 – 3000 元','门店想做一个点单小程序，能到店自提，先做一版试试。','done','index.html','',NULL,'2026-11-30 23:34:12',NULL),('inq-c50a6d16','鲁豫','18953233323','公众号运营','1000 – 3000 元','你好','new','/contact.html','',NULL,'2026-12-10 00:17:00',NULL),('inq-edb33ea2','页脚快捷咨询','18953233323','未填写','未填写','来自页脚快捷咨询表单','new','/ecommerce.html (footer)','',NULL,'2026-12-09 23:56:38',NULL),('inq-fdee9103','王先生','13800001111','网站建设','3000 – 8000 元','我们是一家做五金件的工厂，想做一个带产品参数和询价功能的中文官网，参考同行站点改版。','new','contact.html','',NULL,'2026-12-09 20:34:12',NULL);
/*!40000 ALTER TABLE `inquiries` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `ip` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempt_count` int DEFAULT '0',
  `reset_at` int unsigned DEFAULT '0',
  PRIMARY KEY (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `navs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `navs` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `url` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `target` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT '_self',
  `parent_id` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `model` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'link',
  `cat_id` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `is_module` tinyint(1) DEFAULT '0',
  `module_id` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `icon` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `visible` tinyint(1) DEFAULT '1',
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_nav_parent` (`parent_id`,`sort_order`),
  KEY `idx_nav_visible` (`visible`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `navs` WRITE;
/*!40000 ALTER TABLE `navs` DISABLE KEYS */;
INSERT INTO `navs` (`id`, `name`, `url`, `target`, `parent_id`, `model`, `cat_id`, `is_module`, `module_id`, `icon`, `visible`, `sort_order`, `created_at`, `updated_at`) VALUES ('nav-about','关于微站','about.html','_self','','link','',0,'','',1,7,'2026-12-10 17:44:36','2026-12-10 17:44:36'),('nav-about-sub6','关于微站','/c53b5a/','_self','nav-about','page','cat-0ca52bbb',0,'','',1,0,'2026-12-10 17:44:36','2026-12-11 01:29:01'),('nav-about-sub7','联系我们','contact.html','_self','nav-about','link','',0,'','',1,1,'2026-12-10 17:44:37','2026-12-11 01:29:01'),('nav-cases','案例样板','/ccde03/','_self','','link','',0,'','',1,5,'2026-12-10 17:44:36','2026-12-11 02:07:49'),('nav-cases-sub0','客户案例','/ccde03/','_self','','case','cat-c574c6c1',0,'','',1,3,'2026-12-10 17:44:36','2026-12-11 13:19:22'),('nav-cases-sub1','解决方案','solutions.html','_self','nav-cases','link','',0,'','',1,1,'2026-12-10 17:44:36','2026-12-10 17:44:36'),('nav-index','首页','index.html','_self','','link','',0,'','',1,0,'2026-12-10 17:44:35','2026-12-10 22:22:29'),('nav-news','新闻资讯','news.html','_self','','link','',0,'','',1,6,'2026-12-10 17:44:36','2026-12-10 17:44:36'),('nav-news-sub2','行业资讯','/hangye/','_self','nav-news','news','hangye',0,'','',1,0,'2026-12-10 17:44:36','2026-12-11 02:03:40'),('nav-news-sub3','微站百科','/baike/','_self','nav-news','news','baike',0,'','',1,1,'2026-12-10 17:44:36','2026-12-11 01:13:22'),('nav-news-sub4','微站动态','/dongtai/','_self','nav-news','news','dongtai',0,'','',1,2,'2026-12-10 17:44:36','2026-12-11 00:29:51'),('nav-news-sub5','常见问题','news.html?cat=cjwt','_self','nav-news','link','',0,'','',1,4,'2026-12-10 17:44:36','2026-12-11 00:42:17'),('nav-operations','AI 代运营','ai-operations.html','_self','','link','',0,'','',1,3,'2026-12-10 17:44:36','2026-12-10 17:44:36'),('nav-website','网站建设','website.html','_self','','link','',0,'','',1,1,'2026-12-10 17:44:35','2026-12-10 17:44:35'),('nav-website-sub1','WZCMS','wzcms.html','_self','nav-website','link','',0,'','',1,0,'2026-12-10 19:59:32','2026-12-11 01:12:33'),('nav-website-sub2','标签说明','manual.html','_self','nav-website','link','',0,'','',1,1,'2026-12-10 19:59:32','2026-12-10 19:59:32');
/*!40000 ALTER TABLE `navs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `news` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nid` int unsigned DEFAULT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mono` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `image` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `cat` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `cat_label` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `date` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `summary` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_title` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_description` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_keywords` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `intro` varchar(1600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `body` json DEFAULT NULL,
  `body_html` mediumtext COLLATE utf8mb4_unicode_ci,
  `points` json DEFAULT NULL,
  `published` tinyint(1) DEFAULT '1',
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_nid` (`nid`),
  KEY `idx_news_order` (`sort_order`),
  KEY `idx_news_pub` (`published`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `news` WRITE;
/*!40000 ALTER TABLE `news` DISABLE KEYS */;
INSERT INTO `news` (`id`, `nid`, `title`, `mono`, `image`, `cat`, `cat_label`, `date`, `summary`, `seo_title`, `seo_description`, `seo_keywords`, `intro`, `body`, `body_html`, `points`, `published`, `sort_order`, `created_at`, `updated_at`) VALUES ('ai-search',1,'AI 搜索正在改变获客方式，官网内容该怎么写','AI / SEO','/assets/img/covers/ai-search.jpg','hangye','行业资讯','2024-06-18','越来越多人不再翻十条蓝色链接，而是直接问 AI 一句话。这对官网的内容写法意味着什么。','','','','越来越多人不再翻十条蓝色链接，而是直接问 AI 一句话。对企业官网来说，这意味着内容的写法需要变一变。','[\"AI 搜索会摘取页面中结构清晰、信息具体的段落来回答用户问题。含糊的形容词很难被引用，「我们提供优质服务」这类表述几乎不会被选中。\", \"可落地的做法是：把「谁、做什么、怎么做、多久、多少钱、有什么限制」写清楚，用短段落和小标题组织，让机器也让人都能快速找到答案。\"]','','[\"用小标题与短段落组织内容\", \"把参数、周期、价格区间写具体\", \"保留常见问题与对比表格\", \"关键信息不要只放在图片里\"]',1,6,'2026-12-09 23:34:12','2026-12-11 02:52:56'),('com-price',2,'关于 .COM 域名价格调整的通知','.COM','/assets/img/covers/com-price.jpg','dongtai','微站动态','2023-08-24','由于注册局上调成本，对 .COM 域名的新注册、续费与转入价格进行调整。','','','','由于 .COM 注册局上调了成本，经成本核算，我司对 .COM 域名市场售价进行调整。','[\"域名注册与续费价格受上游注册局与汇率影响，会阶段性调整。本次调整覆盖新注册、续费与转入三类业务。\", \"已在到期前完成续费的老客户不受影响；域名转入价格仍按活动价执行，具体以提交订单时页面显示为准。\"]','','[\"调整范围：新注册、续费、转入\", \"已续费订单不受影响\", \"建议提前为重要域名续费多年\", \"可开启自动续费，避免到期被释放\"]',1,11,'2026-12-09 23:34:12','2026-12-09 23:34:12'),('domain-transfer',3,'域名轻松转入，享受品质服务','DNS','/assets/img/covers/domain-transfer.jpg','baike','微站百科','2023-08-10','转入常见卡点有三个：转移锁、WHOIS 信息不匹配、转移密码获取失败。','','','','作为 ICANN 与 CNNIC 双重授权的域名注册服务机构，微站云已为大量客户管理着域名资产，凭借稳定的解析与透明的续费价格赢得信任。','[\"域名转入本身并不复杂，但常见的卡点有三个：原注册商开启转移锁、WHOIS 信息不匹配、以及转移密码获取失败。\", \"建议在到期前至少 15 天开始操作，转移期间解析不受影响，转移成功后会额外延长一年有效期。\"]','','[\"转入前确认域名已解锁并获取转移密码\", \"确认 WHOIS 邮箱可正常收信\", \"转入成功后有效期自动延长一年\", \"转入后支持自由转出，不设附加条件\"]',1,13,'2026-12-09 23:34:12','2026-12-09 23:34:12'),('host-terms',4,'虚拟主机服务条款','TERMS','/assets/img/covers/host-terms.jpg','dongtai','微站动态','2023-12-21','本条款约定服务内容、费用与续费、数据备份责任以及服务中断的处理方式。','','','','本服务条款是青岛微站网络科技有限公司与您就虚拟主机（含独享云虚拟主机）服务相关事项所订立的有效合约。您可通过签字盖章、网络页面点击确认或以其他方式选择接受本条款。','[\"条款主要约定服务内容、双方权利义务、服务费用与续费、数据备份责任、服务中断与赔偿、以及争议解决方式等内容。\", \"建议在开通前重点阅读「用户义务」与「免责条款」两部分：前者涉及网站内容合规与资源使用规范，后者说明了不可抗力与第三方原因导致的服务中断处理方式。\"]','','[\"服务内容与资源规格以订购页面为准\", \"用户需保证网站内容合法合规\", \"建议定期自行备份网站与数据库\", \"到期未续费将暂停服务并保留数据一定期限\"]',1,10,'2026-12-09 23:34:12','2026-12-10 17:11:10'),('icp-guide',5,'ICP 备案流程与常见驳回原因','ICP','/assets/img/covers/icp-guide.jpg','baike','微站百科','2024-04-09','备案流程不复杂，但被驳回往往是因为几个固定的小问题，提前避开能省下两周时间。','','','','国内主机上线前必须完成 ICP 备案。流程不复杂，但被驳回往往是因为几个固定的小问题。','[\"备案由主机服务商初审、通信管理局终审，常见周期为 7—20 个工作日。期间站点可以先在测试环境部署，不影响开发进度。\", \"最常见的驳回原因：主体信息与证件不一致、网站名称含禁用词、网站内容与备案性质不符、负责人照片不合规、域名未实名或实名信息与主体不一致。\"]','','[\"域名需先完成实名认证\", \"主体信息与证件保持一致\", \"网站名称避免「中国」「官方」等词\", \"网站内容与备案主体性质相符\", \"负责人需配合核验与短信确认\"]',1,7,'2026-12-09 23:34:12','2026-12-10 17:18:35'),('invoice',6,'如何开具发票与对公付款','BILL','/assets/img/covers/invoice.jpg','cjwt','常见问题','2023-06-16','支持对公转账与在线支付，订单完成后可申请开具普通发票或专用发票。','','','','微站网络支持对公转账与在线支付，订单完成后可申请开具增值税普通发票或专用发票。','[\"开票需提供企业名称、纳税人识别号、开户行与账号等信息。专用发票需额外提供一般纳税人资格证明。\", \"发票通常在申请后 3—5 个工作日内开具，电子发票会发送至预留邮箱，纸质发票可顺丰到付。\"]','','[\"支持增值税普通发票与专用发票\", \"对公转账需在备注中填写订单号\", \"电子发票发送至预留邮箱\", \"发票信息有误可在当月申请重开\"]',1,17,'2026-12-09 23:34:12','2026-12-09 23:34:12'),('lei-jun',7,'雷军年度演讲：所有人生难题，都将在成长中找到答案','INSIGHT','/assets/img/covers/lei-jun.jpg','hangye','行业资讯','2023-08-15','观众最喜欢听的是故事。从金山到小米，再到造车，他把一次次选择讲成了一条成长曲线。','','','','每年的雷军年度演讲，观众最喜欢听的是故事。从金山到小米，再到造车，他把一次次「不得不做」的选择讲成了一条成长曲线。','[\"演讲中最打动人的部分，往往不是产品参数，而是那些具体的、甚至有些狼狈的时刻：团队解散、项目失败、被质疑、从头再来。\", \"对做企业服务的人来说，这也是一种提醒：客户记住的从来不是你说了多少技术名词，而是你在关键时刻有没有把事情办成。\"]','','[\"成长来自于一次次具体的解决，而不是抽象的口号\", \"产品叙事应当回到真实场景\", \"长期主义需要可验证的阶段性成果\", \"把复杂的事情讲简单，是一种能力\"]',1,12,'2026-12-09 23:34:12','2026-12-09 23:34:12'),('mail-compare',8,'企业邮箱基础版和专业版功能对比','MAIL','/assets/img/covers/mail-compare.jpg','dongtai','微站动态','2024-05-06','基础版可满足日常收发，但在容量、附件大小、网盘与反垃圾能力上与专业版存在差异。','','','','云虚拟主机赠送的基础版企业邮箱功能有一定限制，可补差价升级为专业版企业邮箱，享受无限邮箱空间、使用企业网盘等功能。','[\"很多客户在购买虚拟主机后，会直接使用赠送的基础版企业邮箱。基础版可以满足日常收发需求，但在容量、附件大小、网盘与反垃圾能力上与专业版存在差异。\", \"如果你所在的企业邮件量大、需要长期归档，或者经常需要发送大附件，建议在开通时直接选择专业版；如果只是用于接收通知类邮件，基础版已经足够。\"]','','[\"基础版：满足日常收发，容量与附件规格有限\", \"专业版：更大邮箱空间、企业网盘、更强的反垃圾策略\", \"支持补差价升级，历史邮件可迁移\", \"可绑定自有域名，统一企业形象\"]',1,9,'2026-12-09 23:34:12','2026-12-09 23:34:12'),('mini-program',9,'小程序和公众号，企业应该先做哪个','MINI','/assets/img/covers/mini-program.jpg','cjwt','常见问题','2023-07-12','没有标准答案，但可以先判断：你的客户是「来找你」的，还是「被内容吸引来的」。','','','','这个问题没有标准答案，但如果预算有限，通常建议先判断一件事：你的客户是「来找你」的，还是「被内容吸引来的」。','[\"公众号擅长内容触达与私域沉淀，适合需要持续教育客户、做品牌内容的行业；小程序擅长工具与交易，适合有明确下单、预约、会员场景的业务。\", \"两者并非互斥。常见路径是：用公众号做内容与通知，用小程序做交易与服务，二者通过菜单与消息互相导流。\"]','','[\"内容型获客优先公众号\", \"交易与预约场景优先小程序\", \"两者可共用同一套会员与订单体系\", \"先跑通一个渠道，再考虑扩展\"]',1,15,'2026-12-09 23:34:12','2026-12-09 23:34:12'),('seo-basic',10,'新站上线后，多久能被搜索引擎收录','SEO','/assets/img/covers/seo-basic.jpg','cjwt','常见问题','2023-06-30','正常情况 1—4 周会出现首批收录，取决于域名历史、内容质量与站点结构。','','','','正常情况下，站点完成备案并提交收录后，1—4 周内会出现首批收录。具体时间取决于域名历史、内容质量与站点结构。','[\"想要更快收录，建议先把基础工作做扎实：提交 sitemap、配置 robots.txt、确保页面可被正常抓取、避免大量重复内容。\", \"内容层面，围绕真实业务关键词组织页面，比堆砌关键词更有效。\"]','','[\"完成备案并提交站点地图\", \"保持页面结构清晰、层级合理\", \"持续更新原创内容\", \"避免采集与大量重复页面\"]',1,16,'2026-12-09 23:34:12','2026-12-09 23:34:12'),('ssl-guide',11,'网站为什么要尽早启用 HTTPS','HTTPS','/assets/img/covers/ssl-guide.jpg','baike','微站百科','2023-07-28','主流浏览器已把 HTTP 站点标记为不安全，证书已经不是可选项。','','','','主流浏览器已把 HTTP 站点标记为「不安全」，搜索引擎也明确将 HTTPS 作为排名因素之一。对中小企业官网而言，证书已经不是可选项。','[\"启用 HTTPS 后，浏览器与服务器之间的数据传输会被加密，表单提交、登录、支付等环节的用户信息不再明文传输。\", \"部署时需要注意：证书与域名必须匹配、站点内所有资源应改为 https 引用，否则会出现「混合内容」警告。\"]','','[\"消除浏览器「不安全」提示\", \"保护表单与登录信息传输\", \"有利于搜索引擎收录与排名\", \"证书到期需及时续期，避免访问报错\"]',1,14,'2026-12-09 23:34:12','2026-12-09 23:34:12'),('trend-2024',12,'2024 年中小企业建站趋势：从「有网站」到「有转化」','TREND','/assets/img/covers/trend-2024.jpg','hangye','行业资讯','2024-03-12','预算没有变多，但要求更具体了：打开要快、手机好读、表单能收到、内容能自己改。','','','','几年前企业建站的关键词是「有没有」，现在更多客户问的是「能不能带来询盘」。','[\"预算没有变多，但要求更具体了：页面打开要快、手机上要好读、表单要能收到、内容要能自己改。\", \"这也意味着建站不再是「做几张图」，而是要先把业务讲清楚 —— 谁在买、买之前会问什么、页面怎么回答这些问题。\"]','','[\"移动端优先，加载速度优先\", \"把询盘路径缩短到两步以内\", \"内容可自主维护，减少依赖\", \"用数据看页面，而不是凭感觉改版\"]',1,8,'2026-12-09 23:34:12','2026-12-09 23:34:12');
/*!40000 ALTER TABLE `news` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pages` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nid` int unsigned DEFAULT NULL,
  `cat` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `slug` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `subtitle` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `summary` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `content` mediumtext COLLATE utf8mb4_unicode_ci,
  `image` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `date` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_title` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_description` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `keywords` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `visible` tinyint(1) DEFAULT '1',
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_page_cat` (`cat`),
  UNIQUE KEY `uk_nid` (`nid`),
  KEY `idx_page_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` (`id`, `nid`, `cat`, `slug`, `title`, `subtitle`, `summary`, `content`, `image`, `date`, `seo_title`, `seo_description`, `keywords`, `visible`, `sort_order`, `created_at`, `updated_at`) VALUES ('pg-about',22,'page-about','about','关于我们','','','<p>青岛微站网络科技有限公司专注于网站建设、电商系统、小程序开发与网络营销，服务范围覆盖青岛及全国中小企业。</p><p>我们坚持透明报价、不玩隐形消费，把每一个项目当成长期合作的起点。</p>','','2026-12-10','','','',1,0,'2026-12-11 00:20:38','2026-12-11 00:20:38'),('pg-contact',23,'page-contact','contact','联系我们','','','<p>电话：189 5323 3323（工作日 9:00 – 18:00）</p><p>邮箱：wz@wzwz.net</p><p>地址：山东省青岛市平度市南村镇印象胶东</p>','','2026-12-10','','','',1,1,'2026-12-11 00:20:38','2026-12-11 00:20:38'),('pg-ee938da1',24,'cat-0ca52bbb','c53b5a','关于微站','','','','','2026-12-11','','','',1,2,'2026-12-11 00:31:13','2026-12-11 00:31:13');
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pages_archived`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pages_archived` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `summary` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `content` mediumtext COLLATE utf8mb4_unicode_ci,
  `image` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_title` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_description` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `keywords` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `template` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `visible` tinyint(1) DEFAULT '1',
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_page_slug` (`slug`),
  KEY `idx_page_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pages_archived` WRITE;
/*!40000 ALTER TABLE `pages_archived` DISABLE KEYS */;
INSERT INTO `pages_archived` (`id`, `slug`, `title`, `summary`, `content`, `image`, `seo_title`, `seo_description`, `keywords`, `template`, `visible`, `sort_order`, `created_at`, `updated_at`) VALUES ('page-about','about','关于我们','这里是公司简介，后台「单页管理」可直接修改。','<p>青岛微站网络科技有限公司专注于网站建设、电商系统、小程序开发与网络营销，服务范围覆盖青岛及全国中小企业。</p><p>我们坚持透明报价、不玩隐形消费，把每一个项目当成长期合作的起点。</p><h3>我们能做什么</h3><ul><li>企业官网与品牌站建设</li><li>商城系统与小程序开发</li><li>网站代运营与内容更新</li><li>AI 落地与自动化工具</li></ul>','','关于我们','关于我们 - 公司简介','','',1,0,'2026-12-10 17:44:37','2026-12-10 17:44:37'),('page-contact','contact','联系我们','联系方式、地址、工作时间。','<p>电话：189 5323 3323（工作日 9:00 – 18:00）</p><p>邮箱：wz@wzwz.net</p><p>地址：山东省青岛市平度市南村镇印象胶东</p>','','联系我们','联系我们 - 电话与地址','','',1,1,'2026-12-10 17:44:37','2026-12-10 17:44:37');
/*!40000 ALTER TABLE `pages_archived` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nid` int unsigned DEFAULT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mono` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `cover` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT 'cv-1',
  `image` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `cat` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `cat_label` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `price` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `summary` varchar(400) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `intro` varchar(1600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `body` json DEFAULT NULL,
  `body_html` mediumtext COLLATE utf8mb4_unicode_ci,
  `points` json DEFAULT NULL,
  `seo_title` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_description` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_keywords` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `published` tinyint(1) DEFAULT '1',
  `featured` tinyint(1) DEFAULT '0',
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_nid` (`nid`),
  KEY `idx_products_order` (`sort_order`),
  KEY `idx_products_pub` (`published`),
  KEY `idx_products_cat` (`cat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `rate_limits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rate_limits` (
  `bucket` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hits` int DEFAULT '0',
  `reset_at` bigint unsigned DEFAULT '0',
  PRIMARY KEY (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `rate_limits` WRITE;
/*!40000 ALTER TABLE `rate_limits` DISABLE KEYS */;
INSERT INTO `rate_limits` (`bucket`, `hits`, `reset_at`) VALUES ('inq:127.0.0.1',1,1796913534);
/*!40000 ALTER TABLE `rate_limits` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `token` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `expires_at` int unsigned DEFAULT '0',
  PRIMARY KEY (`token`),
  KEY `idx_sess_exp` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` (`token`, `username`, `expires_at`) VALUES ('8087a0f22e4548ca22c4ccb67b86670fb95d0e1ca1cca28d','admin',1796990119);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` tinyint unsigned NOT NULL DEFAULT '1',
  `site_name` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `company` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `slogan` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `phone_display` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `address` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `icp` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `copyright` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `hours` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `wechat` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `wechat_qr` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `official_qr` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `custom_tags` json DEFAULT NULL,
  `logo` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `template` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_title` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `seo_description` varchar(600) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `keywords` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `mail` json DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` (`id`, `site_name`, `company`, `slogan`, `phone`, `phone_display`, `email`, `address`, `icp`, `copyright`, `hours`, `wechat`, `wechat_qr`, `official_qr`, `custom_tags`, `logo`, `template`, `seo_title`, `seo_description`, `keywords`, `mail`) VALUES (1,'微站网络','青岛微站网络科技有限公司','WEIZHAN NETWORK','18953233323','189 5323 3323','wz@wzwz.net','山东省青岛市平度市南村镇印象胶东','鲁ICP备2021040850号','© {year} {company} 版权所有','工作日 9:00 – 18:00 在线','18953233323','','',NULL,'/uploads/2026/12/img-77d102dc.jpg','wzgw','青岛微站网络科技有限公司 — 网站建设 / 小程序开发 / 电商系统 / 软件定制','青岛微站网络科技有限公司，专注网站建设、电商系统、小程序开发、公众号运营与软件定制。透明报价、无隐形消费，为青岛及全国企业提供高品质的互联网解决方案。','建站,小程序,电商系统','{\"to\": \"\", \"from\": \"微站官网通知\", \"host\": \"\", \"pass\": \"bmoesczorszobhga\", \"port\": 465, \"user\": \"\", \"secure\": \"ssl\", \"enabled\": false, \"onNewOnly\": true}');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

