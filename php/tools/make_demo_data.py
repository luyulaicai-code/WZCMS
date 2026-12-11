#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""生成 php/sql/demo_data.sql（WZCMS Demo 示例数据）"""
import json, os

def q(v):
    if v is None:
        return 'NULL'
    if isinstance(v, bool):
        return '1' if v else '0'
    if isinstance(v, (int, float)):
        return str(v)
    if isinstance(v, (list, dict)):
        return "'" + json.dumps(v, ensure_ascii=False).replace("'", "''") + "'"
    return "'" + str(v).replace('\\', '\\\\').replace("'", "''") + "'"

NOW = '2026-01-05 10:00:00'
HASH = '$2y$10$7UhuG1GrdF8oNJuHRBPpHebJJZwNMTBzPw6eFMk.uS5x9ZQ/K.VCK'
out = [
    "-- WZCMS Demo · 示例数据",
    "-- 默认后台账号：admin（初始口令不随仓库提供，导入后用 php/tools/set_admin_password.php 设置）",
    "-- 导入方式：mysql -u 用户名 -p 数据库名 < php/sql/demo_data.sql",
    "",
]

def ins(table, cols, rows):
    out.append("INSERT INTO `%s` (%s) VALUES" % (table, ', '.join('`' + c + '`' for c in cols)))
    out.append(',\n'.join('  (' + ', '.join(q(r.get(c)) for c in cols) + ')' for r in rows) + ';')
    out.append("")

ins('admin', ['id', 'username', 'name', 'password_hash', 'updated_at'],
    [dict(id=1, username='admin', name='演示管理员', password_hash=HASH, updated_at=NOW)])

ins('settings',
    ['id', 'site_name', 'company', 'slogan', 'phone', 'phone_display', 'email', 'address', 'icp',
     'copyright', 'hours', 'wechat', 'wechat_qr', 'official_qr', 'custom_tags', 'logo', 'template',
     'seo_title', 'seo_description', 'keywords', 'mail'],
    [dict(id=1, site_name='WZCMS Demo', company='示例科技有限公司',
          slogan='后台存内容，模板写标签，前台自动显示',
          phone='400-000-1234', phone_display='400-000-1234', email='hello@example.com',
          address='示例市示例区示例路 88 号', icp='京ICP备00000000号',
          copyright='© {year} 示例科技有限公司 · Powered by WZCMS',
          hours='周一至周五 9:00 – 18:00', wechat='demo-wx', wechat_qr='', official_qr='',
          custom_tags=None, logo='/assets/img/logo.svg', template='demo',
          seo_title='WZCMS Demo — 轻量的企业内容管理系统',
          seo_description='WZCMS 是一套用模板标签驱动的企业内容管理系统：后台管理栏目与内容，模板里写标签，前台自动渲染。',
          keywords='WZCMS,内容管理系统,模板标签,企业官网', mail=None)])

ins('content_types', ['id', 'name', 'title_label', 'icon', 'cat_id', 'fields', 'sort_order', 'visible', 'created_at', 'updated_at'],
    [dict(id='serve', name='服务项目', title_label='服务', icon='products', cat_id='cat-services',
          fields=['summary', 'intro', 'body', 'points', 'image'], sort_order=5, visible=1,
          created_at=NOW, updated_at=NOW)])

