# wzCMS 标签开发手册

> 版本 1.1.0 · 适用后台：wzCMS 内容管理控制台
> 一句话：**后台管数据，前台写标签，套模板就能建站。**
>
> 1.1.0 新增：`{wzcms:set}`、`{wzcms:each}`、`{wzcms:count}` / `{wzcms:catcount}`、
> 图标字段 `[item:icon_svg]`、富文本小标题 `[item:title_html]`、序号 `[item:no]`，并修正 `{wzcms:pager}` 的样式类名。

---

## 一、这套 CMS 怎么用

给客户建站的标准流程只有 5 步：

1. 把设计稿切成 HTML（纯 HTML，不要写 PHP）；
2. 在 `templates/你的模板名/` 下建模板包，把 HTML 放进去；
3. 把需要动态输出的地方换成标签（公司名、电话、新闻列表、案例、导航……）；
4. 后台「模板与标签」里启用这个模板包；
5. 后台录入内容，前台自动更新。

**前台不再需要 JS 拉接口**，所有内容在服务器端渲染完成，对 SEO 友好、首屏快、不会出现「打开先闪一下占位内容」。

---

## 二、目录结构

```
站点根目录/
├── index.html              ← 老站点页面（未启用模板包时的兜底，模板启用后可删）
├── news.html
├── detail.php              ← 详情页入口（伪静态用，勿改）
├── admin/                  ← 后台
├── api/  → php/api.php     ← 接口
├── assets/                 ← 全站静态资源（CSS/JS/图片）
├── uploads/                ← 后台上传的图片
├── templates/              ← ★ 模板包目录（前台源码，禁止直接访问）
│   ├── wzgw/               ← 官方标准模板包（本站在用）
│   │   ├── _head.html      ← 公共头（被 include）
│   │   ├── _foot.html      ← 公共尾（被 include）
│   │   ├── index.html      ← 首页
│   │   ├── news.html       ← 资讯列表
│   │   ├── news-detail.html← 资讯详情
│   │   ├── cases.html      ← 案例列表
│   │   ├── case-detail.html← 案例详情
│   │   ├── solutions.html  ← 解决方案
│   │   ├── website.html    ← 网站建设 / 套餐
│   │   ├── ecommerce.html  ← 电商系统
│   │   ├── operations.html ← 代运营
│   │   ├── ai.html         ← AI 落地
│   │   ├── about.html      ← 关于我们
│   │   ├── contact.html    ← 联系我们
│   │   ├── 404.html
│   │   └── assets/wzgw.css ← 模板专属样式（可访问）
│   └── demo/               ← 自建模板包放这里
├── runtime/tpl/            ← 编译缓存（自动生成，勿手动改）
├── php/                    ← 后端源码（禁止访问）
└── docs/                   ← 本文档
```

**模板包命名**：只能用 `a-z 0-9 _ -`，例如 `wzgw`、`blue-2026`。

> `wzgw` 是官方标准模板包，所有页面都是「纯 HTML + 标签」，不依赖 `api.js` 拉数据，
> 内容全部服务端渲染。新做站点建议直接复制一份改名再改，不要在原包上改。

---

## 三、标签语法总则

### 3.1 四种写法

| 类型 | 写法 | 说明 |
|---|---|---|
| 单标签 | `{wzcms:company}` | 直接输出一个值 |
| 带参单标签 | `{wzcms:asset src="img/a.png"}` | 少数标签支持参数 |
| 声明标签 | `{wzcms:set title="…"}` | 只声明不输出，给当前页面设置上下文 |
| 块标签 | `{wzcms:list ...} … {/wzcms:list}` | 成对出现，中间可循环/条件 |
| 字段标签 | `[list:title]` | **只能写在块标签内部**，取当前这条数据的字段 |

> 前缀固定为 `wzcms:`，不要漏冒号；标签名全小写。

### 3.2 参数写法

```
{wzcms:list type=news num=6 cat=hangye}
{wzcms:list type="news" num="6"}
```

三种都合法：`key=值`、`key="值"`、`key='值'`。值里带空格必须加引号。

### 3.3 字段参数

字段标签支持截断与默认值：

```
[list:summary len=60]        截断到 60 字，超出加「…」
[list:image default="/assets/img/placeholder.jpg"]
[list:i]                     序号，从 1 开始
[list:n]                     序号，从 0 开始
```

### 3.4 嵌套

块标签可以嵌套，字段标签永远取**最内层**当前数据：

```
{wzcms:list type=case num=3}
  {wzcms:related num=2}   ← 嵌套循环
    [list:title]          ← 取 related 的当前条
  {/wzcms:related}
  [list:title]            ← 取外层 case 的当前条
{/wzcms:list}
```

### 3.5 注释

模板里用 HTML 注释即可，标签不会被解析：

```html
<!-- {wzcms:list type=news} 这段不会执行 -->
```

### 3.6 页面上下文 `{wzcms:set}`

每个页面的标题/描述/关键词，默认按「详情页 → 栏目名 → 导航名 → 站点设置」的顺序推导。
想给某个页面单独定 SEO，在页面**最顶上**写一行 `set`：

```html
{wzcms:set title="网站建设_企业官网定制 — 某某公司" desc="……" keywords="网站建设,企业官网"}
```

| 参数 | 说明 |
|---|---|
| `title` | 覆盖 `{wzcms:seo_title}` |
| `desc` | 覆盖 `{wzcms:seo_description}` |
| `keywords` | 覆盖 `{wzcms:keywords}` |
| 其他任意键 | 写进上下文，`{wzcms:if 键名}` 里可读 |

