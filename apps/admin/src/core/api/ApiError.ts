export type FieldErrors = Record<string, string[]>

/** An API failure in the backend's stable `{ error: { code, message, details } }` shape. */
export class ApiError extends Error {
  readonly status: number
  readonly code: string
  readonly details: FieldErrors

  constructor(status: number, code: string, message: string, details: FieldErrors = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.code = code
    this.details = details
  }

  static network(): ApiError {
    return new ApiError(0, 'NETWORK_ERROR', 'The server could not be reached.')
  }

  static async fromResponse(response: Response): Promise<ApiError> {
    try {
      const body: unknown = await response.json()
      const error = (body as { error?: { code?: unknown; message?: unknown; details?: unknown } }).error

      if (error && typeof error.code === 'string') {
        return new ApiError(
          response.status,
          error.code,
          typeof error.message === 'string' ? error.message : response.statusText,
          isFieldErrors(error.details) ? error.details : {},
        )
      }
    } catch {
      // Not a JSON error body; fall through to a generic error.
    }

    return new ApiError(response.status, 'HTTP_ERROR', response.statusText)
  }
}

function isFieldErrors(value: unknown): value is FieldErrors {
  return (
    typeof value === 'object' &&
    value !== null &&
    Object.values(value).every((messages) => Array.isArray(messages) && messages.every((m) => typeof m === 'string'))
  )
}