cats = [
    dict(id='cat-news', name='资讯中心', slug='news', type='news', cover='cv-1', order=0,
         description='产品动态、行业观察与使用贴士。'),
    dict(id='cat-products', name='产品中心', slug='products', type='product', cover='cv-2', order=1,
         description='示例产品与套餐说明。'),
    dict(id='cat-cases', name='客户案例', slug='cases', type='case', cover='cv-3', order=2,
         description='示例项目的做法与成果记录。'),
    dict(id='cat-services', name='服务项目', slug='services', type='serve', cover='cv-4', order=3,
         description='自定义内容模型的服务条目。'),
    dict(id='cat-about', name='关于我们', slug='about', type='page', cover='cv-5', order=4,
         description='专题栏目，对应一篇可独立编辑的内容。'),
]
ins('categories',
    ['id', 'name', 'slug', 'type', 'parent_id', 'template', 'list_template', 'detail_template',
     'nav_id', 'cover', 'description', 'custom_title', 'custom_desc', 'seo_title', 'seo_description',
     'seo_keywords', 'visible', 'sort_order'],
    [dict(c, parent_id='', template='about.html' if c['type'] == 'page' else '', list_template='',
          detail_template='', nav_id=c['id'], custom_title='', custom_desc='', seo_title='',
          seo_description='', seo_keywords='', visible=1, sort_order=c['order']) for c in cats])

navs = [
    dict(id='nav-home', name='首页', url='/index.html', model='link', cat_id='', order=0),
    dict(id='nav-news', name='资讯中心', url='', model='news', cat_id='cat-news', order=1),
    dict(id='nav-products', name='产品中心', url='', model='product', cat_id='cat-products', order=2),
    dict(id='nav-cases', name='客户案例', url='', model='case', cat_id='cat-cases', order=3),
    dict(id='nav-services', name='服务项目', url='', model='serve', cat_id='cat-services', order=4),
    dict(id='nav-about', name='关于我们', url='', model='page', cat_id='cat-about', order=5),
    dict(id='nav-contact', name='联系我们', url='/contact.html', model='link', cat_id='', order=6),
]
ins('navs',
    ['id', 'name', 'url', 'target', 'parent_id', 'model', 'cat_id', 'is_module', 'module_id',
     'icon', 'visible', 'sort_order', 'created_at', 'updated_at'],
    [dict(n, target='_self', parent_id='', is_module=1 if n['model'] == 'serve' else 0,
          module_id='serve' if n['model'] == 'serve' else '', icon='', visible=1,
          sort_order=n['order'], created_at=NOW, updated_at=NOW) for n in navs])

news = [
    dict(id='news-welcome', nid=1, title='欢迎使用 WZCMS Demo', mono='DEMO', cat='cat-news',
         cat_label='资讯中心', date='2026-01-01', featured=0, sort_order=0,
         summary='这是一套可以直接跑起来的内容管理系统演示站。',
         intro='把内容放进后台，把版式写进模板，前台访问时自动渲染，不用手工维护重复的 HTML。',
         body_html='<p>WZCMS 把「内容」和「版式」彻底分开：栏目、内容、专题、导航都在后台管理，前台模板只用标签取值。</p><p>你可以先在后台改几条内容，看看前台怎么变；再打开模板文件看看标签是怎么写的。</p>',
         points=['标签驱动，模板不改内容', '栏目可多模型复用', '支持栏目级 SEO']),
    dict(id='news-tags', nid=2, title='常用标签速记', mono='DEMO', cat='cat-news',
         cat_label='资讯中心', date='2026-01-02', featured=0, sort_order=1,
         summary='最常用的几组标签，记住就能自己改版式。',
         intro='列表用 list，详情用 detail，站点信息用单标签，栏目用 catlist。',
         body_html='<p>内容列表：<code>{wzcms:list type=news num=6}</code>，循环里用 <code>[list:title]</code> 取字段。</p><p>详情页：<code>{wzcms:detail}</code>，字段前缀换成 <code>detail</code>。</p><p>当前栏目信息：<code>{wzcms:cat_name}</code> 或 <code>[curcat:url]</code>。</p>',
         points=['list 标签', 'detail 标签', 'curcat 字段']),
    dict(id='news-seo', nid=3, title='每个栏目都能单独配 SEO', mono='DEMO', cat='cat-news',
         cat_label='资讯中心', date='2026-01-03', featured=0, sort_order=2,
         summary='栏目 SEO、栏目文案、内容 SEO 是三套独立的东西。',
         intro='三套各管一段：页头、正文、详情页。',
         body_html='<p>「栏目 SEO」只影响页头的 title 与 description；「栏目文案」是给模板正文用的自定义标题与描述；每条内容还有自己的「高级管理」SEO。三者互不干扰。</p>',
         points=['栏目 SEO 与内容 SEO 分开', '自定义文案不影响页头']),
]
ins('news',
    ['id', 'nid', 'title', 'mono', 'image', 'cat', 'cat_label', 'date', 'summary', 'intro',
     'body', 'body_html', 'points', 'seo_title', 'seo_description', 'seo_keywords', 'published',
     'sort_order', 'created_at', 'updated_at'],
    [dict(n, image='', body='[]', seo_title='', seo_description='', seo_keywords='', published=1,
          created_at=NOW, updated_at=NOW) for n in news])

