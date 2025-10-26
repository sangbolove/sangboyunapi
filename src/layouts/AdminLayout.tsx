import { useState } from 'react'
import { Outlet } from 'react-router-dom'
import { Sidebar } from '../components/admin/Sidebar'
import { Topbar } from '../components/admin/Topbar'
import { adminNavigation } from '../config/navigation'
import { useAuth } from '../hooks/useAuth'

export function AdminLayout() {
  const [sidebarOpen, setSidebarOpen] = useState(false)
  const { user } = useAuth()

  const filteredNavigation = adminNavigation.filter((item) => {
    if (!item.requiredRoles || !user) return true
    return item.requiredRoles.includes(user.role)
  })

  return (
    <div className="flex h-screen overflow-hidden">
      <Sidebar
        navigation={filteredNavigation}
        isOpen={sidebarOpen}
        onClose={() => setSidebarOpen(false)}
      />

      <div className="flex-1 flex flex-col overflow-hidden">
        <Topbar onToggleSidebar={() => setSidebarOpen(!sidebarOpen)} />

        <main className="flex-1 overflow-y-auto p-4 lg:p-6">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
