<?php
/**
 * DGTTC — Configuration & API Backend
 * Système de vérification des documents administratifs
 */

// ─── Configuration ────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'dgttc_verif');
define('APP_NAME', 'DGTTC Vérification');
define('APP_VERSION', '2.1.0');

// Démarrage session sécurisée
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>7200,'path'=>'/','httponly'=>true,'samesite'=>'Strict']);
    session_start();
}

// ─── Connexion PDO ────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO(
            "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

// ─── Helpers ──────────────────────────────────────────────
function jsonOut(array $data, int $code=200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function requireAuth(): array {
    if (empty($_SESSION['user_id'])) jsonOut(['error'=>'Non authentifié'],401);
    return ['id'=>$_SESSION['user_id'],'role'=>$_SESSION['role']];
}

function logVerif(int $agentId, string $type, string $ref, string $mode, string $resultat, array $details=[]): void {
    try {
        $db = getDB();
        $db->prepare("INSERT INTO verifications (agent_id,type_doc,reference,mode_saisie,resultat,details_json,ip_source) VALUES (?,?,?,?,?,?,?)")
           ->execute([$agentId,$type,$ref,$mode,$resultat,json_encode($details),$_SERVER['REMOTE_ADDR']??'']);
    } catch(Exception $e){}
}

function statutBadge(string $statut): array {
    return match($statut) {
        'valide'   => ['label'=>'VALIDE',   'level'=>'ok'],
        'expire'   => ['label'=>'EXPIRÉ',   'level'=>'warn'],
        'suspendu' => ['label'=>'SUSPENDU', 'level'=>'danger'],
        'annule','radié','resilie' => ['label'=>strtoupper($statut),'level'=>'danger'],
        'perdu','vole' => ['label'=>strtoupper($statut),'level'=>'danger'],
        'contre_visite' => ['label'=>'CONTRE-VISITE','level'=>'warn'],
        default    => ['label'=>strtoupper($statut),'level'=>'info'],
    };
}

// ─── Routeur ──────────────────────────────────────────────
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
$action = trim($_REQUEST['action'] ?? '');

switch($action) {

// ════════════════════════════════════════
// AUTH
// ════════════════════════════════════════
case 'login':
    $matricule = strtoupper(trim($_POST['matricule'] ?? ''));
    $mdp       = $_POST['mot_de_passe'] ?? '';
    if (!$matricule || !$mdp) jsonOut(['success'=>false,'message'=>'Champs requis.']);

    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM utilisateurs WHERE matricule=? AND actif=1");
    $stmt->execute([$matricule]);
    $user = $stmt->fetch();

    if ($user && password_verify($mdp, $user['mot_de_passe'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['nom']       = $user['prenom'].' '.$user['nom'];
        $_SESSION['matricule'] = $user['matricule'];
        $_SESSION['zone']      = $user['zone'];

        $db->prepare("UPDATE utilisateurs SET derniere_conn=NOW() WHERE id=?")
           ->execute([$user['id']]);

        jsonOut(['success'=>true,'role'=>$user['role'],'nom'=>$_SESSION['nom'],
                 'matricule'=>$matricule,'zone'=>$user['zone']]);
    }
    jsonOut(['success'=>false,'message'=>'Matricule ou mot de passe incorrect.']);
    break;

case 'logout':
    session_destroy();
    jsonOut(['success'=>true]);

case 'session':
    jsonOut(['logged'=>!empty($_SESSION['user_id']),
             'nom'=>$_SESSION['nom']??'','role'=>$_SESSION['role']??'',
             'matricule'=>$_SESSION['matricule']??'','zone'=>$_SESSION['zone']??'']);

// ════════════════════════════════════════
// VÉRIFICATION DOCUMENTS
// ════════════════════════════════════════
case 'verifier':
    $auth  = requireAuth();
    $type  = $_POST['type']  ?? '';
    $ref   = trim(strtoupper($_POST['reference'] ?? ''));
    $mode  = $_POST['mode']  ?? 'manuel';

    if (!$ref || !$type) jsonOut(['success'=>false,'message'=>'Référence et type requis.']);

    $db = getDB();
    $doc = null;

    switch($type) {
        case 'permis':
            $s = $db->prepare("SELECT * FROM permis_conduire WHERE numero_permis=? OR qr_code=?");
            $s->execute([$ref,$ref]);
            $doc = $s->fetch();
            if ($doc) {
                $badge = statutBadge($doc['statut']);
                $result = [
                    'type'       => 'Permis de conduire',
                    'reference'  => $doc['numero_permis'],
                    'titulaire'  => $doc['prenom'].' '.$doc['nom'],
                    'naissance'  => $doc['date_naissance'],
                    'categories' => $doc['categorie'],
                    'delivrance' => $doc['date_delivrance'],
                    'expiration' => $doc['date_expiration'],
                    'autorite'   => $doc['autorite'],
                    'statut'     => $doc['statut'],
                    'badge'      => $badge,
                    'observations'=> $doc['observations'],
                ];
            }
            break;

        case 'carte_grise':
            $s = $db->prepare("SELECT * FROM cartes_grises WHERE numero_immat=? OR qr_code=? OR numero_chassis=?");
            $s->execute([$ref,$ref,$ref]);
            $doc = $s->fetch();
            if ($doc) {
                $badge = statutBadge($doc['statut']);
                $result = [
                    'type'         => 'Carte grise',
                    'reference'    => $doc['numero_immat'],
                    'chassis'      => $doc['numero_chassis'],
                    'vehicule'     => $doc['marque'].' '.$doc['modele'],
                    'type_veh'     => ucfirst($doc['type_vehicule']),
                    'annee'        => $doc['annee_fabrication'],
                    'couleur'      => $doc['couleur'],
                    'places'       => $doc['nombre_places'],
                    'energie'      => ucfirst($doc['energie']),
                    'proprietaire' => $doc['proprietaire_nom'],
                    'delivrance'   => $doc['date_delivrance'],
                    'statut'       => $doc['statut'],
                    'badge'        => $badge,
                    'observations' => $doc['observations'],
                ];
            }
            break;

        case 'visite_technique':
            $s = $db->prepare("SELECT * FROM visites_techniques WHERE numero_vt=? OR qr_code=?");
            $s->execute([$ref,$ref]);
            $doc = $s->fetch();
            if ($doc) {
                $badge = statutBadge($doc['statut']);
                $result = [
                    'type'       => 'Visite technique',
                    'reference'  => $doc['numero_vt'],
                    'immat'      => $doc['numero_immat'],
                    'centre'     => $doc['centre_controle'],
                    'date_vt'    => $doc['date_visite'],
                    'expiration' => $doc['date_expiration'],
                    'resultat'   => ucfirst(str_replace('_',' ',$doc['resultat'])),
                    'technicien' => $doc['technicien'],
                    'statut'     => $doc['statut'],
                    'badge'      => $badge,
                    'observations'=> $doc['observations'],
                ];
            }
            break;

        case 'assurance':
            $s = $db->prepare("SELECT * FROM assurances WHERE numero_police=? OR qr_code=?");
            $s->execute([$ref,$ref]);
            $doc = $s->fetch();
            if ($doc) {
                $badge = statutBadge($doc['statut']);
                $couv  = ['tiers'=>'Tiers simple','tiers_etendu'=>'Tiers étendu','tous_risques'=>'Tous risques'];
                $result = [
                    'type'         => 'Assurance véhicule',
                    'reference'    => $doc['numero_police'],
                    'immat'        => $doc['numero_immat'],
                    'compagnie'    => $doc['compagnie'],
                    'couverture'   => $couv[$doc['type_couverture']]??$doc['type_couverture'],
                    'souscripteur' => $doc['souscripteur_nom'],
                    'effet'        => $doc['date_effet'],
                    'echeance'     => $doc['date_echeance'],
                    'agence'       => $doc['agence'],
                    'statut'       => $doc['statut'],
                    'badge'        => $badge,
                    'observations' => $doc['observations'],
                ];
            }
            break;
    }

    if (!$doc) {
        logVerif($auth['id'],$type,$ref,$mode,'non_trouve');
        jsonOut(['success'=>false,'resultat'=>'non_trouve',
                 'message'=>"Document introuvable dans la base DGTTC."]);
    }

    $niveau = $result['badge']['level'];
    $res    = ($niveau==='ok') ? 'valide' : ($niveau==='warn' ? 'expire' : 'suspendu');
    logVerif($auth['id'],$type,$ref,$mode,$res,$result);
    jsonOut(['success'=>true,'data'=>$result]);
    break;

// ════════════════════════════════════════
// STATISTIQUES (admin)
// ════════════════════════════════════════
case 'stats':
    requireAuth();
    $db = getDB();
    $stats = [
        'total_verifs'   => $db->query("SELECT COUNT(*) FROM verifications")->fetchColumn(),
        'verifs_jour'    => $db->query("SELECT COUNT(*) FROM verifications WHERE DATE(cree_le)=CURDATE()")->fetchColumn(),
        'valides'        => $db->query("SELECT COUNT(*) FROM verifications WHERE resultat='valide'")->fetchColumn(),
        'invalides'      => $db->query("SELECT COUNT(*) FROM verifications WHERE resultat IN('expire','suspendu','invalide')")->fetchColumn(),
        'non_trouves'    => $db->query("SELECT COUNT(*) FROM verifications WHERE resultat='non_trouve'")->fetchColumn(),
        'agents_actifs'  => $db->query("SELECT COUNT(*) FROM utilisateurs WHERE role='agent' AND actif=1")->fetchColumn(),
        'par_type'       => $db->query("SELECT type_doc,COUNT(*) as n FROM verifications GROUP BY type_doc")->fetchAll(),
        'derniers'       => $db->query("SELECT v.*,u.nom,u.prenom FROM verifications v LEFT JOIN utilisateurs u ON v.agent_id=u.id ORDER BY v.cree_le DESC LIMIT 15")->fetchAll(),
        'alertes'        => $db->query("SELECT COUNT(*) FROM alertes WHERE statut='ouverte'")->fetchColumn(),
    ];
    jsonOut(['success'=>true,'stats'=>$stats]);
    break;

case 'historique':
    requireAuth();
    $db   = getDB();
    $limit= min(50,intval($_GET['limit']??20));
    $rows = $db->prepare("SELECT v.*,u.prenom,u.nom,u.zone FROM verifications v LEFT JOIN utilisateurs u ON v.agent_id=u.id ORDER BY v.cree_le DESC LIMIT ?");
    $rows->execute([$limit]);
    jsonOut(['success'=>true,'historique'=>$rows->fetchAll()]);
    break;

case 'creer_alerte':
    $auth = requireAuth();
    $db   = getDB();
    $db->prepare("INSERT INTO alertes (agent_id,type_doc,reference,motif,gravite) VALUES (?,?,?,?,?)")
       ->execute([$auth['id'],$_POST['type_doc']??'',$_POST['reference']??'',$_POST['motif']??'Signalement',$_POST['gravite']??'attention']);
    jsonOut(['success'=>true,'message'=>'Alerte enregistrée.']);
    break;

default:
    jsonOut(['error'=>'Action inconnue'],400);
}