cases = [
    dict(id='case-manufacture', nid=4, title='制造行业官网改版', mono='DEMO', cover='cv-1',
         cat='cat-cases', cat_label='客户案例', tag='制造业', type='官网改版', date='2026-02-01',
         featured=1, sort_order=0,
         summary='为一家制造企业重做官网，把产品参数与询价路径讲清楚。',
         intro='原站信息陈旧、移动端体验差，海外询盘转化率低。这次以「工艺能力 + 快速打样」为核心重构整站内容。',
         body_html='<p>改版从产品结构入手：把工艺分层拆解，配合参数表、常见问题与在线询价入口，让采购与工程师能在同一页面完成「看懂 — 比对 — 询价」的闭环。</p>',
         points=['移动端优先布局', '参数可筛选对比', '询价表单自动汇总']),
    dict(id='case-brand', nid=5, title='消费品牌官网', mono='DEMO', cover='cv-2',
         cat='cat-cases', cat_label='客户案例', tag='品牌', type='展示站', date='2026-02-02',
         featured=0, sort_order=1,
         summary='为消费品牌做了一套轻量展示站，突出内容与视觉。',
         intro='品牌希望官网承担「作品说话」的角色，把内容与视觉放在最显眼的位置。',
         body_html='<p>整体用大图沉浸式布局，保证手机端浏览体验，同时保留完整的后台内容管理能力，新品上架只需在后台新增一条内容。</p>',
         points=['大图沉浸式布局', '后台自助上新']),
]
ins('cases',
    ['id', 'nid', 'cat', 'title', 'mono', 'cover', 'image', 'tag', 'type', 'date',
     'summary', 'intro', 'body', 'body_html', 'points', 'seo_title', 'seo_description',
     'seo_keywords', 'published', 'featured', 'sort_order', 'created_at', 'updated_at'],
    [dict(c, image='', body='[]', seo_title='', seo_description='', seo_keywords='', published=1,
          created_at=NOW, updated_at=NOW) for c in cases])

products = [
    dict(id='product-site', nid=6, title='标准展示站', mono='DEMO', cover='cv-2',
         cat='cat-products', cat_label='产品中心', price='9800', unit='元起', featured=1, sort_order=0,
         summary='适合中小企业官网，含内容管理与基础 SEO。',
         intro='10 页以内，5 个工作日交付。',
         body_html='<p>包含首页、内容列表、详情页与联系表单，后台可自助维护内容与栏目。</p>',
         points=['响应式布局', '基础 SEO', '内容自助维护']),
    dict(id='product-shop', nid=7, title='电商系统', mono='DEMO', cover='cv-3',
         cat='cat-products', cat_label='产品中心', price='29800', unit='元起', featured=0, sort_order=1,
         summary='含商品、订单与基础后台的电商系统。',
         intro='含支付对接与物流配置。',
         body_html='<p>支持多规格商品、购物车、订单管理与对接第三方支付。</p>',
         points=['商品与订单管理', '支付对接', '库存管理']),
]
ins('products',
    ['id', 'nid', 'title', 'mono', 'cover', 'image', 'cat', 'cat_label', 'price', 'unit',
     'summary', 'intro', 'body', 'body_html', 'points', 'seo_title', 'seo_description',
     'seo_keywords', 'published', 'featured', 'sort_order', 'created_at', 'updated_at'],
    [dict(p, image='', body='[]', seo_title='', seo_description='', seo_keywords='', published=1,
          created_at=NOW, updated_at=NOW) for p in products])