`set` 只影响当前请求，不写数据库，**不需要后台配合**。

---

## 四、全局信息标签

数据来源：后台「站点设置」。

| 标签 | 输出 | 说明 |
|---|---|---|
| `{wzcms:sitename}` | WZCMS Demo | 品牌名 |
| `{wzcms:company}` | 示例科技有限公司 | 公司全称 |
| `{wzcms:slogan}` | WEIZHAN NETWORK | 品牌英文/副标题 |
| `{wzcms:logo}` | `/assets/img/logo.svg` | LOGO 图片地址（只输出 URL） |
| `{wzcms:logo_img}` | `<img src="…" alt="公司名">` | 现成的 img 标签 |
| `{wzcms:phone}` | 18953233323 | 电话原始值（tel 用） |
| `{wzcms:phone_display}` | 400-000-1234 | 展示用电话 |
| `{wzcms:tel}` | `<a href="tel:4000001234">400-000-1234</a>` | 可直接点的电话 |
| `{wzcms:email}` | hello@example.com | 邮箱 |
| `{wzcms:email_link}` | `<a href="mailto:…">…</a>` | 可直接点的邮箱 |
| `{wzcms:address}` | 示例市示例区示例路 88 号 | 地址 |
| `{wzcms:hours}` | 工作日 9:00 – 18:00 在线 | 工作时间 |
| `{wzcms:wechat}` | 18953233323 | 微信号 |
| `{wzcms:wechat_qr}` | `/uploads/2026/12/qr.png` | 微信二维码图片地址（只输出 URL） |
| `{wzcms:wechat_qr_img}` | `<img src="…" alt="微信二维码">` | 现成的微信二维码 img 标签 |
| `{wzcms:official_qr}` | `/uploads/2026/12/mp.png` | 公众号二维码图片地址（只输出 URL） |
| `{wzcms:official_qr_img}` | `<img src="…" alt="公众号二维码">` | 现成的公众号二维码 img 标签 |
| `{wzcms:icp}` | 鲁ICP备2021040850号 | 备案号 |
| `{wzcms:copyright}` | © 2026 公司名 版权所有 | 版权，支持 `{year}` `{company}` 占位 |
| `{wzcms:year}` | 2026 | 当前年份 |
| `{wzcms:host}` | https://www.example.com | 带协议的域名 |
| `{wzcms:url}` | 空 或 `/子目录` | 站点根路径 |
| `{wzcms:template}` | demo | 当前模板包名 |

### SEO 标签

| 标签 | 说明 |
|---|---|
| `{wzcms:seo_title}` | 页面标题。详情页=文章 SEO 标题 → 内容标题；栏目页=栏目 SEO 标题 → 模板静态文案 → 栏目名；其他=后台 SEO 标题 |
| `{wzcms:seo_description}` | 页面描述，同上优先级 |
| `{wzcms:keywords}` | 页面关键词，同上 |
| `{wzcms:canonical}` | 当前页完整地址，用于 `<link rel="canonical">` |
| `{wzcms:breadcrumb}` | 面包屑 HTML，自带 `.wz-crumb` 样式类 |

栏目页专属（栏目列表页 / 专题页生效）：

| 标签 | 说明 |
|---|---|
| `{wzcms:cat_name}` | 当前栏目名 |
| `{wzcms:cat_desc}` | 当前栏目简介 |
| `{wzcms:cat_seo_title}` | 栏目单独配的 SEO 标题，没配输出空 |
| `{wzcms:cat_seo_description}` | 栏目单独配的 SEO 描述 |
| `{wzcms:cat_seo_keywords}` | 栏目单独配的 SEO 关键词 |

模板里用 `{wzcms:set title="…" fallback="1"}` 时，静态文案只在栏目没配 SEO 时生效；不加 `fallback="1"` 会无条件覆盖栏目配置。

标准 head 写法：

```html
<title>{wzcms:seo_title}</title>
<meta name="description" content="{wzcms:seo_description}">
<meta name="keywords" content="{wzcms:keywords}">
<link rel="canonical" href="{wzcms:canonical}">
```

### 统计标签

用来在页面上写「12 条资讯」「6 个栏目」这类动态数字，不要手写死。

| 标签 | 输出 | 说明 |
|---|---|---|
| `{wzcms:count type=news}` | `12` | 已发布资讯条数 |
| `{wzcms:count type=case}` | `8` | 已发布案例条数 |
| `{wzcms:catcount type=news}` | `4` | 资讯栏目数 |
| `{wzcms:catcount type=case}` | `3` | 案例栏目数 |

```html
<b>{wzcms:count type=case}</b><small>已交付案例</small>
```

---

## 五、内容列表 `{wzcms:list}`

数据来源：后台「资讯管理」/「案例管理」。

```html
{wzcms:list type=news cat=hangye num=6 order=date}
  <a href="[list:url]">
    <img src="[list:image]" alt="[list:title]">
    <h3>[list:title]</h3>
    <p>[list:summary len=60]</p>
    <span>[list:date]</span>
  </a>
{/wzcms:list}
```

### 5.1 参数

