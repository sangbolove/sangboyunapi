# D3 分类管理 CRUD

一个基于 PHP 与 Eloquent ORM 的简易分类管理示例，包含分类的列表、搜索、分页、创建、编辑与删除。

## 快速开始

1. 安装依赖：

   ```bash
   composer install
   ```

2. 启动内置服务器（可选）：

   ```bash
   php -S localhost:8000 -t public
   ```

3. 访问应用：<http://localhost:8000>

## 特性

- 使用 SQLite 存储分类数据，首次运行会自动创建数据库文件与表结构。
- 列表页支持搜索与分页。
- 创建、编辑表单包含基础验证与成功提示。
- 删除操作具备 CSRF 保护与确认对话框。
- 前端样式基于 Tailwind CSS（CDN），使用原生 JavaScript 显示删除确认。