services = [
    dict(id='service-brand', nid=8, title='品牌官网建设', mono='DEMO', cover='cv-4',
         cat='cat-services', cat_label='服务项目', price='6800', unit='元起', featured=1, sort_order=0,
         summary='从策略到上线的一站式官网服务。',
         intro='先梳理定位与信息结构，再做视觉与开发。',
         body_html='<p>交付内容包括：站点信息架构、视觉稿、前后端开发、内容迁移与上线培训。</p>',
         points=['信息架构梳理', '视觉设计', '前后端开发']),
    dict(id='service-mini', nid=9, title='小程序开发', mono='DEMO', cover='cv-5',
         cat='cat-services', cat_label='服务项目', price='12800', unit='元起', featured=0, sort_order=1,
         summary='微信小程序从设计到上架。',
         intro='覆盖会员、订单与消息通知等常见能力。',
         body_html='<p>支持小程序商城、内容展示、表单收集与后台数据导出。</p>',
         points=['上架协助', '支付对接', '数据看板']),
]
ins('contents',
    ['id', 'nid', 'type', 'title', 'mono', 'cover', 'image', 'cat', 'cat_label', 'price', 'unit',
     'summary', 'intro', 'body', 'body_html', 'points', 'seo_title', 'seo_description',
     'seo_keywords', 'published', 'featured', 'sort_order', 'created_at', 'updated_at'],
    [dict(s, type='serve', image='', body='[]', seo_title='', seo_description='', seo_keywords='',
          published=1, created_at=NOW, updated_at=NOW) for s in services])

ins('pages',
    ['id', 'nid', 'cat', 'slug', 'title', 'subtitle', 'summary', 'content', 'image', 'date',
     'seo_title', 'seo_description', 'keywords', 'visible', 'sort_order', 'created_at', 'updated_at'],
    [dict(id='page-about', nid=10, cat='cat-about', slug='about', title='关于我们',
          subtitle='WZCMS 是什么', summary='一套用标签驱动的企业内容管理系统。',
          content='<p>WZCMS 把内容管理、模板渲染与 SEO 配置拆成三块：内容在后台维护，版式写在模板里，SEO 按栏目或按单条内容配置。</p><p>它适合中小企业的官网与展示型站点：栏目可以多个共用一个模板，内容模型可以自定义，字段可以按需启用。</p>',
          image='', date='2026-01-01', seo_title='', seo_description='', keywords='', visible=1,
          sort_order=0, created_at=NOW, updated_at=NOW)])

ins('friend_links', ['id', 'name', 'url', 'descr', 'logo', 'visible', 'sort_order', 'created_at', 'updated_at'],
    [dict(id='link-1', name='WZCMS 文档站', url='https://example.com/docs', descr='标签与 API 说明',
          logo='', visible=1, sort_order=0, created_at=NOW, updated_at=NOW),
     dict(id='link-2', name='示例合作方', url='https://example.org', descr='合作伙伴',
          logo='', visible=1, sort_order=1, created_at=NOW, updated_at=NOW),
     dict(id='link-3', name='示例技术社区', url='https://example.net', descr='交流与学习',
          logo='', visible=1, sort_order=2, created_at=NOW, updated_at=NOW)])

out.append("-- 文章编号发号器：预置 10 行，新增内容从 11 开始")
out.append("INSERT INTO article_seq (id, created_at) VALUES " + ', '.join("(%d, '%s')" % (i, NOW) for i in range(1, 11)) + ';')
out.append("")

path = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'sql', 'demo_data.sql')
with open(path, 'w', encoding='utf-8', newline='\n') as f:
    f.write('\n'.join(out) + '\n')
print('demo_data.sql 已生成')
