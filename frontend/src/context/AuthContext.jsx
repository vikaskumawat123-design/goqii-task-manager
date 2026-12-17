import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { api } from '../api/client';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  const refreshUser = useCallback(async () => {
    try {
      const response = await api.get('/auth/me');
      setUser(response?.data?.user || null);
    } catch {
      setUser(null);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    const handleUnauthorized = () => setUser(null);
    window.addEventListener('goqii:unauthorized', handleUnauthorized);
    return () => window.removeEventListener('goqii:unauthorized', handleUnauthorized);
  }, []);

  useEffect(() => { refreshUser(); }, [refreshUser]);

  const login = useCallback(async (credentials) => {
    const response = await api.post('/auth/login', credentials);
    setUser(response?.data?.user || null);
    return response;
  }, []);

  const register = useCallback((details) => api.post('/auth/register', details), []);

  const logout = useCallback(async () => {
    try { await api.post('/auth/logout', {}); } finally { setUser(null); }
  }, []);

  const value = useMemo(() => ({ user, loading, login, logout, register, refreshUser }), [user, loading, login, logout, register, refreshUser]);
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const value = useContext(AuthContext);
  if (!value) throw new Error('useAuth must be used inside AuthProvider.');
  return value;
}
