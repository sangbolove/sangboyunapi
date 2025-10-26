import { describe, it, expect, vi } from 'vitest'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { Sidebar } from '../Sidebar'
import { NavItem, UserRole } from '../../../types'

describe('Sidebar', () => {
  const mockNavigation: NavItem[] = [
    {
      key: 'dashboard',
      label: '总览面板',
      path: '/admin/dashboard',
      icon: 'lucide:layout-dashboard',
    },
    {
      key: 'users',
      label: '用户管理',
      path: '/admin/users',
      icon: 'lucide:users',
      requiredRoles: [UserRole.ADMIN],
    },
  ]

  const mockOnClose = vi.fn()

  it('renders all navigation items', () => {
    render(
      <MemoryRouter>
        <Sidebar
          navigation={mockNavigation}
          isOpen={true}
          onClose={mockOnClose}
        />
      </MemoryRouter>
    )

    expect(screen.getByText('总览面板')).toBeInTheDocument()
    expect(screen.getByText('用户管理')).toBeInTheDocument()
  })

  it('displays the app title', () => {
    render(
      <MemoryRouter>
        <Sidebar
          navigation={mockNavigation}
          isOpen={true}
          onClose={mockOnClose}
        />
      </MemoryRouter>
    )

    expect(screen.getByText('D1 Admin')).toBeInTheDocument()
    expect(screen.getByText('后台管理系统')).toBeInTheDocument()
  })

  it('applies correct classes when sidebar is open', () => {
    const { container } = render(
      <MemoryRouter>
        <Sidebar
          navigation={mockNavigation}
          isOpen={true}
          onClose={mockOnClose}
        />
      </MemoryRouter>
    )

    const aside = container.querySelector('aside')
    expect(aside).toHaveClass('translate-x-0')
  })

  it('applies correct classes when sidebar is closed', () => {
    const { container } = render(
      <MemoryRouter>
        <Sidebar
          navigation={mockNavigation}
          isOpen={false}
          onClose={mockOnClose}
        />
      </MemoryRouter>
    )

    const aside = container.querySelector('aside')
    expect(aside).toHaveClass('-translate-x-full')
  })
})
