# 🛡️ DGTTC VERIFY — Guide d'Installation

## Système de Vérification des Documents Administratifs
**Direction Générale des Transports Terrestres et de la Circulation — Côte d'Ivoire**

---

## 📁 Structure du Projet

```
dgttc/
├── index.html          ← Application frontend complète (SPA)
├── database.sql        ← Schéma MySQL + données de démonstration
├── includes/
│   └── api.php         ← API Backend PHP (toutes les routes)
└── README.md
```

---

## 🚀 Installation

### Mode démo (sans serveur)
Ouvrez simplement `index.html` dans un navigateur. Tout fonctionne en local.

### Mode production (avec PHP + MySQL)
1. Importez `database.sql` dans phpMyAdmin
2. Configurez les identifiants DB dans `includes/api.php`
3. Placez le dossier dans `htdocs/` de XAMPP
4. Accédez via `http://localhost/dgttc/`

---

## 🔐 Comptes de connexion (démo)

| Matricule | Mot de passe | Rôle | Zone |
|-----------|-------------|------|------|
| ADM001 | password | Administrateur | Direction Générale |
| AGT001 | password | Agent terrain | Poste Péage Yopougon |
| AGT002 | password | Agent terrain | Contrôle Adjamé |

---

## 📋 Documents vérifiables

### Permis de conduire
| Référence | Titulaire | Statut |
|-----------|-----------|--------|
| PC-2021-045872 | Jean-Baptiste KOUASSI | ✅ Valide |
| PC-2019-012345 | Marie YÉBOUET | ⚠️ Expiré |
| PC-2023-078901 | Ibrahim BAMBA | ✅ Valide |
| PC-2020-099001 | Cécile ASSOUMOU | 🚫 Suspendu |

### Cartes grises
| Immatriculation | Véhicule | Statut |
|----------------|----------|--------|
| AB1234CI | Toyota Corolla 2018 | ✅ Valide |
| CD5678CI | Volkswagen Golf 2013 | ✅ Valide |
| EF9012CI | Hyundai Tucson 2016 | ✅ Valide |
| GH3456CI | Kia Picanto 2009 | 🚫 Suspendu |

### Visites techniques
| Référence | Immat | Statut |
|-----------|-------|--------|
| VT-2024-001122 | AB1234CI | ✅ Valide |
| VT-2022-004455 | CD5678CI | ⚠️ Expiré |
| VT-2024-007788 | EF9012CI | ⚠️ Contre-visite |
| VT-2023-009900 | GH3456CI | ⚠️ Expiré |

### Assurances
| N° Police | Compagnie | Statut |
|-----------|-----------|--------|
| POL-NSIA-2024-00123 | NSIA Assurances | ✅ Valide |
| POL-SAAR-2024-00456 | SAAR CI | ✅ Valide |
| POL-SAHAM-2023-00789 | Saham Assurance | ⚠️ Expiré |
| POL-ALLIANZ-2024-00321 | Allianz CI | 🚫 Suspendu |

---

## 🔍 Modes de vérification

- **Saisie manuelle** : Tapez le numéro du document
- **QR Code / Scan** : Cliquez sur la zone de scan pour simuler
- Les codes QR suivent le format `QR-PC-XXXXXX`, `QR-CG-XXXXXX`, etc.

---

## 🧩 Architecture

```
Frontend (SPA HTML/JS)
    ↕ fetch()
Backend PHP (api.php)
    ↕ PDO
MySQL (dgttc_verif)
```

### Tables MySQL
- `utilisateurs` — agents et administrateurs
- `permis_conduire` — permis de conduire
- `cartes_grises` — immatriculations
- `visites_techniques` — contrôles techniques
- `assurances` — polices d'assurance
- `verifications` — journal d'audit (toutes les vérifs)
- `alertes` — signalements

---

## 📱 Responsive
- Mobile, tablette et desktop supportés
- Sidebar repliable sur mobile

---

© 2025 DGTTC — République de Côte d'Ivoire
