import { describe, expect, it } from 'vitest'
import { mosque, user } from '../../test/harness'
import { ApiError } from '../api/ApiError'
import { describeError } from '../api/describeError'
import { ar } from '../localization/ar'
import { availableStatusChanges, canEditProfile } from './permissions'

describe('permissions', () => {
  it('lets staff with mosque.update edit only pending or active mosques', () => {
    const staff = user()
    expect(canEditProfile(mosque(), staff)).toBe(true)
    expect(canEditProfile(mosque({ status: 'suspended' }), staff)).toBe(false)
    expect(canEditProfile(mosque({ my_permissions: ['khatmah.manage'] }), staff)).toBe(false)
  })

  it('never allows editing archived mosques, even for platform admins', () => {
    expect(canEditProfile(mosque({ status: 'archived' }), user({ is_platform_admin: true }))).toBe(false)
  })

  it('offers status changes only to platform admins, following the lifecycle', () => {
    expect(availableStatusChanges(mosque(), user())).toEqual([])
    expect(availableStatusChanges(mosque({ status: 'pending' }), user({ is_platform_admin: true }))).toEqual(['active', 'archived'])
    expect(availableStatusChanges(mosque({ status: 'archived' }), user({ is_platform_admin: true }))).toEqual([])
  })
})

describe('describeError', () => {
  it('keeps 401 and 403 distinct and maps rule conflicts', () => {
    expect(describeError(new ApiError(401, 'UNAUTHENTICATED', ''))).toBe(ar.errors.unauthenticated)
    expect(describeError(new ApiError(403, 'FORBIDDEN', ''))).toBe(ar.errors.forbidden)
    expect(describeError(new ApiError(409, 'MEMBERSHIP_EXISTS', ''))).toBe(ar.errors.MEMBERSHIP_EXISTS)
    expect(describeError(new Error('boom'))).toBe(ar.errors.generic)
  })
})
