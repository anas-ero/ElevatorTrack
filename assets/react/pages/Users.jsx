import React, { useEffect, useState } from 'react';

export default function Users({ csrfToken }) {
  const [users, setUsers] = useState([]);
  const [form, setForm] = useState({ prenom: '', nom: '', email: '', password: '' });
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  async function loadUsers() {
    const response = await fetch('/api/users', { credentials: 'same-origin' });
    if (!response.ok) throw new Error('Impossible de charger les utilisateurs.');
    setUsers(await response.json());
  }

  useEffect(() => {
    loadUsers().catch((error) => setMessage(error.message));
  }, []);

  function updateField(event) {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }));
  }

  async function createTechnician(event) {
    event.preventDefault();
    setBusy(true);
    setMessage('');
    try {
      const response = await fetch('/api/users', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        body: JSON.stringify(form)
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Création impossible.');
      setForm({ prenom: '', nom: '', email: '', password: '' });
      setMessage('Compte technicien créé avec succès.');
      await loadUsers();
    } catch (error) {
      setMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <main className="main-content">
      <header className="topbar"><div><span className="eyebrow">ADMINISTRATION</span><h1>Gestion des utilisateurs</h1></div><a className="back-link" href="/">Retour au tableau de bord</a></header>
      <section className="panel user-create-panel">
        <h3>Créer un compte technicien</h3>
        <p>Seul le responsable d'exploitation peut créer les comptes techniciens.</p>
        <form className="user-form" onSubmit={createTechnician}>
          <label>Prénom<input name="prenom" value={form.prenom} onChange={updateField} required /></label>
          <label>Nom<input name="nom" value={form.nom} onChange={updateField} required /></label>
          <label>E-mail<input name="email" type="email" value={form.email} onChange={updateField} required /></label>
          <label>Mot de passe temporaire<input name="password" type="password" minLength="8" value={form.password} onChange={updateField} required /></label>
          <button disabled={busy}>{busy ? 'Création…' : 'Créer le technicien'}</button>
        </form>
        {message && <p className="form-message" role="status">{message}</p>}
      </section>
      <section className="panel user-list-panel">
        <h3>Comptes enregistrés</h3>
        <div className="table-wrap"><table><thead><tr><th>Nom complet</th><th>E-mail</th><th>Rôle</th><th>Statut</th></tr></thead><tbody>
          {users.map((user) => <tr key={user.id}><td>{user.prenom} {user.nom}</td><td>{user.email}</td><td>{user.roles.includes('ROLE_ADMIN') ? 'Admin' : user.roles.includes('ROLE_TECHNICIEN') ? 'Technicien' : 'Utilisateur'}</td><td>{user.actif ? 'Actif' : 'Désactivé'}</td></tr>)}
          {users.length === 0 && <tr><td colSpan="4">Aucun utilisateur trouvé.</td></tr>}
        </tbody></table></div>
      </section>
    </main>
  );
}
