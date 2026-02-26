import { createContext, useState, type ReactNode } from 'react'
import { type AuthContextType, type User, UserRole } from '../types'

export const AuthContext = createContext<AuthContextType | undefined>(undefined)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(() => {
    if (typeof window === 'undefined') {
      return null
    }
    const storedUser = window.localStorage.getItem('user')
    return storedUser ? JSON.parse(storedUser) : null
  })

  const login = async (username: string, password: string) => {
    const mockUser: User = {
      id: '1',
      username,
      email: `${username}@example.com`,
      role: password === 'admin' ? UserRole.ADMIN : UserRole.EDITOR,
      avatar: `https://ui-avatars.com/api/?name=${username}`,
    }
    setUser(mockUser)
    if (typeof window !== 'undefined') {
      window.localStorage.setItem('user', JSON.stringify(mockUser))
    }
  }

  const logout = () => {
    setUser(null)
    if (typeof window !== 'undefined') {
      window.localStorage.removeItem('user')
    }
  }

  return (
    <AuthContext.Provider
      value={{
        user,
        isAuthenticated: !!user,
        login,
        logout,
      }}
    >
      {children}
    </AuthContext.Provider>
  )
}
