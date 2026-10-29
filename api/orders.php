<?php
/**
 * DINEMANAGER — API COMMANDES & CYCLE DE VIE DU SERVICE
 * Transitions d'états contrôlées :
 * en_attente -> en_preparation -> prete -> servie -> (envoye_caisse) -> payee
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../config/database.php';

// Réponses toujours en JSON, y compris session expirée (401 au lieu d'une redirection HTML)
$_SERVER['HTTP_ACCEPT'] = 'application/json';
require_auth();

$pdo = Database::getPdo();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 1. LISTE DE TOUTES LES COMMANDES AVEC LIGNES ET PLATS (GET)
if ($method === 'GET') {
    $authUser = get_auth_user();
    $userRole = $authUser['role'] ?? null;
    $userId = $authUser['id'] ?? null;

    $statusFilter = $_GET['status'] ?? null;
    $tableFilter = $_GET['table'] ?? null;
    $serverIdFilter = $_GET['serveur_id'] ?? null;
    $cuisinierIdFilter = $_GET['cuisinier_id'] ?? null;

    // Confidentialité & portée des commandes (scope=mine ou scope=all)
    $scope = $_GET['scope'] ?? $_GET['cook_scope'] ?? '';
    if ($userRole === 'cuisinier' && $userId && $scope === 'mine') {
        $cuisinierIdFilter = (int)$userId;
    }
    if ($userRole === 'serveur' && $userId && $scope === 'mine') {
        $serverIdFilter = (int)$userId;
    }

    $sql = '
        SELECT c.*, 
               t.numero AS table_numero, 
               t.code_table,
               u.nom_complet AS serveur_nom,
               cook.nom_complet AS cuisinier_nom
        FROM commande c
        JOIN table_resto t ON c.table_resto_id = t.id
        LEFT JOIN utilisateur u ON c.serveur_id = u.id
        LEFT JOIN utilisateur cook ON c.cuisinier_id = cook.id
        WHERE 1=1
    ';
    $params = [];

    if ($statusFilter && $statusFilter !== 'all') {
        $sql .= ' AND c.statut = ? ';
        $params[] = $statusFilter;
    }
    // active=1 : uniquement les bons visibles en cuisine (allège fortement les rafraîchissements toutes les 3 s)
    if (!empty($_GET['active'])) {
        $sql .= " AND c.statut IN ('en_attente', 'en_preparation', 'prete') ";
    }
    if ($tableFilter) {
        $sql .= ' AND (t.numero = ? OR t.code_table = ?) ';
        $params[] = $tableFilter;
        $params[] = $tableFilter;
    }
    if ($serverIdFilter) {
        $sql .= ' AND c.serveur_id = ? ';
        $params[] = (int)$serverIdFilter;
    }
    if ($cuisinierIdFilter) {
        // Only orders specifically assigned to this cook
        $sql .= ' AND c.cuisinier_id = ? ';
        $params[] = (int)$cuisinierIdFilter;
    }

    $sql .= ' ORDER BY c.id DESC ';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orderRows = $stmt->fetchAll();

    if (empty($orderRows)) {
        json_success(['orders' => []]);
    }

    // Récupération en batch des lignes de commande
    $orderIds = array_column($orderRows, 'id');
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
            'dishId'   => (int)$line['plat_id'],
            'name'     => $line['plat_nom'],
            'qty'      => (int)$line['quantite'],
            'price'    => (float)$line['prix_unitaire'],
            'note'     => $line['note_cuisson'] ?? ''
        ];
    }

    $formattedOrders = array_map(function($o) use ($linesByOrder) {
        return [
            'id'             => 'cmd-' . $o['id'],
            'dbId'           => (int)$o['id'],
            'orderNumber'    => $o['numero_commande'],
            'tableId'        => $o['code_table'],
            'tableNumber'    => (int)$o['table_numero'],
            'serverId'       => (int)$o['serveur_id'],
            'serverName'     => $o['serveur_nom'] ?? 'Serveur DineManager',
            'cookId'         => $o['cuisinier_id'] ? (int)$o['cuisinier_id'] : null,
            'cookName'       => $o['cuisinier_nom'] ?? null,
            'status'         => $o['statut'], // 'en_attente', 'en_preparation', 'prete', 'servie', 'payee', 'annulee'
            'createdAt'      => $o['date_creation'],
            'startedAt'      => $o['date_debut_prep'],
            'readyAt'        => $o['date_prete'],
            'servedAt'       => $o['date_servie'],
            'paidAt'         => $o['date_paiement'],
            'sentToCashier'  => (bool)$o['envoye_caisse'],
            'subtotal'       => (float)$o['sous_total'],
            'discountPercent'=> (float)$o['remise_pourcent'],
            'discountAmount' => (float)$o['remise_montant'],
            'total'          => (float)$o['total'],
            'isPaid'         => ($o['statut'] === 'payee'),
            'items'          => $linesByOrder[$o['id']] ?? []
        ];
    }, $orderRows);

    json_success(['orders' => $formattedOrders]);
}

// 2. CRÉATION D'UNE COMMANDE (POST action=create ou POST direct)
if ($action === 'create' || ($method === 'POST' && empty($action))) {
    require_role('serveur');   // seul un serveur prend les commandes (le gérant consulte)
    $input = get_json_input();
    $tableNum = (int)($input['tableNumber'] ?? $input['table'] ?? 0);
    $tableIdCode = trim($input['tableId'] ?? ('T' . $tableNum));
    $items = $input['items'] ?? [];
    $subtotal = (float)($input['subtotal'] ?? 0);
    $total = (float)($input['total'] ?? $subtotal);
    $serverName = $input['serverName'] ?? 'Jean-Paul Mbida';

    if ($tableNum <= 0 || empty($items)) {
        json_error('Veuillez sélectionner une table et au moins un plat.', 400);
    }

    $pdo->beginTransaction();
    try {
        // Trouver la table en base
        $tStmt = $pdo->prepare('SELECT id, numero, statut FROM table_resto WHERE numero = ? OR code_table = ? LIMIT 1');
        $tStmt->execute([$tableNum, $tableIdCode]);
        $table = $tStmt->fetch();

        if (!$table) {
            $pdo->rollBack();
            json_error("Table {$tableNum} introuvable.", 404);
        }

        // Trouver ou définir le serveur
        $authUser = get_auth_user();
        $serverId = (int)($input['serverId'] ?? ($authUser && $authUser['role'] === 'serveur' ? $authUser['id'] : 0));
        if (!$serverId) {
            $sStmt = $pdo->prepare('SELECT id FROM utilisateur WHERE nom_complet LIKE ? AND role = "serveur" LIMIT 1');
            $sStmt->execute(['%' . $serverName . '%']);
            $serverId = $sStmt->fetchColumn() ?: 2; // Default Jean-Paul Mbida
        }

        // Identifier le cuisinier assigné (sélectionné par le serveur ou par défaut)
        $cookId = !empty($input['cookId']) ? (int)$input['cookId'] : null;
        $cookName = null;
        if ($cookId) {
            $cStmt = $pdo->prepare('SELECT nom_complet FROM utilisateur WHERE id = ? AND role = "cuisinier" LIMIT 1');
            $cStmt->execute([$cookId]);
            $cookName = $cStmt->fetchColumn() ?: null;
            if (!$cookName) {
                $cookId = null;
            }
        }
        if (!$cookId) {
            // Assigner par défaut au premier cuisinier actif disponible
            $cStmt = $pdo->query('SELECT id, nom_complet FROM utilisateur WHERE role = "cuisinier" AND actif = 1 ORDER BY id ASC LIMIT 1');
            $defaultCook = $cStmt->fetch();
            if ($defaultCook) {
                $cookId = (int)$defaultCook['id'];
                $cookName = $defaultCook['nom_complet'];
            }
        }

        // Générer le numéro de commande CMD-XXXX
        $countStmt = $pdo->query('SELECT COUNT(*) FROM commande');
        $nextNum = (int)$countStmt->fetchColumn() + 101;
        $orderNumber = 'CMD-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

        // Insérer la commande avec le cuisinier choisi
        $nbCouverts = max(1, (int)($input['nbCouverts'] ?? $input['nb_couverts'] ?? 1));
        $insCmd = $pdo->prepare('
            INSERT INTO commande (numero_commande, table_resto_id, serveur_id, cuisinier_id, statut, nb_couverts, sous_total, total, envoye_caisse)
            VALUES (?, ?, ?, ?, "en_attente", ?, ?, ?, 0)
        ');
        $insCmd->execute([$orderNumber, $table['id'], $serverId, $cookId, $nbCouverts, $subtotal, $total]);
        $orderId = (int)$pdo->lastInsertId();

        // Insérer les lignes de commande
        $insLine = $pdo->prepare('
            INSERT INTO ligne_commande (commande_id, plat_id, quantite, prix_unitaire, total_ligne, note_cuisson)
            VALUES (?, ?, ?, ?, ?, ?)
        ');

        foreach ($items as $item) {
            $dishCode = $item['id'] ?? $item['code'] ?? '';
            $dishId = !empty($item['dishId']) ? (int)$item['dishId'] : 0;
            $dishName = $item['name'] ?? '';
            $qty = max(1, (int)($item['qty'] ?? 1));
            $price = (float)($item['price'] ?? 0);
            $note = $item['note'] ?? '';

            // Trouver le plat
            $platId = null;
            if ($dishId > 0) {
                $pStmt = $pdo->prepare('SELECT id FROM plat WHERE id = ? LIMIT 1');
                $pStmt->execute([$dishId]);
                $platId = $pStmt->fetchColumn();
            }
            if (!$platId) {
                $pStmt = $pdo->prepare('SELECT id FROM plat WHERE code_plat = ? OR nom = ? LIMIT 1');
                $pStmt->execute([$dishCode, $dishName]);
                $platId = $pStmt->fetchColumn() ?: 1;
            }

            $lineTotal = $price * $qty;
            $insLine->execute([$orderId, $platId, $qty, $price, $lineTotal, $note]);
        }

        // Mettre à jour le statut de la table à "occupied"
        $updTable = $pdo->prepare('UPDATE table_resto SET statut = "occupied" WHERE id = ?');
        $updTable->execute([$table['id']]);

        // Créer la notification pour la cuisine avec mention du cuisinier assigné
        $notif = $pdo->prepare('
            INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
            VALUES ("cuisinier", "Nouvelle commande en cuisine", ?, ?, ?, "cuisine", "order")
        ');
        $notifMsg = "Table {$tableNum} ({$orderNumber}) : " . count($items) . " plat(s) à préparer" . ($cookName ? " (Assigné à {$cookName})" : "") . ".";
        $notif->execute([$notifMsg, $orderId, $tableNum]);

        $pdo->commit();

        json_success([
            'order_id'     => 'cmd-' . $orderId,
            'db_id'        => $orderId,
            'order_number' => $orderNumber,
            'table_number' => $tableNum,
            'cook_id'      => $cookId,
            'cook_name'    => $cookName
        ], 'Commande validée et transmise en cuisine avec succès.');

    } catch (Exception $e) {
        $pdo->rollBack();
        json_error('Erreur lors de la création de la commande : ' . $e->getMessage(), 500);
    }
}

// 3. MISE À JOUR DES PLATS D'UNE COMMANDE EXISTANTE (AJOUT À TABLE OCCUPÉE - PARCOURS 6)
if ($action === 'update_items') {
    require_role('serveur');
    $input = get_json_input();
    $rawOrderId = $input['orderId'] ?? $input['id'] ?? '';
    $orderDbId = (int)str_replace('cmd-', '', $rawOrderId);
    $items = $input['items'] ?? [];
    $subtotal = (float)($input['subtotal'] ?? 0);
    $total = (float)($input['total'] ?? $subtotal);

    if ($orderDbId <= 0 || empty($items)) {
        json_error('Données de commande invalides.', 400);
    }

    $pdo->beginTransaction();
    try {
        $cStmt = $pdo->prepare('SELECT * FROM commande WHERE id = ? LIMIT 1');
        $cStmt->execute([$orderDbId]);
        $cmd = $cStmt->fetch();

        if (!$cmd) {
            $pdo->rollBack();
            json_error('Commande introuvable.', 404);
        }

        if (in_array($cmd['statut'], ['payee', 'annulee'], true)) {
            $pdo->rollBack();
            json_error('Cette commande est clôturée : impossible d\'y ajouter des plats.', 409);
        }

        // Mettre à jour montants commande
        $updCmd = $pdo->prepare('UPDATE commande SET sous_total = ?, total = ? WHERE id = ?');
        $updCmd->execute([$subtotal, $total, $orderDbId]);

        // Des plats ont été ajoutés après la préparation ou le service : le bon doit réapparaître en cuisine
        if (in_array($cmd['statut'], ['prete', 'servie'], true)) {
            $pdo->prepare('UPDATE commande SET statut = "en_attente", date_debut_prep = NULL, date_prete = NULL, date_servie = NULL, envoye_caisse = 0 WHERE id = ?')
                ->execute([$orderDbId]);
            $pdo->prepare('UPDATE table_resto SET statut = "occupied" WHERE id = ?')
                ->execute([$cmd['table_resto_id']]);
        }

        // Supprimer anciennes lignes et réinsérer la composition mise à jour
        $delLines = $pdo->prepare('DELETE FROM ligne_commande WHERE commande_id = ?');
        $delLines->execute([$orderDbId]);

        $insLine = $pdo->prepare('
            INSERT INTO ligne_commande (commande_id, plat_id, quantite, prix_unitaire, total_ligne, note_cuisson)
            VALUES (?, ?, ?, ?, ?, ?)
        ');

        foreach ($items as $item) {
            $dishCode = $item['id'] ?? '';
            $dishName = $item['name'] ?? '';
            $qty = max(1, (int)($item['qty'] ?? 1));
            $price = (float)($item['price'] ?? 0);
            $note = $item['note'] ?? '';

            $pStmt = $pdo->prepare('SELECT id FROM plat WHERE code_plat = ? OR nom = ? LIMIT 1');
            $pStmt->execute([$dishCode, $dishName]);
            $platId = $pStmt->fetchColumn() ?: 1;

            $lineTotal = $price * $qty;
            $insLine->execute([$orderDbId, $platId, $qty, $price, $lineTotal, $note]);
        }

        // Notifier la cuisine
        $notif = $pdo->prepare('
            INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
            VALUES ("cuisinier", "Complément de commande", ?, ?, ?, "cuisine", "order")
        ');
        $notifMsg = "Des plats ont été ajoutés sur {$cmd['numero_commande']}.";
        $notif->execute([$notifMsg, $orderDbId, $cmd['table_resto_id']]);

        $pdo->commit();
        json_success(['order_number' => $cmd['numero_commande']], 'Ajouts et modifications enregistrés avec succès.');

    } catch (Exception $e) {
        $pdo->rollBack();
        json_error('Erreur lors de la mise à jour des plats : ' . $e->getMessage(), 500);
    }
}

// 4. TRANSITION DE STATUT DE COMMANDE (POST action=update_status)
if ($action === 'update_status') {
    $input = get_json_input();
    $rawOrderId = $input['orderId'] ?? $input['id'] ?? '';
    $orderDbId = (int)str_replace('cmd-', '', $rawOrderId);
    $newStatus = trim($input['status'] ?? '');

    $validStatuses = ['en_attente', 'en_preparation', 'prete', 'servie', 'payee', 'annulee'];
    if ($orderDbId <= 0 || !in_array($newStatus, $validStatuses, true)) {
        json_error('Statut ou commande invalide.', 400);
    }

    $cStmt = $pdo->prepare('
        SELECT c.*, t.numero AS table_numero, t.id AS table_id
        FROM commande c
        JOIN table_resto t ON c.table_resto_id = t.id
        WHERE c.id = ? LIMIT 1
    ');
    $cStmt->execute([$orderDbId]);
    $cmd = $cStmt->fetch();

    if (!$cmd) {
        json_error('Commande introuvable.', 404);
    }

    $pdo->beginTransaction();
    try {
        if ($newStatus === 'en_preparation') {
            $stmt = $pdo->prepare('UPDATE commande SET statut = "en_preparation", date_debut_prep = NOW() WHERE id = ?');
            $stmt->execute([$orderDbId]);

            // Notifier le serveur du lancement de cuisson
            $notif = $pdo->prepare('
                INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                VALUES ("serveur", "Commande en cuisson", ?, ?, ?, "commandes", "prep")
            ');
            $notif->execute(["Préparation débutée en cuisine pour {$cmd['numero_commande']} (Table {$cmd['table_numero']}).", $orderDbId, $cmd['table_numero']]);

        } elseif ($newStatus === 'prete') {
            $stmt = $pdo->prepare('UPDATE commande SET statut = "prete", date_prete = NOW() WHERE id = ?');
            $stmt->execute([$orderDbId]);

            // Mettre la table en statut "ready" (prête à servir)
            $tUpd = $pdo->prepare("UPDATE table_resto SET statut = 'ready' WHERE id = ?");
            $tUpd->execute([$cmd['table_id']]);

            // Notification prioritaire Serveur
            $notif = $pdo->prepare('
                INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                VALUES ("serveur", "Commande prête à servir !", ?, ?, ?, "commandes", "ready")
            ');
            $notif->execute(["Bons chauds pour Table {$cmd['table_numero']} ({$cmd['numero_commande']}). À apporter en salle !", $orderDbId, $cmd['table_numero']]);

        } elseif ($newStatus === 'servie') {
            $stmt = $pdo->prepare('UPDATE commande SET statut = "servie", date_servie = NOW() WHERE id = ?');
            $stmt->execute([$orderDbId]);

            // Remettre la table à "occupied"
            $tUpd = $pdo->prepare("UPDATE table_resto SET statut = 'occupied' WHERE id = ?");
            $tUpd->execute([$cmd['table_id']]);

        } elseif ($newStatus === 'annulee') {
            $stmt = $pdo->prepare('UPDATE commande SET statut = "annulee" WHERE id = ?');
            $stmt->execute([$orderDbId]);

            // Libérer la table → 'free'
            $tUpd = $pdo->prepare("UPDATE table_resto SET statut = 'free' WHERE id = ?");
            $tUpd->execute([$cmd['table_id']]);
        }

        $pdo->commit();
        json_success([
            'order_id' => $rawOrderId,
            'status'   => $newStatus
        ], "Statut mis à jour : {$newStatus}.");

    } catch (Exception $e) {
        $pdo->rollBack();
        json_error('Erreur lors de la mise à jour du statut : ' . $e->getMessage(), 500);
    }
}

// 5. TRANSMISSION D'UNE COMMANDE SERVIE À LA FILE CAISSE (POST action=send_to_cashier)
if ($action === 'send_to_cashier') {
    $input = get_json_input();
    $rawOrderId = $input['orderId'] ?? $input['id'] ?? '';
    $orderDbId = (int)str_replace('cmd-', '', $rawOrderId);

    $stmt = $pdo->prepare('
        SELECT c.*, t.numero AS table_numero 
        FROM commande c 
        JOIN table_resto t ON c.table_resto_id = t.id 
        WHERE c.id = ? LIMIT 1
    ');
    $stmt->execute([$orderDbId]);
    $cmd = $stmt->fetch();

    if (!$cmd) {
        json_error('Commande introuvable.', 404);
    }

    $upd = $pdo->prepare('UPDATE commande SET envoye_caisse = 1 WHERE id = ?');
    $upd->execute([$orderDbId]);

    // Notifier la caissière
    $notif = $pdo->prepare('
        INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
        VALUES ("caissier", "Nouvelle commande à encaisser", ?, ?, ?, "caisse", "bill")
    ');
    $notifMsg = "Table {$cmd['table_numero']} ({$cmd['numero_commande']}) - Total : " . number_format($cmd['total'], 0, ',', ' ') . " FCFA.";
    $notif->execute([$notifMsg, $orderDbId, $cmd['table_numero']]);

    json_success([
        'order_id' => $rawOrderId,
        'sent'     => true
    ], "Commande {$cmd['numero_commande']} transmise à la file de caisse avec succès.");
}

// 6. ASSIGNATION D'UN CUISINIER À UNE COMMANDE (POST action=assign_cook)
if ($action === 'assign_cook') {
    $input = get_json_input();
    $rawOrderId = $input['orderId'] ?? $input['id'] ?? '';
    $orderDbId = (int)str_replace('cmd-', '', $rawOrderId);
    $cookId = (int)($input['cookId'] ?? 0);

    if ($orderDbId <= 0) {
        json_error('ID de commande manquant ou invalide.', 400);
    }

    $cStmt = $pdo->prepare('SELECT id, numero_commande FROM commande WHERE id = ? LIMIT 1');
    $cStmt->execute([$orderDbId]);
    $cmd = $cStmt->fetch();
    if (!$cmd) {
        json_error('Commande introuvable.', 404);
    }

    $cookName = 'Non assigné';
    if ($cookId > 0) {
        $uStmt = $pdo->prepare('SELECT nom_complet FROM utilisateur WHERE id = ? AND role = "cuisinier" LIMIT 1');
        $uStmt->execute([$cookId]);
        $cookName = $uStmt->fetchColumn() ?: 'Cuisinier';
    }

    $upd = $pdo->prepare('UPDATE commande SET cuisinier_id = ? WHERE id = ?');
    $upd->execute([$cookId > 0 ? $cookId : null, $orderDbId]);

    json_success([
        'order_id'  => $rawOrderId,
        'cook_id'   => $cookId > 0 ? $cookId : null,
        'cook_name' => $cookName
    ], "Commande prise en charge par {$cookName}.");
}

json_error('Action non reconnue.', 404);
