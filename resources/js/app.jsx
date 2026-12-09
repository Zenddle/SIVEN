import { createRoot } from 'react-dom/client';

import AdminDashboard from './admin/AdminDashboard';
import PosPage from './pos/PosPage';

const container = document.getElementById('app');

if (container) {
    const page = container.dataset.page;
    const user = JSON.parse(container.dataset.user ?? '{}');
    const csrfToken = container.dataset.csrf ?? '';
    const statusMessage = container.dataset.status ?? '';

    createRoot(container).render(
        page === 'admin' ? (
            <AdminDashboard user={user} csrfToken={csrfToken} statusMessage={statusMessage} />
        ) : (
            <PosPage user={user} csrfToken={csrfToken} />
        ),
    );
}
