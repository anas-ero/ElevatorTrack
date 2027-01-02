import React, { useEffect, useState } from 'react';
import { LayoutDashboard, Building2, Cable, ClipboardCheck, AlertTriangle, ShieldCheck, Wrench, UserRound, LogOut, Plus, Search, RefreshCw } from 'lucide-react';
import Users from './pages/Users.jsx';

const roleLabels = { ROLE_ADMIN:'Responsable d’exploitation', ROLE_TECHNICIEN:'Technicien de maintenance', ROLE_USER:'Utilisateur enregistré' };
const menu = [
  {id:'dashboard',label:'Tableau de bord',icon:LayoutDashboard},
  {id:'lifts',label:'Ascenseurs',icon:Cable},
  {id:'buildings',label:'Immeubles',icon:Building2},
  {id:'inspections',label:'Inspections',icon:ClipboardCheck},
  {id:'breakdowns',label:'Pannes',icon:AlertTriangle}
];
const endpoint={lifts:'/api/ascenseurs',buildings:'/api/immeubles',inspections:'/api/inspections',breakdowns:'/api/pannes'};
const labels={lifts:'Ascenseurs',buildings:'Immeubles',inspections:'Inspections',breakdowns:'Pannes'};
const empty={lifts:{numeroSerie:'',marque:'',chargeMaximale:'',dateMiseEnService:'',immeubleId:''},buildings:{adresse:'',nombreEtages:''},inspections:{ascenseurId:'',dateInspection:new Date().toISOString().slice(0,10),resultat:'CONFORME',observations:''},breakdowns:{ascenseurId:'',description:''}};

function Dashboard({api}) {
  const [stats,setStats]=useState(null);
  useEffect(()=>{api('/api/dashboard').then(setStats).catch(()=>setStats({error:true}));},[]);
  const cards=[['Ascenseurs',stats?.ascenseurs,'Enregistrés'],['Immeubles',stats?.immeubles,'Référencés'],['Inspections à renouveler',stats?.inspections,'Échéance annuelle dépassée'],['Pannes ouvertes',stats?.pannesOuvertes,'À traiter']];
  return <><header className="topbar"><div><span className="eyebrow">VUE GÉNÉRALE</span><h1>Tableau de bord</h1></div></header><section className="welcome-card"><div><p className="eyebrow">GESTION DU PARC</p><h2>Bienvenue sur ElevatorTrack</h2><p>Suivez les équipements, les inspections et les interventions.</p></div></section><section className="stat-grid">{cards.map(([label,value,sub])=><article className="stat-card" key={label}><span className="stat-title">{label}</span><strong>{value??'—'}</strong><span className="muted">{stats?.error?'Impossible de charger les données':sub}</span></article>)}</section><section className="panel"><h3>Suivi de maintenance</h3><p>Les indicateurs sont calculés à partir des inspections et des pannes enregistrées dans le système.</p></section></>;
}

