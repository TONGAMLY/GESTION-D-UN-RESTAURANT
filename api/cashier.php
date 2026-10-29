<?php
/**
 * DINEMANAGER — API CAISSE & ENCAISSEMENT DES COMMANDES
 * Traitement des règlements (Espèces, Momo/OM, Carte), remises contrôlées,
 * libération immédiate de la table et génération de facture
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../config/database.php';

// Réponses toujours en JSON ; accès réservé à la caisse et au gérant
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$authUser = require_role(['caissier', 'gerant']);

$pdo = Database::getPdo();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 0. ACCORD DU GÉRANT POUR UNE REMISE > 10 % (POST action=verify_manager)
//    Le mot de passe d'un compte gérant ACTIF est vérifié côté serveur ; l'accord est valable 5 minutes.
if ($action === 'verify_manager') {
    $input = get_json_input();
    $password = (string)($input['password'] ?? '');

    if (($_SESSION['dm_pin_lock_until'] ?? 0) > time()) {
        json_error('Trop de tentatives incorrectes. Réessayez dans quelques minutes.', 429);
    }

    $ok = false;
    foreach ($pdo->query("SELECT mot_de_passe FROM utilisateur WHERE role = 'gerant' AND actif = 1")->fetchAll() as $g) {
        if ($password !== '' && password_verify($password, $g['mot_de_passe'])) { $ok = true; break; }
    }

    if (!$ok) {
        $_SESSION['dm_pin_fails'] = ($_SESSION['dm_pin_fails'] ?? 0) + 1;
        if ($_SESSION['dm_pin_fails'] >= 5) {
            $_SESSION['dm_pin_lock_until'] = time() + 300;
            $_SESSION['dm_pin_fails'] = 0;
        }
        json_error('Mot de passe gérant incorrect.', 403);
    }

    $_SESSION['dm_pin_fails'] = 0;
    $_SESSION['dm_discount_approved_until'] = time() + 300;
    json_success([], 'Remise exceptionnelle approuvée par le gérant.');
}

// 1. COMMANDES EN ATTENTE D'ENCAISSEMENT (GET)
if ($method === 'GET') {
    $stmt = $pdo->query('
        SELECT c.*, 
               t.numero AS table_numero, 
               t.code_table, 
               u.nom_complet AS serveur_nom
        FROM commande c
        JOIN table_resto t ON c.table_resto_id = t.id
        LEFT JOIN utilisateur u ON c.serveur_id = u.id
        WHERE (c.envoye_caisse = 1 OR c.statut = "servie")
          AND c.statut != "payee" 
          AND c.statut != "annulee"
        ORDER BY c.id ASC
    ');
    $rows = $stmt->fetchAll();

    if (empty($rows)) {
        json_success(['pending_orders' => []]);
    }

    $orderIds = array_column($rows, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $lineStmt = $pdo->prepare("
        SELECT lc.*, p.nom AS plat_nom, p.code_plat
        FROM ligne_commande lc
        JOIN plat p ON lc.plat_id = p.id
        WHERE lc.commande_id IN ($placeholders)
        ORDER BY lc.id ASC
    ");
    $lineStmt->execute($orderIds);
    $allLines = $lineStmt->fetchAll();

    $linesByOrder = [];
    foreach ($allLines as $line) {
        $linesByOrder[$line['commande_id']][] = [
            'id'       => $line['code_plat'],
            'name'     => $line['plat_nom'],
            'qty'      => (int)$line['quantite'],
            'price'    => (float)$line['prix_unitaire'],
            'note'     => $line['note_cuisson'] ?? ''
        ];
    }

    $orders = array_map(function($r) use ($linesByOrder) {
        return [
            'id'             => 'cmd-' . $r['id'],
            'dbId'           => (int)$r['id'],
            'orderNumber'    => $r['numero_commande'],
            'tableId'        => $r['code_table'],
            'tableNumber'    => (int)$r['table_numero'],
            'serverName'     => $r['serveur_nom'] ?? 'Serveur DineManager',
            'status'         => $r['statut'],
            'createdAt'      => $r['date_creation'],
            'sentToCashier'  => true,
            'subtotal'       => (float)$r['sous_total'],
            'total'          => (float)$r['total'],
            'items'          => $linesByOrder[$r['id']] ?? []
        ];
    }, $rows);

    json_success(['pending_orders' => $orders]);
}

// 2. ENCAISSEMENT & CONFIRMATION DE RÈGLEMENT (POST)
if ($action === 'process_payment' || ($method === 'POST' && empty($action))) {
    $input = get_json_input();
    $rawOrderId = $input['orderId'] ?? $input['id'] ?? '';
    $orderDbId = (int)str_replace('cmd-', '', $rawOrderId);
    $paymentMethod = $input['paymentMethod'] ?? 'especes'; // 'especes', 'mobile_money', 'carte'
    $discountPct = min(100, max(0, (float)($input['discountPercent'] ?? 0)));
    $amountReceived = (float)($input['amountReceived'] ?? 0);
    $clientEmail = trim($input['clientEmail'] ?? '');
    // L'accord gérant n'est plus pris sur la parole du navigateur : il doit avoir été vérifié par le serveur
    $managerApproval = ($_SESSION['dm_discount_approved_until'] ?? 0) > time();

    // Règle métier Section 10.2 : remise > 10% nécessite accord gérant
    if ($discountPct > 10 && !$managerApproval) {
        json_error('Une remise supérieure à 10% requiert obligatoirement la validation du gérant.', 403, [
            'requires_manager_approval' => true
        ]);
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('
        SELECT c.*, t.numero AS table_numero, t.id AS table_id
        FROM commande c
        JOIN table_resto t ON c.table_resto_id = t.id
        WHERE c.id = ? LIMIT 1 FOR UPDATE
    ');
    $stmt->execute([$orderDbId]);
    $cmd = $stmt->fetch();

    if (!$cmd) {
        $pdo->rollBack();
        json_error('Commande introuvable.', 404);
    }

    if ($cmd['statut'] === 'payee') {
        $pdo->rollBack();
        json_error('Cette commande a déjà été réglée et clôturée.', 409);
    }
    if ($cmd['statut'] === 'annulee') {
        $pdo->rollBack();
        json_error('Cette commande a été annulée : encaissement impossible.', 409);
    }
    if ($cmd['statut'] !== 'servie' && (int)$cmd['envoye_caisse'] !== 1) {
        $pdo->rollBack();
        json_error("Cette commande n'a pas encore été servie ni transmise à la caisse.", 409);
    }

    // Calculs financiers rigoureux
    $subtotal = (float)$cmd['sous_total'];
    $discountAmount = round(($subtotal * $discountPct) / 100);
    $totalNet = max(0, $subtotal - $discountAmount);

    $changeReturned = 0;
    if ($paymentMethod === 'especes') {
        if ($amountReceived < $totalNet) {
            $pdo->rollBack();
            json_error("Montant reçu insuffisant (" . number_format($amountReceived, 0, ',', ' ') . " FCFA). Montant attendu : " . number_format($totalNet, 0, ',', ' ') . " FCFA.", 400);
        }
        $changeReturned = max(0, $amountReceived - $totalNet);
    } else {
        $amountReceived = $totalNet;
    }

    try {
        // Numéro de facture
        $invoiceNum = 'FACT-' . date('Y') . '-' . str_pad($orderDbId, 5, '0', STR_PAD_LEFT);
        $txnRef = 'TXN-' . random_int(100000, 999999);
        $caissierId = (int)$authUser['id'];   // utilisateur connecté (plus d'identifiant codé en dur)

        // Lire le taux de taxe depuis les paramètres
        $taxePct = (float)($pdo->query("SELECT valeur FROM parametre WHERE cle = 'taux_taxe'")->fetchColumn() ?: 0);
        $taxeMontant = round(($subtotal - $discountAmount) * $taxePct / 100, 2);

        // 1. Insertion Facture
        $insFact = $pdo->prepare('
            INSERT INTO facture (
                numero_facture, commande_id, caissier_id, sous_total,
                remise_pourcent, remise_montant, accord_gerant_remise,
                taxe_pourcent, taxe_montant, total_net,
                mode_paiement, statut, montant_recu, monnaie_rendue,
                reference_transaction, client_email, date_facturation, date_paiement
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "payee", ?, ?, ?, ?, NOW(), NOW())
        ');
        $insFact->execute([
            $invoiceNum, $orderDbId, $caissierId, $subtotal,
            $discountPct, $discountAmount, $discountPct > 10 ? 1 : 0,
            $taxePct, $taxeMontant, $totalNet,
            $paymentMethod, $amountReceived, $changeReturned,
            $txnRef, $clientEmail ?: null
        ]);
        $factureId = (int)$pdo->lastInsertId();

        // 2. Clôture de la Commande
        $updCmd = $pdo->prepare('
            UPDATE commande 
            SET statut = "payee", 
                remise_pourcent = ?, 
                remise_montant = ?, 
                total = ?, 
                date_paiement = NOW() 
            WHERE id = ?
        ');
        $updCmd->execute([$discountPct, $discountAmount, $totalNet, $orderDbId]);

        // 3. Libération de la Table (devient 'free')
        $updTable = $pdo->prepare("UPDATE table_resto SET statut = 'free' WHERE id = ?");
        $updTable->execute([$cmd['table_id']]);

        // 4. Notifications automatiques
        // Gérant
        $notifG = $pdo->prepare('
            INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
            VALUES ("gerant", "Paiement confirmé", ?, ?, ?, "historique", "payment")
        ');
        $notifG->execute([
            "La commande {$cmd['numero_commande']} (Table {$cmd['table_numero']}) a été encaissée : " . number_format($totalNet, 0, ',', ' ') . " FCFA.",
            $orderDbId, $cmd['table_numero']
        ]);

        // Serveur
        $notifS = $pdo->prepare('
            INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
            VALUES ("serveur", "Table libérée", ?, ?, ?, "serveur", "free")
        ');
        $notifS->execute([
            "La Table {$cmd['table_numero']} est payée et désormais disponible pour de nouveaux clients.",
            $orderDbId, $cmd['table_numero']
        ]);

        $pdo->commit();
        unset($_SESSION['dm_discount_approved_until']);   // un accord gérant = une seule remise

        json_success([
            'order_id'        => $rawOrderId,
            'invoice_number'  => $invoiceNum,
            'transaction_ref' => $txnRef,
            'total_net'       => $totalNet,
            'subtotal'        => $subtotal,
            'discount_amount' => $discountAmount,
            'amount_received' => $amountReceived,
            'change_returned' => $changeReturned,
            'payment_method'  => $paymentMethod,
            'table_number'    => $cmd['table_numero']
        ], "Encaissement de la commande {$cmd['numero_commande']} validé avec succès. Table {$cmd['table_numero']} libérée.");

    } catch (Exception $e) {
        $pdo->rollBack();
        json_error("Erreur lors de l'enregistrement de l'encaissement : " . $e->getMessage(), 500);
    }
}

json_error('Action non reconnue.', 404);