| 参数 | 默认 | 说明 |
|---|---|---|
| `type` | 跟随当前栏目 | `news` 资讯 / `case` 案例 / `product` 产品 / 自定义模型标识；**不写就自动用当前栏目的内容模型**，一个列表模板因此能通用给任意栏目 |
| `num` | `10` | 条数，最大 100 |
| `cat` | 空 | 栏目 ID（`hangye`、`cat-c574c6c1`）或栏目标识（`ccde03`）都行；案例同时兼容按 `tag` / `type` 文本匹配；`all` 表示不限 |
| `order` | `date` | `date` 最新 / `sort` 后台排序 / `rand` 随机 |
| `keyword` | 空 | 标题或摘要模糊匹配 |
| `featured` | 空 | `1` 只取推荐案例 |
| `paged` | 空 | `1` 开启分页（配合 `{wzcms:pager}`） |
| `page` | 空 | 指定页码，默认读 URL 的 `?page=` |

> 不写 `cat` 时自动跟随当前页面：列表页读 `?cat=`，详情页读该条内容的栏目。
> 所以 `news.html` 里直接写 `{wzcms:list type=news paged=1 num=9}` 就能按栏目筛选，不用重复拼参数。

### 通用列表 / 详情模板

模板包里自带两个「通用」成品页：

| 模板 | 用途 |
|---|---|
| `list.html` | 通用列表模板：自动显示当前栏目的标题、描述、条数，并只列出该栏目的内容（自带分页） |
| `show.html` | 通用详情模板：自动显示当前栏目信息 + 这条内容的封面、正文、要点、标签与相关内容 |
| `content-list.html` | 自建模型没配列表模板时的兜底（内容与 `list.html` 一致） |
| `content-detail.html` | 自建模型没配详情模板时的兜底 |

在「导航栏目 → 编辑」里把栏目的「列表页模板」选 `list.html`、「详情页模板」选 `show.html`，
这个栏目就用通用版式；以后新增栏目重复选一次即可，不用再复制模板文件。
什么都不配的自建模型栏目，也会自动落到这两个通用模板上。

通用列表模板里 `{wzcms:list}` 不写 `type` 也不写 `cat`：内容模型跟随当前栏目，内容范围也只限本栏目。

### 5.2 可用字段

| 字段 | 说明 |
|---|---|
| `[list:id]` | 内容 ID |
| `[list:title]` | 标题 |
| `[list:url]` | 详情页地址，如 `/hangye/1`（`/{栏目标识}/{文章ID}`） |
| `[list:image]` | 封面图地址（无图时为空，用 `{wzcms:if item.image}` 判断） |
| `[list:summary]` | 摘要 |
| `[list:intro]` | 导语（案例） |
| `[list:content]` | 正文 HTML（列表页慎用，体积大） |
| `[list:date]` | 日期，格式 `2026-11-18` |
| `[list:cat]` | 栏目 ID（资讯） |
| `[list:catname]` | 栏目名称 |
| `[list:catslug]` | 所属栏目标识，如 `ccde03` |
| `[list:caturl]` | 所属栏目地址，如 `/ccde03/` |
| `[list:curcat_name]` | **当前**栏目名（页面正在渲染的栏目，共用模板时用它区分） |
| `[list:tag]` | 标签（案例：制造业/电商…） |
| `[list:type]` | 内容类型文字（案例：企业官网/盲盒系统…） |
| `[list:mono]` | 封面上的英文代号（如 MAIL、ICP） |
| `[list:cover]` | 渐变封面配色类名（`cv-1`…`cv-6`），无图时用它做封面底色 |
| `[list:points]` | 要点列表，输出为「A、B、C」 |
| `[list:tags]` | 标签数组，输出为「A、B、C」 |
| `[list:featured]` | 是否推荐 |
| `[list:i]` / `[list:n]` | 序号（1 起 / 0 起） |
| `[list:no]` | 补零序号：`01`、`02`… |

> `points` / `tags` 想逐条渲染（而不是拼成一行），用 `{wzcms:each field="points"}`，
> 见「十四、数组字段遍历」。

### 5.3 分页

```html
{wzcms:list type=news paged=1 num=9}
  … 卡片 …
{/wzcms:list}

{wzcms:pager}
```

`{wzcms:pager}` 必须写在 `list` **之后**（它读取最近一次列表的分页信息）。
输出结构复用前台样式，模板不用额外写 CSS：

```html
<nav class="pager">
  <a class="pager-btn" href="…" rel="prev">上一页</a>
  <span class="pager-nums">
    <a class="pager-num" href="…">1</a>
    <span class="pager-num is-active">2</span>
    <span class="pager-gap">…</span>
    <a class="pager-num" href="…">5</a>
  </span>
  <a class="pager-btn" href="…">下一页</a>
  <span class="pager-info">共 12 条 · 第 1/2 页</span>
</nav>
```

翻页 URL 规则：`/news.html?page=2`；带栏目时自动保留 `&cat=xxx`。

---

## 六、详情 `{wzcms:detail}`

用于 `news-detail.html`、`case-detail.html`。页面地址由系统统一路由：

```
/{栏目标识}/{文章ID}    例：/hangye/1、/ccde03/13
```

所有内容（资讯 / 案例 / 产品 / 自建模型 / 专题）都是同一条地址规则，文章编号全局唯一。
旧的 `/news/{id}.html`、`/case/{id}.html` 会自动 301 到新地址。

```html
{wzcms:detail}
  <h1>[detail:title]</h1>
  <div class="meta">[detail:catname] · [detail:date]</div>
  {wzcms:if item.image}<img src="[detail:image]" alt="[detail:title]">{/wzcms:if}
  <div class="body">[detail:content]</div>
{/wzcms:detail}
```

