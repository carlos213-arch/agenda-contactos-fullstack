let cachedApiUrl = null

export async function getApiUrl() {
  if (cachedApiUrl) return cachedApiUrl

  const response = await fetch('./config.json', { cache: 'no-store' })
  if (!response.ok) {
    throw new Error('No se pudo cargar el archivo config.json')
  }

  const config = await response.json()
  if (!config.API_URL) {
    throw new Error('La propiedad API_URL no está definida en config.json')
  }

  cachedApiUrl = config.API_URL.replace(/\/+$/, '')
  return cachedApiUrl
}