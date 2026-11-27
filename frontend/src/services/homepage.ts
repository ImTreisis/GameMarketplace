import type { HomepageData } from '../types/homepage'

export async function fetchHomepage(): Promise<HomepageData> {
  const response = await fetch('/api/homepage', {
    headers: { Accept: 'application/json' },
  })

  if (!response.ok) {
    throw new Error(`The marketplace could not load (HTTP ${response.status}).`)
  }

  return response.json() as Promise<HomepageData>
}