字段同列表，前缀换成 `detail`；字段名不区分大小写，都支持 `len=60`（截断）与 `default="暂无"`（空值兜底）：

| 字段 | 对应后台 | 说明 |
|---|---|---|
| `[detail:title]` | 标题 | 页面大标题，放 `<h1>` |
| `[detail:content]` | 正文 | **已清洗的富文本**，直接输出，不要再转义 |
| `[detail:summary]` / `[detail:intro]` | 摘要 / 详情简介 | 简介与导语 |
| `[detail:date]` | 发布日期 | `2026-11-18` |
| `[detail:image]` / `[detail:cover]` / `[detail:mono]` | 封面图 / 封面色 / 色块文字 | 无图时 image 为空，用 `{wzcms:if item.image}` 判断，或改用 cover 渐变色 |
| `[detail:cat]` / `[detail:catname]` | 栏目 ID / 栏目名 |
| `[detail:catslug]` / `[detail:caturl]` | 所属栏目标识 / 链接 |
| `[detail:curcat_name]` | 当前栏目名（共用详情模板时用它输出栏目名与地址，见 10.3） | 面包屑、返回栏目链接 |
| `[detail:tag]` / `[detail:type]` | 标签 / 类型文字 | 案例行业标签、项目类型 |
| `[detail:price]` / `[detail:unit]` | 价格 / 单位 | 产品与自建模型才有 |
| `[detail:points]` / `[detail:tags]` | 要点 / 标签组 | 直接输出拼成「A、B、C」，逐条渲染用 `{wzcms:each field="points"}` |
| `[detail:seo_title]` / `[detail:seo_description]` / `[detail:seo_keywords]` | 本条 SEO 原文 | 没配为空，页头请用 `{wzcms:seo_title}` 自动回退 |
| `[detail:url]` / `[detail:id]` / `[detail:featured]` | 自动生成 / 内部 ID / 是否推荐 | 分享链接、调试、条件判断 |

`{wzcms:detail}` 可带 `type`（`news`/`case`/`product`/自建模型标识）与 `id`（**后台内部 ID**，不是地址里的数字编号），详情页一般都不用写，系统按地址自动识别；只在别的页面单独取某一条时才带参数。
块内还能用 `{wzcms:breadcrumb}`、`{wzcms:related num=3}`（`[list:xxx]` 字段）、`{wzcms:if}`、`{wzcms:each}`；公共头尾 `{wzcms:include}` 放在块外面。
完整字段表与示例见前台 `/manual.html` 第七章。

每条内容都可以单独配 SEO（案例 / 资讯 / 产品 / 自建模型都一样：打开编辑页，切到 **高级管理** 页签填，留空自动回退标题 / 摘要 / 标签）：

| 字段 | 说明 |
|---|---|
| `[detail:seo_title]` | 该条内容的 SEO 标题原文，没配为空 |
| `[detail:seo_description]` | 该条内容的 SEO 描述原文，没配为空 |
| `[detail:seo_keywords]` | 该条内容的 SEO 关键词原文，没配为空 |

页头的 `{wzcms:seo_title}` / `{wzcms:seo_description}` / `{wzcms:keywords}` 会自动优先使用内容配置，不用改模板。

也可以手动指定：

```html
{wzcms:detail type=news id=ai-search} … {/wzcms:detail}
```

---

## 七、专题 `{wzcms:page}`

专题模型：一个栏目对应一篇文章（关于我们、联系我们这类固定页面）。后台在「导航栏目」新建一条并把内容模型设为**专题模型**、指定前台模板，保存后点该行行尾的「专题」按钮即可编辑内容（标题、副标题、缩略图、SEO、正文富文本、发布时间），后台没有独立的专题内容菜单。

```html
{wzcms:page slug="about"}
  <h2>[page:title]</h2>
  <p class="sub">[page:subtitle]</p>
  <time>[page:date]</time>
  <div>[page:content]</div>
{/wzcms:page}
```

参数：`slug="标识"`（推荐）、`cat="栏目id"`、`id="内容id"`，三选一。

可用字段：`title` 标题、`subtitle` 副标题、`summary` 摘要、`content` 正文 HTML、`image` 缩略图、`date` 发布时间、`seoTitle` / `seoDescription` / `keywords` SEO 三项。

字段：`[page:title]` `[page:content]`（富文本原样输出）`[page:summary]` `[page:slug]` `[page:seoTitle]` `[page:seoDescription]`。`[page:content]` 会原样输出 HTML，不要再套 `esc`。

## 八、相关推荐 `{wzcms:related}`

```html
{wzcms:related num=3}
  <a href="[list:url]">[list:title]</a>
{/wzcms:related}
```

取同栏目、排除当前条的最新内容；**同栏目不足 `num` 条时，自动用其他栏目的最新内容补齐**，不会留下空位。
必须写在 `{wzcms:detail}` 内部。案例详情不按标签过滤，直接取最新其他案例。

---

## 九、导航 `{wzcms:nav}`

数据来源：后台「导航管理」。

```html
<ul class="nav">
  {wzcms:nav}
  <li>
    <a class="[nav:active]" href="[nav:url]" target="[nav:target]">[nav:name]</a>
    {wzcms:if item.children}
    <ul class="sub">
      {wzcms:subnav}<li><a class="[nav:active]" href="[nav:url]">[nav:name]</a></li>{/wzcms:subnav}
    </ul>
    {/wzcms:if}
  </li>
  {/wzcms:nav}
</ul>
```

