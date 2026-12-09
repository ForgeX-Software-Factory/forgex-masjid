export interface AppConfig {
  supabaseUrl: string
  supabasePublishableKey: string
  apiBaseUrl: string
}

/** Returns the public runtime configuration, or the names of missing variables. */
export function readConfig(env: Record<string, string | undefined> = import.meta.env): AppConfig | { missing: string[] } {
  const values = {
    supabaseUrl: env.VITE_SUPABASE_URL?.trim() ?? '',
    supabasePublishableKey: env.VITE_SUPABASE_PUBLISHABLE_KEY?.trim() ?? '',
    apiBaseUrl: (env.VITE_API_BASE_URL?.trim() ?? '').replace(/\/+$/, ''),
  }
  const names: Record<keyof AppConfig, string> = {
    supabaseUrl: 'VITE_SUPABASE_URL',
    supabasePublishableKey: 'VITE_SUPABASE_PUBLISHABLE_KEY',
    apiBaseUrl: 'VITE_API_BASE_URL',
  }
  const missing = (Object.keys(values) as (keyof AppConfig)[]).filter((key) => values[key] === '').map((key) => names[key])

  return missing.length > 0 ? { missing } : values
}
