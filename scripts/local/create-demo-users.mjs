#!/usr/bin/env node
// Creates the demo accounts from apps/api/database/seeders/demo/accounts.json
// in a LOCAL Supabase Auth, with confirmed emails, so they can sign in.
// Existing accounts are left unchanged. Refuses non-local Supabase URLs.
//
//   SUPABASE_URL=http://127.0.0.1:54321 SUPABASE_SERVICE_ROLE_KEY=<local key from `supabase status`> \
//     node scripts/local/create-demo-users.mjs
//
// DEMO_PASSWORD overrides the default demo password.
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'

const url = (process.env.SUPABASE_URL ?? '').replace(/\/$/, '')
const key = process.env.SUPABASE_SERVICE_ROLE_KEY ?? ''
const password = process.env.DEMO_PASSWORD ?? 'Demo12345!'

const host = (() => {
  try {
    return new URL(url).hostname
  } catch {
    return ''
  }
})()
if (!['127.0.0.1', 'localhost'].includes(host)) {
  console.error('SUPABASE_URL must point at a local Supabase (127.0.0.1 or localhost). Demo accounts are never created in hosted projects.')
  process.exit(1)
}
if (!key) {
  console.error('Set SUPABASE_SERVICE_ROLE_KEY to the LOCAL service role key printed by `supabase status`.')
  process.exit(1)
}

const file = fileURLToPath(new URL('../../apps/api/database/seeders/demo/accounts.json', import.meta.url))
const { accounts } = JSON.parse(readFileSync(file, 'utf8'))
const headers = { apikey: key, Authorization: `Bearer ${key}`, 'Content-Type': 'application/json' }

const existing = new Set()
for (let page = 1; ; page++) {
  const response = await fetch(`${url}/auth/v1/admin/users?page=${page}&per_page=200`, { headers })
  if (!response.ok) throw new Error(`Listing users failed: HTTP ${response.status}`)
  const { users } = await response.json()
  users.forEach((user) => existing.add(user.email))
  if (users.length < 200) break
}

for (const account of accounts) {
  if (existing.has(account.email)) {
    console.log(`exists   ${account.email}`)
    continue
  }
  const response = await fetch(`${url}/auth/v1/admin/users`, {
    method: 'POST',
    headers,
    body: JSON.stringify({ email: account.email, password, email_confirm: true, user_metadata: { display_name: account.name } }),
  })
  if (!response.ok) throw new Error(`Creating ${account.email} failed: HTTP ${response.status} ${await response.text()}`)
  console.log(`created  ${account.email}`)
}
console.log(`Done. New accounts use the password ${process.env.DEMO_PASSWORD ? 'from DEMO_PASSWORD' : '"Demo12345!"'}.`)