| 字段 | 说明 |
|---|---|
| `[nav:name]` | 导航名称 |
| `[nav:url]` | 链接（系统自动补成根路径） |
| `[nav:target]` | `_self` / `_blank` |
| `[nav:active]` | 当前页命中时输出 ` is-active`（**前面带空格**，可直接拼进 class） |
| `[nav:active_class]` | 同上，但已去掉首尾空格，适合 `class="[nav:active_class]"` |
| `[nav:children]` | 子菜单数量 |
| `[nav:i]` / `[nav:n]` | 序号 |

`{wzcms:subnav}` 取当前导航项的子菜单，只能写在 `{wzcms:nav}` 内部。

导航标签的两个参数（页脚排除「首页」这类需求用它最省事）：

| 参数 | 说明 |
|---|---|
| `exclude` | 按导航名称排除，多个用英文逗号隔开，如 `exclude="首页,关于我们"` |
| `excludeid` | 按导航 ID 排除（ID 在后台列表里能看到），多个用逗号隔开 |

```html
<ul>
  {wzcms:nav exclude="首页"}
  <li><a href="[nav:url]">[nav:name]</a></li>
  {/wzcms:nav}
</ul>
```

> 高亮规则：`/news.html?cat=hangye` 这类带 `cat` 的地址，只有对应子项高亮，
> 父项让位；子项与父项不会同时点亮。

---

## 十、栏目 `{wzcms:catlist}`

```html
<div class="filter">
  <a href="/news.html">全部</a>
  {wzcms:catlist type=news}
  <a class="[cat:active]" href="[cat:url]">[cat:name] <em>[cat:count]</em></a>
  {/wzcms:catlist}
</div>
```

| 字段 | 说明 |
|---|---|
| `[cat:id]` | 栏目 ID，可用于前端筛选按钮的 `data-cat-filter` |
| `[cat:name]` | 栏目名 |
| `[cat:url]` | 栏目地址 `/{栏目标识}/`，如 `/hangye/` |
| `[cat:count]` | 该栏目已发布内容数 |
| `[cat:desc]` | 栏目描述 |
| `[cat:listTemplate]` | 栏目自选的列表页模板文件名，空表示跟随模型 |
| `[cat:detailTemplate]` | 栏目自选的详情页模板文件名，空表示跟随模型 |
| `[cat:seo_title]` | 栏目单独配的 SEO 标题，空表示没配 |
| `[cat:seo_description]` | 栏目单独配的 SEO 描述，空表示没配 |
| `[cat:seo_keywords]` | 栏目单独配的 SEO 关键词，空表示没配 |
| `[cat:active]` | 命中时输出 ` is-active`（带前导空格） |

> `type` 填内容模型（`news` / `case` / `product` / 自建模型标识）；填 `all` 则列出全部栏目（不限模型），条目数按各栏目自己的模型统计。
| `[cat:active_class]` | 命中时输出 `is-active`（无空格） |

### 10.1 栏目页 `/{栏目标识}/`

每个栏目都有自己的前台地址，由栏目标识（slug）决定：

```
/hangye/       → 用该栏目 list_template（留空则按模型用 news.html / cases.html）
/ccde03/       → 案例栏目，默认 cases.html
```

页面上下文里 `cat` 已固定为该栏目，模板里的 `{wzcms:list type=news paged=1}` 不用再写 `cat`，自动只出这个栏目的内容。分页链接自动写成 `/hangye/?page=2`，不会再拼 `?cat=`。

栏目标识在后台「导航栏目」里填写，留空会自动生成一个编码（如 `c3d359a`），全局唯一。
旧地址 `/list/{栏目ID}.html`、`/news.html?cat=xxx` 仍然可用，前者会 301 到新地址。

**详情页模板**同理：栏目选了 `detail_template` 后，该栏目下所有内容的详情页优先用这个模板，没选则按模型默认（`news-detail.html` / `case-detail.html`）。

### 10.2 新建内容模型

后台「导航栏目 → 新建导航栏目」，内容模型下拉最后一项是「＋ 新建内容模型…」。选中后填写：

| 项 | 说明 |
|---|---|
| 模型名称 | 左侧「内容」菜单里的名字，如「服务项目」 |
| 英文标识 | 前台标签与详情页地址用，如 `serve`；留空则自动生成（中文名会得到 `ct1a2b3` 这类短码） |
| 菜单图标 | 后台侧边栏图标 |
| 启用字段 | 简介 / 详细介绍 / 正文 / 要点 / 价格 / 单位 / 编号 / 图片 / 推荐 / 日期，勾选哪些，内容编辑表单就出现哪些 |

保存后系统会一次做完三件事：建内容模型、建栏目、把栏目挂到该模型下；随后直接跳到该模型的内容列表，可以马上添加内容。

前台调用：

```html
<!-- 列表 -->
{wzcms:list type=serve num=6}
<a href="[list:url]">[list:title]</a>
{/wzcms:list}

<!-- 详情 -->
{wzcms:detail type=serve id=xxx} … {/wzcms:detail}
```

详情页地址为 `/serve/{内容ID}.html`。列表页需要自己放一个模板文件（如 `serve.html`）并在栏目的「列表页模板」里选它——自定义模型没有内置列表页，系统不会替你猜版式。

### 10.3 当前栏目通用字段（多个栏目共用一个模板）

多个栏目共用同一个列表页 / 详情页模板时，用这组字段判断「现在渲染的是哪个栏目」。
字段形式能写进 HTML 属性，标签形式适合整段输出，两种等价：

