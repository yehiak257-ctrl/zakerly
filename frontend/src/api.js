// كل الطلبات للـ backend بتعدي من هنا: الـ URL والـ token في مكان واحد.
export const BASE = 'http://localhost:8000/api/v1'

export const getToken = () => localStorage.getItem('token')

export function setToken(token) {
  if (token) localStorage.setItem('token', token)
  else localStorage.removeItem('token')
}

export async function api(path, options = {}) {
  const headers = { Accept: 'application/json', ...options.headers }
  if (!(options.body instanceof FormData)) headers['Content-Type'] = 'application/json'
  if (getToken()) headers.Authorization = `Bearer ${getToken()}`

  const res = await fetch(BASE + path, { ...options, headers })
  const data = await res.json().catch(() => null)
  if (res.status === 401 && getToken()) {
    setToken(null)
    window.location.hash = '#/login'
    window.location.reload()
  }
  if (!res.ok) throw { status: res.status, data }
  return data
}
