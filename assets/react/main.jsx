import React from 'react';
import { createRoot } from 'react-dom/client';
import App from './App.jsx';
import './styles/app.css';

const root = document.getElementById('root');
if (root) {
  createRoot(root).render(
    <React.StrictMode>
      <App
        userName={root.dataset.userName || 'Utilisateur'}
        roles={JSON.parse(root.dataset.userRoles || '[]')}
        csrfToken={root.dataset.csrfToken || ''}
        apiCsrfToken={root.dataset.apiCsrfToken || ''}
      />
    </React.StrictMode>
  );
}