| 字段 | 等价标签 | 说明 |
|---|---|---|
| `[curcat:name]` | `{wzcms:cat_name}` | 当前栏目名称 |
| `[curcat:id]` | `{wzcms:cat_id}` | 当前栏目 ID |
| `[curcat:slug]` | `{wzcms:cat_slug}` | 栏目标识（地址 `/{标识}/` 那段） |
| `[curcat:url]` | `{wzcms:cat_url}` | 当前栏目地址，如 `/hangye/` |
| `[curcat:desc]` | `{wzcms:cat_desc}` | 栏目简介 |
| `[curcat:count]` | `{wzcms:cat_count}` | 栏目下已发布条数 |
| `[curcat:model]` | `{wzcms:cat_model}` | 栏目绑定的内容模型（news/case/product/自建标识） |
| `[curcat:parent]` | `{wzcms:cat_parent}` | 上级栏目 ID |
| `[curcat:list_template]` | `{wzcms:cat_list_template}` | 栏目指定的列表页模板名 |
| `[curcat:detail_template]` | `{wzcms:cat_detail_template}` | 栏目指定的详情页模板名 |
| `[curcat:seo_title]` | `{wzcms:cat_seo_title}` | 栏目自己配的 SEO 标题，没配为空 |
| `[curcat:seo_description]` | `{wzcms:cat_seo_description}` | 栏目自己配的 SEO 描述 |
| `[curcat:seo_keywords]` | `{wzcms:cat_seo_keywords}` | 栏目自己配的 SEO 关键词 |
| `[curcat:title]` / `[curcat:custom_title]` | `{wzcms:cat_title}` / `{wzcms:cat_custom_title}` | 栏目自定义标题（后台「导航栏目 → 编辑 → 栏目文案」），没填回退栏目名 |
| `[curcat:custom_desc]` | `{wzcms:cat_custom_desc}` | 栏目自定义描述，没配为空 |

页面任何位置都能用（不依赖当前条目），块内可写 `[list:curcat_name]` / `[detail:curcat_name]`。

```html
<h1>[curcat:name]</h1>
<a href="[curcat:url]">更多[curcat:name] →</a>

<!-- 复用当前栏目的内容列表：cat 参数现在也认栏目标识 -->
{wzcms:list type=news cat="[curcat:slug]" num=4}
<a href="[list:url]">[list:title]</a>
{/wzcms:list}
```

> 「当前栏目」= 页面正在渲染的栏目；`[list:catname]` = 这一条内容自己的栏目。
> 首页推荐位这种跨栏目取数的地方，两者不同。
>
> 栏目还有两个「给模板正文用」的自定义字段，在后台「导航栏目 → 编辑 → 栏目文案」里填：
> 标题（`{wzcms:cat_title}`）与描述（`{wzcms:cat_custom_desc}`）。
> 它们和「栏目 SEO」互不影响——SEO 只管页头，这两项只管正文输出。

### 9.1 两种筛选写法

**链接式**（服务端筛选，SEO 友好，推荐列表页用）：

```html
{wzcms:catlist type=news}
<a class="tab[cat:active]" href="[cat:url]">[cat:name]</a>
{/wzcms:catlist}
```

**按钮式**（前端筛选，不刷新，适合方案库这种一次全展示的页面）：

```html
<button class="tab is-active" type="button" data-cat-filter="all">全部</button>
{wzcms:catlist type=case}
<button class="tab" type="button" data-cat-filter="[cat:id]">[cat:name]</button>
{/wzcms:catlist}

<div data-filter-items>
  <article data-cat="brand">…</article>
  <article data-cat="shop">…</article>
</div>
```

按钮式靠 `assets/js/main.js` 的 `data-filter-group` / `data-filter-items` / `data-cat-filter` 生效，
每个条目的 `data-cat` 值要与 `[cat:id]` 一致。

---

## 十一、友情链接 `{wzcms:links}`

```html
<div class="links">
  {wzcms:links}
  <a href="[link:url]" target="_blank" rel="noopener nofollow">[link:name]</a>
  {/wzcms:links}
</div>
```

字段：`[link:name]` `[link:url]` `[link:desc]` `[link:logo]` `[link:i]`。

---
## 十二、条件 `{wzcms:if}`

```html
{wzcms:if item.image}
  <img src="[list:image]" alt="[list:title]">
{else}
  <div class="no-img"></div>
{/wzcms:if}
```

支持三种写法：

| 写法 | 含义 |
|---|---|
| `{wzcms:if company}` | 该值非空为真 |
| `{wzcms:if !company}` | 为空为真 |
| `{wzcms:if page=='news'}` | 相等判断，也支持 `!=` |

取值顺序：`item.xxx`（当前数据字段）→ 页面上下文（`page`/`type`/`cat`/`id`/`slug`/`title`）→ 站点设置项。

条件左边还可以直接写字段标签或带括号的写法，四种等价：

```html
{wzcms:if [nav:name] != '首页'}      字段标签
{wzcms:if item.name != '首页'}      item. 前缀
{wzcms:if('[nav:name]' != '首页')}   带括号（字段加引号也行）
{wzcms:if curcat.custom_desc}       当前栏目的字段
```

> 条件必须带比较符（`==` / `!=`）或感叹号，否则整块会被判成「假」而完全不输出。

---

## 十三、数组字段遍历 `{wzcms:each}`

`points`、`tags`、`features`、`paragraphs` 这些字段本身是数组，`[item:points]` 只会拼成「A、B、C」。
要逐条渲染（带图标、带序号、带样式），用 `each` 展开：

