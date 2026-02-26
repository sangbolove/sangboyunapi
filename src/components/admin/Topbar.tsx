import { Menu, Moon, Sun, UserRound } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useAuth } from '../../hooks/useAuth'

interface TopbarProps {
  onToggleSidebar: () => void
}

export function Topbar({ onToggleSidebar }: TopbarProps) {
  const { user, logout } = useAuth()
  const [theme, setTheme] = useState<'light' | 'dark'>(() =>
    window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
  )

  useEffect(() => {
    document.documentElement.dataset.theme = theme
  }, [theme])

  const toggleTheme = () => {
    setTheme((prev) => (prev === 'light' ? 'dark' : 'light'))
  }

  return (
    <header className="h-16 border-b border-border bg-surface flex items-center justify-between px-4 lg:px-6">
      <div className="flex items-center gap-4">
        <button
          type="button"
          className="lg:hidden inline-flex items-center justify-center p-2 rounded-lg border border-border text-slate-600"
          onClick={onToggleSidebar}
          aria-label="打开导航菜单"
        >
          <Menu className="w-5 h-5" />
        </button>
        <div>
          <p className="text-xs text-slate-400 uppercase tracking-wider">
            后台管理
          </p>
          <h2 className="text-lg font-semibold text-slate-700">
            {user?.role === 'admin' ? '管理员控制台' : '内容管理工作台'}
          </h2>
        </div>
      </div>

      <div className="flex items-center gap-3">
        <button
          type="button"
          onClick={toggleTheme}
          className="p-2 rounded-lg border border-border text-slate-600 hover:text-primary transition"
          aria-label="切换主题"
        >
          {theme === 'light' ? (
            <Moon className="w-4 h-4" />
          ) : (
            <Sun className="w-4 h-4" />
          )}
        </button>

        <div className="h-8 w-px bg-border" aria-hidden="true" />

        <div className="flex items-center gap-3">
          <div className="h-10 w-10 rounded-full bg-primary/10 flex items-center justify-center text-primary">
            {user?.avatar ? (
              <img
                src={user.avatar}
                alt={user.username}
                className="h-10 w-10 rounded-full object-cover"
              />
            ) : (
              <UserRound className="w-5 h-5" />
            )}
          </div>
          <div className="text-sm">
            <p className="font-medium text-slate-700">{user?.username ?? '访客'}</p>
            <p className="text-xs text-slate-400">
              角色：{user?.role === 'admin' ? '管理员' : '编辑'}
            </p>
          </div>
          <button
            type="button"
            onClick={logout}
            className="text-xs font-medium text-primary hover:text-primary/80"
          >
            退出
          </button>
        </div>
      </div>
    </header>
  )
}
