# WZCMS · Demo

一套轻量的企业内容管理系统：**后台存内容，模板写标签，前台自动显示。**

原生 PHP + MySQL，无框架依赖，上传即用。整个项目由「栏目 / 内容 / 模板 / SEO」四层组成，适合中小企业的官网与展示型站点。

---

## 一、这个 Demo 里有什么

- **一个模板包 `templates/demo/`** —— 首页、通用列表页 `list.html`、通用详情页 `show.html`、资讯页 `news.html`、专题页 `about.html`、联系页 `404.html` 等，自带一份精简样式与脚本
- **一套示例数据** —— 5 个栏目、7 条导航、资讯 3 条、案例 2 条、产品 2 条、自定义模型内容 2 条、专题 1 篇、友链 3 条
- **完整后台** —— 栏目管理、内容管理、导航管理、自定义内容模型、询盘管理、表单、模板与标签、站点设置
- **一份标签手册** —— 前台 `/manual.html` 与 `docs/wzCMS-标签开发手册.md`

## 二、快速开始（本地跑起来）

```bash
# 1. 建库
mysql -u root -p -e "CREATE DATABASE wzcms DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. 导数据（结构 + 示例数据）
mysql -u root -p wzcms < database.sql

# 3. 改数据库配置
#    php/config.php 里改这 4 行，或用环境变量覆盖
#    DB_HOST / DB_PORT / DB_NAME / DB_USER / DB_PASS

# 4. 起服务
php -S 127.0.0.1:8000 php/router.php
```

打开：

| 地址 | 说明 |
| --- | --- |
| http://127.0.0.1:8000/ | 前台首页 |
| http://127.0.0.1:8000/manual.html | 标签说明书（模板怎么写） |
| http://127.0.0.1:8000/admin/ | 管理后台 |

**默认后台账号：`admin`** —— 仓库里**不提供初始口令**（公开仓库不存放任何可用凭据）。导入数据库后，用一条命令设置你自己的口令：

```bash
php php/tools/set_admin_password.php 你的新口令
```

> ⚠ **部署后必做的三件事**
>
> 1. 设置后台口令（上面那条命令）
> 2. 设置数据库口令：`php/config.php` 里 `DB_PASS` 默认为空，请自行填写；更推荐用环境变量注入，密码就不进代码库：
>    ```bash
>    export DB_NAME=wzcms DB_USER=wzcms DB_PASS='你的数据库密码'
>    ```
> 3. 删掉服务器上的 `database.sql`（它只用于初始化，装完即可移除）

> 只想要空库、不要示例数据：改用 `php/sql/schema.sql`（只有表结构）。

## 三、部署到服务器

1. 把整个目录传到网站根目录
2. 导入 `database.sql`，或只导 `php/sql/schema.sql` 后自己建数据
3. 改 `php/config.php`（或用环境变量）
4. 确认两件事：
   - **服务器 `.html` 要能跑 PHP**：把 `php-fpm.conf` 里的 `security.limit_extensions` 加上 `.html`
   - **目录可写**：`runtime/` 与 `uploads/` 需要 PHP 进程有写权限
