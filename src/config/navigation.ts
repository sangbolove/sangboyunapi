import { NavItem, UserRole } from '../types'

export const adminNavigation: NavItem[] = [
  {
    key: 'dashboard',
    label: '总览面板',
    path: '/admin/dashboard',
    icon: 'lucide:layout-dashboard',
    requiredRoles: [UserRole.ADMIN, UserRole.EDITOR],
  },
  {
    key: 'analytics',
    label: '数据分析',
    path: '/admin/analytics',
    icon: 'lucide:line-chart',
    requiredRoles: [UserRole.ADMIN, UserRole.EDITOR],
  },
  {
    key: 'users',
    label: '用户管理',
    path: '/admin/users',
    icon: 'lucide:users',
    requiredRoles: [UserRole.ADMIN],
  },
  {
    key: 'content',
    label: '内容发布',
    path: '/admin/content',
    icon: 'lucide:files',
    requiredRoles: [UserRole.ADMIN, UserRole.EDITOR],
  },
  {
    key: 'settings',
    label: '系统设置',
    path: '/admin/settings',
    icon: 'lucide:settings',
    requiredRoles: [UserRole.ADMIN],
  },
]
