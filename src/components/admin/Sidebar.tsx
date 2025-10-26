import { NavLink } from 'react-router-dom'
import {
  LayoutDashboard,
  LineChart,
  Users,
  Files,
  Settings,
  FileText,
} from 'lucide-react'
import { NavItem } from '../../types'

interface SidebarProps {
  navigation: NavItem[]
  isOpen: boolean
  onClose: () => void
}

export function Sidebar({ navigation, isOpen, onClose }: SidebarProps) {
  return (
    <>
      {isOpen && (
        <div
          className="fixed inset-0 bg-black/50 z-20 lg:hidden"
          onClick={onClose}
        />
      )}

      <aside
        className={`fixed lg:static inset-y-0 left-0 z-30 w-64 bg-surface border-r border-border transition-transform duration-300 ease-in-out ${
          isOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
        }`}
      >
        <div className="flex flex-col h-full">
          <div className="px-4 py-6 border-b border-border">
            <h1 className="text-2xl font-bold text-primary">D1 Admin</h1>
            <p className="text-xs text-slate-500 mt-1">后台管理系统</p>
          </div>

          <nav className="flex-1 overflow-y-auto py-4">
            <ul className="space-y-1 px-3">
              {navigation.map((item) => (
                <li key={item.key}>
                  <NavLink
                    to={item.path}
                    className={({ isActive }) =>
                      `flex items-center gap-3 px-4 py-3 rounded-lg text-sm font-medium transition-all duration-200 ${
                        isActive
                          ? 'bg-primary text-white shadow-md'
                          : 'text-slate-700 hover:bg-muted hover:text-primary'
                      }`
                    }
                    onClick={() => {
                      if (window.innerWidth < 1024) {
                        onClose()
                      }
                    }}
                  >
                    {getIcon(item.icon)}
                    <span>{item.label}</span>
                  </NavLink>
                </li>
              ))}
            </ul>
          </nav>

          <div className="px-4 py-4 border-t border-border">
            <p className="text-xs text-slate-400 text-center">
              Version 1.0.0
            </p>
          </div>
        </div>
      </aside>
    </>
  )
}

function getIcon(icon?: string) {
  const iconClassName = 'w-5 h-5'
  const iconMap: Record<string, JSX.Element> = {
    'lucide:layout-dashboard': (
      <LayoutDashboard className={iconClassName} aria-hidden="true" />
    ),
    'lucide:line-chart': <LineChart className={iconClassName} aria-hidden="true" />,
    'lucide:users': <Users className={iconClassName} aria-hidden="true" />,
    'lucide:files': <Files className={iconClassName} aria-hidden="true" />,
    'lucide:settings': <Settings className={iconClassName} aria-hidden="true" />,
  }

  return (
    iconMap[icon ?? ''] ?? <FileText className={iconClassName} aria-hidden="true" />
  )
}