5. Nginx 参考配置：

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
location ~ \.php$ {
    fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

Apache 用户直接用仓库里的 `.htaccess`（已含伪静态与目录保护）。

**Nginx 用户注意**：`.htaccess` 对 Nginx 无效，请在 server 段补上同样的保护规则：

```nginx
location ~ ^/(php|docs|runtime|backup|deploy)/ { deny all; }
location ~* \.(sql|bat|ini|log|sh|ps1|md)$ { deny all; }
location ~ ^/uploads/.*\.(php|phtml|phar)$ { deny all; }
```

## 四、目录结构

```
wzcms/
├─ admin/              后台界面（原生 JS，无构建步骤）
├─ assets/img/         后台与前台共用图标
├─ docs/               标签开发手册（Markdown）
├─ php/
│  ├─ api.php          全部 /api 接口
│  ├─ render.php       前台渲染入口（栏目页 / 详情页）
│  ├─ router.php       本地开发用的内置服务器路由
│  ├─ config.php       数据库与站点配置
│  ├─ upgrade.php      升级脚本（补列、归档旧表）
│  ├─ lib/             模板引擎与标签库（tags.php / tpl.php / helpers.php）
│  ├─ sql/             schema.sql（表结构）、demo_data.sql（示例数据）
│  └─ tools/           文件完整性自检工具
├─ templates/demo/     ★ 唯一的模板包（后台「模板与标签」里可切换）
├─ uploads/            后台上传目录（默认只放图片，已做脚本拦截）
├─ runtime/            模板编译缓存（可随时删，会自动重建）
├─ database.sql        完整数据库（结构 + 示例数据）
└─ .htaccess           Apache 伪静态与安全规则
```

## 五、模板标签速查

模板是纯 HTML，不写 PHP，只写标签。**标签里的花括号和方括号在编辑器里要写成实体**
（`{` → `&#123;`，`}` → `&#125;`，`[` → `&#91;`，`]` → `&#93;`），否则会被当成真标签执行。

```html
<!-- 站点信息 -->
{wzcms:site_name}  {wzcms:phone}  {wzcms:email}

<!-- 导航 -->
{wzcms:nav}
  <li><a href="[nav:url]">[nav:name]</a></li>
{/wzcms:nav}
<!-- 排除某一项：exclude 按名称，excludeid 按 ID -->
{wzcms:nav exclude="首页"}

<!-- 栏目 -->
{wzcms:catlist type=news}
  <a href="[cat:url]">[cat:name] <em>[cat:count]</em></a>
{/wzcms:catlist}

<!-- 内容列表：type 不写就跟随当前栏目，cat 不写就只取本栏目 -->
{wzcms:list paged=1 num=9}
  <a href="[list:url]">[list:title]</a>
  <p>[list:summary len=60]</p>
{/wzcms:list}
{wzcms:pager}

<!-- 详情 -->
{wzcms:detail}
  <h1>[detail:title]</h1>
  <div class="prose">[detail:content]</div>
{/wzcms:detail}

<!-- 当前栏目（共用模板时用它区分是哪个栏目） -->
{wzcms:cat_title}  {wzcms:cat_url}  {wzcms:cat_custom_desc}
[curcat:name]  [curcat:url]  [curcat:count]

<!-- 条件 -->
{wzcms:if item.image}<img src="[list:image]">{/wzcms:if}
{wzcms:if [nav:name] != '首页'}…{/wzcms:if}

<!-- 询盘表单 -->
{wzcms:form}
```

完整说明看前台 `/manual.html` 或 `docs/wzCMS-标签开发手册.md`。

## 六、几个设计要点

- **栏目与内容模型分离**：栏目只管分类与地址，一个栏目绑一个内容模型；多个栏目可以共用同一个模板（后台给栏目选「列表页模板 / 详情页模板」即可）。
- **统一地址规则**：栏目 `/标识/`，内容 `/标识/编号`；旧地址（`/news/1.html` 之类）自动 301 到新地址。
- **三套 SEO**：站点默认 → 栏目 SEO → 单条内容 SEO，优先级依次下降；「栏目文案」是给模板正文用的自定义标题描述，与 SEO 互不干扰。
- **通用模板**：不指定模板的自建模型栏目，会自动落到 `list.html` / `show.html` 两个通用模板上。
- **自定义内容模型**：在「导航栏目 → 新建」时选「＋ 新建内容模型」，可自定义名称、标识、图标与启用字段（简介 / 正文 / 要点 / 价格 / 图片 / 推荐 …）。

## 七、常用命令

```bash
# 清模板编译缓存（改了模板没生效时）
rm -f runtime/tpl/*.php

# 升级脚本（补列、归档旧表）
php php/upgrade.php

# 文件完整性自检（防篡改）
php php/tools/integrity.php init    # 首次建立基线
php php/tools/integrity.php check   # 之后定期比对
```

## 八、安全建议

- **仓库里不含任何可用口令**：数据库口令默认留空；后台账号只有用户名，初始口令不随仓库提供，导入后用 `php/tools/set_admin_password.php` 设置
- 部署后建议按这个顺序做：改后台口令 → 填数据库口令 → 删掉 `database.sql`（或改成不含口令的版本）→ 建文件完整性基线
- `uploads/` 已用 `.htaccess` 禁止脚本执行；Nginx 环境请自行加 `location ~ ^/uploads/.*\.(php|phtml|phar)$ { deny all; }`
- 上线后跑一次 `php php/tools/integrity.php init` 建立基线

## 九、许可

代码可自由用于学习与二次开发；示例内容、站点信息均为虚构数据，可随意替换。
