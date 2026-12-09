import { Navigate, type RouteObject } from 'react-router'
import { RequireAuth } from '../core/auth/RequireAuth'
import { ar } from '../core/localization/ar'
import { AdminLayout } from '../layouts/AdminLayout'
import { SignInPage } from '../modules/auth/SignInPage'
import { AnnouncementPage } from '../modules/announcements/AnnouncementPage'
import { CompetitionPage } from '../modules/competitions/CompetitionPage'
import { MosqueCreatePage } from '../modules/mosques/MosqueCreatePage'
import { MosqueDetailPage } from '../modules/mosques/MosqueDetailPage'
import { MosqueListPage } from '../modules/mosques/MosqueListPage'
import { PlanPage } from '../modules/ramadan/PlanPage'
import { SeasonPage } from '../modules/ramadan/SeasonPage'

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
      { path: 'seasons/:seasonId', element: <SeasonPage /> },
      { path: 'khatmah-plans/:planId', element: <PlanPage /> },
      { path: 'competitions/:competitionId', element: <CompetitionPage /> },
      { path: 'announcements/:announcementId', element: <AnnouncementPage /> },
      { path: '*', element: <p>{ar.notFound}</p> },
    ],
  },
]