function Module({kind,api}) {
  const [rows,setRows]=useState([]),[buildings,setBuildings]=useState([]),[lifts,setLifts]=useState([]),[form,setForm]=useState(empty[kind]),[q,setQ]=useState(''),[message,setMessage]=useState(''),[busy,setBusy]=useState(false);
  const load=async()=>{const data=await api(endpoint[kind]+(kind==='lifts'&&q?'?q='+encodeURIComponent(q):''));setRows(data);};
  useEffect(()=>{load().catch(e=>setMessage(e.message));if(kind==='lifts')api(endpoint.buildings).then(setBuildings).catch(()=>{});if(kind==='inspections'||kind==='breakdowns')api(endpoint.lifts).then(setLifts).catch(()=>{});},[kind]);
  const change=(e)=>setForm({...form,[e.target.name]:e.target.value});
  const submit=async(e)=>{e.preventDefault();setBusy(true);setMessage('');try{await api(endpoint[kind],{method:'POST',body:JSON.stringify(form)});setForm(empty[kind]);await load();setMessage('Enregistrement effectué.');}catch(err){setMessage(err.message);}finally{setBusy(false);}};
  const remove=async(id)=>{if(!window.confirm('Confirmer la suppression ?'))return;try{await api(endpoint[kind]+'/'+id,{method:'DELETE'});await load();}catch(e){setMessage(e.message);}};
  const status=async(id,statut)=>{try{await api('/api/pannes/'+id,{method:'PATCH',body:JSON.stringify({statut})});await load();}catch(e){setMessage(e.message);}};
  const fields={
    buildings:<><label>Adresse<input name="adresse" value={form.adresse} onChange={change} required /></label><label>Nombre d’étages<input type="number" min="0" name="nombreEtages" value={form.nombreEtages} onChange={change} required /></label></>,
    lifts:<><label>Numéro de série<input name="numeroSerie" value={form.numeroSerie} onChange={change} required /></label><label>Marque<input name="marque" value={form.marque} onChange={change} required /></label><label>Charge maximale (kg)<input type="number" min="1" name="chargeMaximale" value={form.chargeMaximale} onChange={change} required /></label><label>Mise en service<input type="date" name="dateMiseEnService" value={form.dateMiseEnService} onChange={change} required /></label><label>Immeuble<select name="immeubleId" value={form.immeubleId} onChange={change} required><option value="">Choisir un immeuble</option>{buildings.map(b=><option value={b.id} key={b.id}>{b.adresse}</option>)}</select></label></>,
    inspections:<><label>Ascenseur<select name="ascenseurId" value={form.ascenseurId} onChange={change} required><option value="">Choisir</option>{lifts.map(a=><option value={a.id} key={a.id}>{a.numeroSerie} — {a.marque}</option>)}</select></label><label>Date d’inspection<input type="date" name="dateInspection" value={form.dateInspection} onChange={change} required /></label><label>Résultat<select name="resultat" value={form.resultat} onChange={change}><option value="CONFORME">Conforme</option><option value="ARRET_IMMEDIAT">Arrêt immédiat</option><option value="INSPECTION_IMMINENTE">Inspection imminente</option></select></label><label>Observations<input name="observations" value={form.observations} onChange={change}/></label></>,
    breakdowns:<><label>Ascenseur<select name="ascenseurId" value={form.ascenseurId} onChange={change} required><option value="">Choisir</option>{lifts.map(a=><option value={a.id} key={a.id}>{a.numeroSerie} — {a.marque}</option>)}</select></label><label>Description<input name="description" value={form.description} onChange={change} required /></label></>
  };
  const headers={buildings:['Adresse','Nombre d’étages','Action'],lifts:['N° série','Marque','Charge','Mise en service','Immeuble','Action'],inspections:['Ascenseur','Date','Prochaine inspection','Résultat','Observations'],breakdowns:['Ascenseur','Description','Signalement','Statut','Action']};
  return <><header className="topbar"><div><span className="eyebrow">GESTION DU PARC</span><h1>{labels[kind]}</h1></div><button className="secondary-button" onClick={()=>load()}><RefreshCw size={15}/> Actualiser</button></header>
    <section className="panel"><h3>Ajouter {kind==='lifts'?'un ascenseur':kind==='buildings'?'un immeuble':kind==='inspections'?'une inspection':'une panne'}</h3><form className="user-form" onSubmit={submit}>{fields[kind]}<button disabled={busy}><Plus size={16}/>{busy?'Enregistrement…':'Ajouter'}</button></form>{message&&<p className="form-message">{message}</p>}</section>
    {kind==='lifts'&&<div className="search-row"><Search size={17}/><input placeholder="Rechercher par série, marque ou adresse…" value={q} onChange={e=>setQ(e.target.value)}/><button className="secondary-button" onClick={()=>load()}>Rechercher</button></div>}
    <section className="panel table-wrap"><h3>Liste des {labels[kind].toLowerCase()}</h3><table><thead><tr>{headers[kind].map(h=><th key={h}>{h}</th>)}</tr></thead><tbody>{rows.map(row=><tr key={row.id}>{kind==='buildings'?<><td>{row.adresse}</td><td>{row.nombreEtages}</td><td><button className="danger-link" onClick={()=>remove(row.id)}>Supprimer</button></td></>:kind==='lifts'?<><td>{row.numeroSerie}</td><td>{row.marque}</td><td>{row.chargeMaximale} kg</td><td>{row.dateMiseEnService}</td><td>{row.immeuble?.adresse}</td><td><button className="danger-link" onClick={()=>remove(row.id)}>Supprimer</button></td></>:kind==='inspections'?<><td>{row.numeroSerie}</td><td>{row.dateInspection}</td><td>{row.prochaineInspection}</td><td><span className={'status '+(row.resultat==='CONFORME'?'good':row.resultat==='ARRET_IMMEDIAT'?'bad':'warning')}>{row.resultat==='CONFORME'?'Conforme':row.resultat==='ARRET_IMMEDIAT'?'Arrêt immédiat':'Inspection imminente'}</span></td><td>{row.observations||'—'}</td></>:<><td>{row.numeroSerie}</td><td>{row.description}</td><td>{new Date(row.dateSignalement).toLocaleDateString('fr-FR')}</td><td><select value={row.statut} onChange={e=>status(row.id,e.target.value)}><option value="OUVERTE">Ouverte</option><option value="EN_COURS">En cours</option><option value="RESOLUE">Résolue</option></select></td><td><button className="danger-link" onClick={()=>remove(row.id)}>Supprimer</button></td></>}</tr>)}{rows.length===0&&<tr><td colSpan={headers[kind].length}>Aucun enregistrement pour le moment.</td></tr>}</tbody></table></section>
  </>;
}

