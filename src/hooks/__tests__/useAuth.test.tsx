import { describe, it, expect, beforeEach, afterEach } from 'vitest'
import { renderHook, act } from '@testing-library/react'
import { AuthProvider } from '../../contexts/AuthContext'
import { useAuth } from '../useAuth'
import { UserRole } from '../../types'

describe('useAuth', () => {
  beforeEach(() => {
    localStorage.clear()
  })

  afterEach(() => {
    localStorage.clear()
  })

  it('initializes with null user when no stored user', () => {
    const { result } = renderHook(() => useAuth(), {
      wrapper: AuthProvider,
    })

    expect(result.current.user).toBeNull()
    expect(result.current.isAuthenticated).toBe(false)
  })

  it('loads user from localStorage on init', () => {
    const mockUser = {
      id: '1',
      username: 'test',
      email: 'test@example.com',
      role: UserRole.ADMIN,
    }
    localStorage.setItem('user', JSON.stringify(mockUser))

    const { result } = renderHook(() => useAuth(), {
      wrapper: AuthProvider,
    })

    expect(result.current.user).toEqual(mockUser)
    expect(result.current.isAuthenticated).toBe(true)
  })

  it('logs in user with admin role when password is "admin"', async () => {
    const { result } = renderHook(() => useAuth(), {
      wrapper: AuthProvider,
    })

    await act(async () => {
      await result.current.login('testuser', 'admin')
    })

    expect(result.current.user?.username).toBe('testuser')
    expect(result.current.user?.role).toBe(UserRole.ADMIN)
    expect(result.current.isAuthenticated).toBe(true)
  })

  it('logs in user with editor role when password is not "admin"', async () => {
    const { result } = renderHook(() => useAuth(), {
      wrapper: AuthProvider,
    })

    await act(async () => {
      await result.current.login('testuser', 'password')
    })

    expect(result.current.user?.username).toBe('testuser')
    expect(result.current.user?.role).toBe(UserRole.EDITOR)
    expect(result.current.isAuthenticated).toBe(true)
  })

  it('logs out user and clears localStorage', async () => {
    const { result } = renderHook(() => useAuth(), {
      wrapper: AuthProvider,
    })

    await act(async () => {
      await result.current.login('testuser', 'admin')
    })

    expect(result.current.isAuthenticated).toBe(true)

    act(() => {
      result.current.logout()
    })

    expect(result.current.user).toBeNull()
    expect(result.current.isAuthenticated).toBe(false)
    expect(localStorage.getItem('user')).toBeNull()
  })
})
