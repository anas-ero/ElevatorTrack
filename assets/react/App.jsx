import React from 'react';
import { ShieldCheck, Wrench, UserRound, LogOut } from 'lucide-react';
import Users from './pages/Users.jsx';

const roleLabels = {
  ROLE_ADMIN: "Responsable d'exploitation",
  ROLE_TECHNICIEN: 'Technicien de maintenance',
  ROLE_USER: 'Utilisateur enregistré'
};

export default function App({ userName, roles, csrfToken }) {
  const role = roles.includes('ROLE_ADMIN')
    ? 'ROLE_ADMIN'
    : roles.includes('ROLE_TECHNICIEN')
      ? 'ROLE_TECHNICIEN'
      : 'ROLE_USER';

  const Icon = role === 'ROLE_ADMIN' ? ShieldCheck : role === 'ROLE_TECHNICIEN' ? Wrench : UserRound;

  if (window.location.pathname === '/users' && role === 'ROLE_ADMIN') {
    return <div className="app-shell"><aside className="sidebar"><a className="brand" href="/">ElevatorTrack</a><p className="sidebar-label">MENU PRINCIPAL</p><a className="nav-link" href="/">Tableau de bord</a><a className="nav-link active" href="/users">Utilisateurs</a><div className="sidebar-bottom"><a className="nav-link" href="/logout"><LogOut size={17}/> Déconnexion</a></div></aside><Users csrfToken={csrfToken}/></div>;
  }

  return (
    <div className="app-shell">
      <aside className="sidebar">
        <a className="brand" href="/">ElevatorTrack</a>
        <p className="sidebar-label">MENU PRINCIPAL</p>
        <a className="nav-link active" href="/">Tableau de bord</a>
        {role === 'ROLE_ADMIN' && <a className="nav-link" href="/users">Utilisateurs</a>}
        {role !== 'ROLE_USER' && <><a className="nav-link" href="/immeubles">Immeubles</a><a className="nav-link" href="/ascenseurs">Ascenseurs</a><a className="nav-link" href="/inspections">Inspections</a></>}
        <a className="nav-link" href="/pannes">{role === 'ROLE_USER' ? 'Mes signalements' : 'Pannes'}</a>
        <div className="sidebar-bottom"><a className="nav-link" href="/logout"><LogOut size={17}/> Déconnexion</a></div>
      </aside>
      <main className="main-content">
        <header className="topbar"><div><span className="eyebrow">ESPACE DE TRAVAIL</span><h1>Tableau de bord</h1></div><div className="profile"><span>{userName}</span><span className="avatar">{userName.charAt(0).toUpperCase()}</span></div></header>
        <section className="welcome-card">
          <div><p className="eyebrow">BIENVENUE</p><h2>Bonjour, {userName}</h2><p>Voici votre espace ElevatorTrack.</p></div>
          <div className="role-pill"><Icon size={17}/>{roleLabels[role]}</div>
        </section>
        <section className="stat-grid">
          <article className="stat-card"><span className="stat-title">Parc d'ascenseurs</span><strong>—</strong><span className="muted">Données à connecter</span></article>
          <article className="stat-card"><span className="stat-title">Inspections</span><strong>—</strong><span className="muted">Données à connecter</span></article>
          <article className="stat-card"><span className="stat-title">Pannes</span><strong>—</strong><span className="muted">Données à connecter</span></article>
        </section>
        <section className="panel"><h3>Votre espace est prêt à être configuré</h3><p>La connexion, l'inscription sécurisée et les permissions par rôle sont en place. Les modules métier seront ajoutés dans les prochaines étapes.</p></section>
      </main>
    </div>
  );
}
