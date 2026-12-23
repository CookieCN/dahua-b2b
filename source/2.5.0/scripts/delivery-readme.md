# B2B广告询盘单页系统 — 交付文件索引

## 本轮2.0.1更新功能

已按追加授权完成同账号9站接入，Supaglasses排除；清单见delivery/packages/MULTISITE-UPDATER.md（delivery目录内为packages/MULTISITE-UPDATER.md）。公开源为https://raw.githubusercontent.com/CookieCN/dahua-b2b/main/channel。已有站首次接入请用明确版本的hostinger-updater-bootstrap-2.0.1.zip并阅读UPDATER-2.0.1.md；在线签名更新包从公开仓库channel取得，二者不要混用。正式发行私钥不在delivery目录。旧交付包不要仅凭文件名认定为2.0.1。

## packages — 上传包与部署说明

系统更新的首次接入、cURL/缓存要求和恢复见 `packages/docs/UPDATE.md`；`packages/UPDATE-TRUST.example.php` 只是公钥/发行源配置示例，不是已配置的信任文件。已有站点的信任配置和客户数据应保留。

- `hostinger-first-install.zip`：全新网站首次安装使用，保留网站内容，独立创建 admin 和首次改密状态；不沿用本地预览的密码、其他管理员、日志或会话。
- `hostinger-update.zip`：已有网站更新使用，不包含线上账号数据和上传图片。
- `DEPLOY.md`：部署入口说明。
- `DEPLOY-ACCOUNTS.md`：Hostinger 手动安装、升级、登录、备份与换域名的完整说明。

按网站情况选择一个 ZIP。解压后 `public_html` 与 `private` 必须同级；不要把私有目录放进公开目录。已有旧目录名的站点，先按部署说明将原私有目录整体改名并保留数据，再上传升级包。具体操作见 packages 内的部署说明。

## credentials — 当前账号交付信息（仅本地保管）

- `admin-credentials.txt`：管理员初始登录信息。
- `initial-password.txt`：本地初始化时使用的密码配置。

首次安装包的密码以 initial-password.txt 配置为准，打包不会改变本地预览账号。历史问题包保存在 archive，仅供排障，不再用于部署。

这些是初始交付信息；在后台改过密码后，以新密码为准，TXT 不会自动更新。此目录不要上传服务器或发给无关人员。

## archive — 历史方案与备份

- `admin-access.txt`：旧 token 方案的访问记录，现有账号版不再使用它登录。
- `legacy-token-deploy.md`：旧 token 版部署说明，仅供历史参考。
- `token-era-backup/`：账号迁移前的数据备份。
- `hostinger-api-token.txt`：早期代部署预留文件，整理时为空，当前手动上传流程不使用。

历史文件保留原内容，没有删除备份；此目录不上传。

## local — 本地预览运行信息

- `local-preview.json`：本地预览进程与访问地址的记录，不是网站安装文件。
- 本地后台：<http://127.0.0.1:8080/admin/>（仅在本地服务运行时可用）。

## 重新生成上传包

在项目根目录运行 `python scripts/package.py`。ZIP 和部署说明输出到 `delivery/packages/`，并更新本索引；不会把 credentials、archive 或 local 打入上传包。
