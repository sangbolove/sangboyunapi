import { describe, it, expect, beforeEach } from 'vitest'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { AdminLayout } from '../AdminLayout'
import { AuthProvider } from '../../contexts/AuthContext'
import { User, UserRole } from '../../types'

describe('AdminLayout', () => {
  const mockAdminUser: User = {
    id: '1',
    username: 'admin',
    email: 'admin@example.com',
    role: UserRole.ADMIN,
  }

  beforeEach(() => {
    localStorage.setItem('user', JSON.stringify(mockAdminUser))
  })

  it('renders topbar and sidebar', () => {
    render(
      <MemoryRouter initialEntries={['/admin/dashboard']}>
        <AuthProvider>
          <AdminLayout />
        </AuthProvider>
      </MemoryRouter>
    )

    expect(screen.getByText('后台管理')).toBeInTheDocument()
    expect(screen.getByText('D1 Admin')).toBeInTheDocument()
  })

  it('renders user information in topbar', () => {
    render(
      <MemoryRouter initialEntries={['/admin/dashboard']}>
        <AuthProvider>
          <AdminLayout />
        </AuthProvider>
      </MemoryRouter>
    )

    expect(screen.getByText('admin')).toBeInTheDocument()
  })

  it('filters navigation based on user role', () => {
    const editorUser: User = {
      id: '2',
      username: 'editor',
      email: 'editor@example.com',
      role: UserRole.EDITOR,
    }
    localStorage.setItem('user', JSON.stringify(editorUser))

    render(
      <MemoryRouter initialEntries={['/admin/dashboard']}>
        <AuthProvider>
          <AdminLayout />
        </AuthProvider>
      </MemoryRouter>
    )

    expect(screen.queryByText('系统设置')).not.toBeInTheDocument()
    expect(screen.queryByText('用户管理')).not.toBeInTheDocument()
  })
})