```html
<ul>
  {wzcms:each field="points"}
  <li><svg …></svg>[item:value]</li>
  {/wzcms:each}
</ul>
```

```html
<!-- 套餐特色：features 每项是 {on:true/false, text:"…"} -->
<ul class="price-list">
  {wzcms:each field="features"}
  <li class="{wzcms:if item.on}{else}off{/wzcms:if}">[item:text]</li>
  {/wzcms:each}
</ul>
```

| 字段 | 说明 |
|---|---|
| `[item:value]` | 纯字符串数组（`points`、`tags`）的当前值 |
| `[item:xxx]` | 对象数组（`features`、`paragraphs`）里该对象的字段 |
| `[item:i]` / `[item:n]` / `[item:no]` | 序号：1 起 / 0 起 / `01` |

`each` 只能写在块标签内部（`list`、`detail`、`related`…），它遍历的是**栈顶那条数据**的同名字段。

---

## 十四、询盘表单 `{wzcms:form}`

输出一个可直接提交的完整表单（含校验与提交脚本），提交后进入后台「询盘管理」。

```html
{wzcms:form}
{wzcms:form btn="立即咨询"}
```

字段：称呼、手机号、咨询类型、预算范围、需求说明。
如需自定义样式，覆盖 `.wz-form`、`.wz-form-row`、`.wz-form-submit`、`.wz-form-tip` 即可。

---

## 十五、片段引入 `{wzcms:include}`

```html
{wzcms:include file="_head"}
… 页面内容 …
{wzcms:include file="_foot"}
```

`file` 相对模板包根目录，可省略 `.html`。编译时内联，等同于把内容粘过来，**共享同一个作用域**。

---

## 十六、完整示例

### 18.1 列表页 `news.html`

```html
{wzcms:include file="_head"}

<section class="page-hero">
  <div class="wrap">
    {wzcms:breadcrumb}
    <h1>新闻资讯</h1>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="filter-bar">
      <a class="chip" href="/news.html">全部</a>
      {wzcms:catlist type=news}
      <a class="chip[cat:active]" href="[cat:url]">[cat:name]</a>
      {/wzcms:catlist}
    </div>

    <div class="news-grid">
      {wzcms:list type=news paged=1 num=9}
      <article class="post">
        <a class="post-cover" href="[list:url]">
          <i>[list:catname]</i><span>[list:mono]</span>
        </a>
        <div class="post-body">
          <span class="post-date">[list:date]</span>
          <h3><a href="[list:url]">[list:title]</a></h3>
          <p>[list:summary len=70]</p>
        </div>
      </article>
      {/wzcms:list}
    </div>

    {wzcms:pager}
  </div>
</section>

{wzcms:include file="_foot"}
```

### 18.2 详情页 `news-detail.html`

```html
{wzcms:include file="_head"}

{wzcms:detail}
<article class="article">
  <div class="wrap wrap--narrow">
    {wzcms:breadcrumb}
    <h1>[detail:title]</h1>
    <div class="meta">[detail:catname] · [detail:date]</div>
    {wzcms:if item.image}<img src="[detail:image]" alt="[detail:title]">{/wzcms:if}
    <div class="body">[detail:content]</div>
  </div>
</article>

<section class="section">
  <div class="wrap">
    <h2>相关阅读</h2>
    <div class="news-grid">
      {wzcms:related num=3}
      <article class="post">
        <h3><a href="[list:url]">[list:title]</a></h3>
        <span>[list:date]</span>
      </article>
      {/wzcms:related}
    </div>
  </div>
</section>
{/wzcms:detail}

{wzcms:include file="_foot"}
```

---

## 十七、标签 ↔ 后台对照表

| 标签 | 后台位置 |
|---|---|
| `{wzcms:company}` `{wzcms:phone}` `{wzcms:logo}` … | 站点设置 → 基本信息 |
| `{wzcms:seo_title}` `{wzcms:keywords}` `[detail:seo_title]` | 站点设置 → SEO；详情页可到 编辑内容 → 高级管理 单独配 |
| `{wzcms:set}` | 无（模板内声明，优先级高于后台） |
| `{wzcms:nav}` `{wzcms:subnav}` | 导航管理 |
| `{wzcms:catlist}` `{wzcms:catcount}` | 栏目管理 |
| `{wzcms:list type=news}` `{wzcms:detail}` `{wzcms:count type=news}` | 资讯管理 |
| `{wzcms:list type=case}` `{wzcms:detail}` `{wzcms:count type=case}` | 案例管理 |
| `{wzcms:links}` | 友情链接 |
| `{wzcms:form}` | 提交后进「询盘管理」 |
| 模板包切换 / 清缓存 | 模板与标签 |

---

## 十八、URL 规则

统一规则：**栏目 `/{栏目标识}/`，文章 `/{栏目标识}/{文章ID}`**。

| 页面 | 地址 |
|---|---|
| 首页 | `/index.html` 或 `/` |
| 栏目页 | `/hangye/`、`/ccde03/`、`/about/`（专题走模板页时是 `/about.html`） |
| 栏目页分页 | `/hangye/?page=2` |
| 文章详情 | `/hangye/1`、`/ccde03/13` |
| 专题文章 | `/about/22`（用栏目指定模板渲染，内容同 `/about.html`） |
| 后台 | `/admin/` |