export default function App({userName,roles,csrfToken,apiCsrfToken}) {
  const role=roles.includes('ROLE_ADMIN')?'ROLE_ADMIN':roles.includes('ROLE_TECHNICIEN')?'ROLE_TECHNICIEN':'ROLE_USER';
  const [page,setPage]=useState('dashboard');
  const api=async(url,options={})=>{const response=await fetch(url,{...options,headers:{'Content-Type':'application/json',...(options.headers||{}),...(options.method&&options.method!=='GET'?{'X-CSRF-TOKEN':apiCsrfToken}:{})}});const data=await response.json().catch(()=>({}));if(!response.ok)throw new Error(data.error||data.message||'Une erreur est survenue.');return data;};
  if(window.location.pathname==='/users'&&role==='ROLE_ADMIN')return <div className="app-shell"><aside className="sidebar"><a className="brand" href="/">ElevatorTrack</a><p className="sidebar-label">MENU PRINCIPAL</p><a className="nav-link" href="/">Tableau de bord</a><a className="nav-link active" href="/users">Utilisateurs</a><div className="sidebar-bottom"><a className="nav-link" href="/logout"><LogOut size={17}/> Déconnexion</a></div></aside><Users csrfToken={csrfToken}/></div>;
  const Icon=role==='ROLE_ADMIN'?ShieldCheck:role==='ROLE_TECHNICIEN'?Wrench:UserRound;
  return <div className="app-shell"><aside className="sidebar"><a className="brand" href="/">ElevatorTrack</a><p className="sidebar-label">MENU PRINCIPAL</p>{menu.map(item=>{const I=item.icon;return <button key={item.id} className={'nav-link nav-button '+(page===item.id?'active':'')} onClick={()=>setPage(item.id)}><I size={17}/>{item.label}</button>;})}{role==='ROLE_ADMIN'&&<a className="nav-link" href="/users">Utilisateurs</a>}<div className="sidebar-bottom"><a className="nav-link" href="/logout"><LogOut size={17}/> Déconnexion</a></div></aside><main className="main-content"><div className="profile top-profile"><span>{userName}</span><span className="role-pill"><Icon size={15}/>{roleLabels[role]}</span></div>{page==='dashboard'?<Dashboard api={api}/>:<Module key={page} kind={page} api={api}/>}</main></div>;
}
