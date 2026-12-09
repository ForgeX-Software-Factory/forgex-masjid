import { Navigate, type RouteObject } from 'react-router'
import { RequireAuth } from '../core/auth/RequireAuth'
import { ar } from '../core/localization/ar'
import { AdminLayout } from '../layouts/AdminLayout'
import { SignInPage } from '../modules/auth/SignInPage'
import { MosqueCreatePage } from '../modules/mosques/MosqueCreatePage'
import { MosqueDetailPage } from '../modules/mosques/MosqueDetailPage'
import { MosqueListPage } from '../modules/mosques/MosqueListPage'

export const routes: RouteObject[] = [
  { path: '/sign-in', element: <SignInPage /> },
  {
    element: (
      <RequireAuth>
        <AdminLayout />
      </RequireAuth>
    ),
    children: [
      { index: true, element: <Navigate to="/mosques" replace /> },
      { path: 'mosques', element: <MosqueListPage /> },
      { path: 'mosques/new', element: <MosqueCreatePage /> },
      { path: 'mosques/:mosqueId', element: <MosqueDetailPage /> },
      { path: '*', element: <p>{ar.notFound}</p> },
    ],
  },
]
