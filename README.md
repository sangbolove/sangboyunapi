# D1 后台管理系统

## 项目简介

D1 后台管理系统是一个基于 React + TypeScript + Tailwind CSS 构建的现代化后台管理框架，提供统一的导航壳、角色权限管理和响应式布局。

## 功能特性

✅ **统一后台布局** - 侧边栏导航 + 顶部状态栏的经典管理后台结构  
✅ **响应式设计** - 适配桌面端和移动端，移动端显示汉堡菜单  
✅ **权限管理** - 基于角色的导航过滤（Admin、Editor、Viewer）  
✅ **主题变量** - 全局 CSS 变量定义主题色，便于定制  
✅ **路由保护** - 未登录自动跳转到登录页  
✅ **高亮当前页** - 导航菜单自动高亮活跃路由  
✅ **单元测试** - 覆盖核心组件和 Hooks

## 技术栈

- **React 18** - 前端框架
- **TypeScript** - 类型安全
- **Vite** - 构建工具
- **Tailwind CSS** - 原子化 CSS 框架
- **React Router** - 路由管理
- **Vitest** - 单元测试
- **Lucide React** - 图标库

## 快速开始

### 安装依赖

```bash
npm install
```

### 开发模式

```bash
npm run dev
```

访问 http://localhost:5173

### 构建生产版本

```bash
npm run build
```

### 运行测试

```bash
npm run test
```

### 类型检查

```bash
npm run typecheck
```

### 代码检查

```bash
npm run lint
```

## 项目结构

```
src/
├── components/
│   └── admin/          # 管理后台组件
│       ├── Sidebar.tsx
│       ├── Topbar.tsx
│       └── __tests__/
├── config/
│   └── navigation.ts   # 导航配置
├── hooks/
│   ├── useAuth.tsx     # 身份验证 Hook
│   └── __tests__/
├── layouts/
│   ├── AdminLayout.tsx # 后台主布局
│   └── __tests__/
├── pages/
│   ├── admin/          # 后台页面
│   ├── auth/           # 认证页面
│   └── public/         # 公开页面
├── types/
│   └── index.ts        # TypeScript 类型定义
├── App.tsx
├── main.tsx
└── index.css
```

## 使用说明

### 登录

访问 `/login`，输入任意用户名和密码：

- 密码为 `admin` - 以**管理员**身份登录（完整权限）
- 其他密码 - 以**编辑**身份登录（受限权限）

### 导航配置

编辑 `src/config/navigation.ts` 添加或修改导航项：

```typescript
export const adminNavigation: NavItem[] = [
  {
    key: 'dashboard',
    label: '总览面板',
    path: '/admin/dashboard',
    icon: 'lucide:layout-dashboard',
    requiredRoles: [UserRole.ADMIN, UserRole.EDITOR],
  },
  // 更多导航项...
]
```

### 权限控制

在导航配置中使用 `requiredRoles` 字段限制访问：

```typescript
{
  key: 'users',
  label: '用户管理',
  path: '/admin/users',
  requiredRoles: [UserRole.ADMIN], // 仅管理员可见
}
```

### 主题定制

修改 `src/index.css` 中的 CSS 变量：

```css
:root {
  --color-primary: 37 99 235;   /* 主题色 */
  --color-surface: 255 255 255; /* 表面背景 */
  --color-border: 203 213 225;  /* 边框色 */
  --color-muted: 226 232 240;   /* 柔和背景 */
  --color-accent: 15 118 110;   /* 强调色 */
}
```

## 验收标准检查

### ✅ /admin 登录后显示统一布局

- 登录后访问 `/admin` 自动跳转到 `/admin/dashboard`
- 显示侧边栏导航和顶部状态栏
- 导航根据当前路由高亮对应菜单项

### ✅ 响应式布局

- 桌面端（≥1024px）：侧边栏固定显示
- 移动端（<1024px）：侧边栏隐藏，通过汉堡菜单打开
- 使用 Tailwind 响应式断点确保无严重破版

### ✅ 主题色继承全局变量

- 使用 CSS 变量 `--color-primary`、`--color-surface` 等
- Tailwind 配置中通过 `rgb(var(--color-primary) / <alpha-value>)` 引用
- 便于主题定制和扩展

### ✅ 单元/快照测试覆盖

- `Sidebar.test.tsx` - 侧边栏组件测试
- `AdminLayout.test.tsx` - 布局组件测试
- `useAuth.test.tsx` - 身份验证 Hook 测试
- 运行 `npm run test` 查看测试结果

## 后续扩展

- [ ] 接入真实 API
- [ ] 完善权限管理系统
- [ ] 添加更多页面功能
- [ ] 集成状态管理（Zustand/Redux）
- [ ] 添加国际化支持
- [ ] 添加数据可视化图表

## License

MIT