文章编号 `nid` 全局唯一、自动分配，由 `article_seq` 发号器发放，删除后不复用。
栏目被改标识或文章被移动栏目时，旧地址会 301 到新地址；旧的 `/news/{id}.html`、`/case/{id}.html`、`/list/{栏目ID}.html` 同样 301。

详情页 URL 由系统生成，模板里直接用 `[list:url]` / `[detail:url]`，**不要手写**。

---

## 十九、部署要求

### 21.1 Nginx 伪静态

```nginx
# 新地址：/{栏目标识}/{文章ID}
location ~ ^/(?!(?:admin|api|uploads|templates|assets|runtime|php|docs|deploy|backup|template|preview)(?:/|$))([a-z0-9][a-z0-9-]{0,59})/([0-9]{1,10})/?$
{
    try_files $uri /detail.php?article=$1&nid=$2&$args;
    fastcgi_pass  unix:/tmp/php-cgi-80.sock;
    include fastcgi.conf;
    include pathinfo.conf;
}
# 栏目页：/{栏目标识}/
location ~ ^/(?!(?:admin|api|uploads|templates|assets|runtime|php|docs|deploy|backup|template|preview)(?:/|$))([a-z0-9][a-z0-9-]{0,59})/?$
{
    try_files $uri $uri/ /detail.php?cat=$1&$args;
    fastcgi_pass  unix:/tmp/php-cgi-80.sock;
    include fastcgi.conf;
    include pathinfo.conf;
}

# 旧地址（detail.php 里 301 到新地址）
rewrite ^/news/([A-Za-z0-9_-]+)\.html$ /detail.php?type=news&id=$1 last;
rewrite ^/case/([A-Za-z0-9_-]+)\.html$ /detail.php?type=case&id=$1 last;

# 接口
location ^~ /api/ {
    rewrite ^/api/(.*)$ /php/api.php?$1 last;
}

# .html 交给 PHP 解析（老页面用 include 公共头尾）
# 老页面删掉后，try_files 落到 detail.php?page=xxx，由模板包接管
location ~ ^/([A-Za-z0-9_-]+)\.html$
{
    try_files $uri /detail.php?page=$1&$args;
    fastcgi_pass unix:/tmp/php-cgi-80.sock;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
}

# 模板源码、后端源码、编译缓存禁止访问
location ^~ /templates/ {
    location ~ /assets/ { }
    return 403;
}
location ^~ /php/   { return 403; }
location ^~ /runtime/ { return 403; }
location ^~ /docs/  { return 403; }
```

> 注意：`templates/*/assets/` 需要放行（CSS/JS/图片），其余 403。

### 21.2 目录权限

`runtime/tpl/` 需要 PHP 可写（一般 `www` 用户）。不可写时引擎会退化执行，但每次请求都会重新编译，性能下降。

---

## 二十、常见问题

**Q：改了模板没生效？**
缓存键包含模板包内所有文件的 mtime，保存即失效。若仍不生效，去后台「模板与标签 → 清空模板编译缓存」。

**Q：标签原样输出到页面上了？**
说明标签没被解析，检查：① 是否写在 `templates/` 里的模板文件（根目录老页面不解析标签）；② 前缀是否写成 `wzcms:`；③ 成对标签是否闭合。

**Q：图片不显示？**
`[list:image]` 输出的是根路径（`/uploads/…`）。模板里不要用 `../assets/…` 这种相对路径，详情页在 `/news/` 下会解析错。统一用 `/assets/…`。

**Q：列表页标题都是同一个？**
列表页标题自动取「栏目名 → 导航名」。想让某个页面单独设标题，在页面顶部写一行
`{wzcms:set title="…" desc="…"}`，或在后台导航里改名称。

**Q：分页不显示？**
`{wzcms:pager}` 要放在 `{wzcms:list paged=1}` 之后；只有一页时自动隐藏。

**Q：详情页 404？**
内容必须是「已发布」状态；URL 用 `[list:url]` 生成的，不要手拼。

**Q：`{wzcms:if}` 写了 `{else}`，两个分支都出来了？**
1.1.0 之前 `{else}` 不被识别（词法只认 `wzcms:` 前缀），已修复。若仍出现，清一次编译缓存。

**Q：`[item:icon_svg]` 输出空白？**
说明该条目的 `icon` 字段为空或图标名不在内置表里（`php/lib/tags.php` 的 `wz_icon_paths()`）。
改用 `[item:title]` 首字兜底，或在后台选一个内置图标名。

**Q：`{wzcms:each}` 一条都没输出？**
`each` 只能遍历**数组字段**，且必须在块标签内部。`[item:points]` 能出「A、B」不代表
`each` 能展开——检查该字段在数据库里存的是 JSON 数组而不是逗号字符串。

---

## 二十一、扩展新标签

引擎在 `php/lib/tpl.php`，数据在 `php/lib/tags.php`，加一个标签只需两步：

1. `php/lib/tags.php` 的 `wz_tag_value()` 里加一个 `case 'yourname':` 返回字符串（单标签）；
2. 如果是循环标签，在 `wz_tag_xxx()` 里返回数组，并把标签名加进 `tpl.php` 的 `WZ_BLOCK_TAGS`
   和 `wz_block_code()` 的 `$loopFns`（当前已有 `each`、`if`、`related`、`page` 等）。

改完记得清一次编译缓存。

> **作用域提醒**：编译产物运行在 `include` 出来的局部作用域里，
> 自定义数据栈必须写 `$GLOBALS['__wz_stack']`，写局部变量会在下一个标签处丢失。

---

*本手册随代码维护，新增标签请同步更新对应章节。*
