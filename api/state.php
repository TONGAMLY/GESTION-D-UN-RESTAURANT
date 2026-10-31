<?php
/** Persistance MySQL pour le magasin JavaScript existant. */
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!dm_current_user()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Connexion requise.'], JSON_UNESCAPED_UNICODE);
    exit;
}

function respond(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function syncTableStatuses(PDO $pdo, string $json): void
{
    $tables = json_decode($json, true);
    if (!is_array($tables)) {
        return;
    }

    $update = $pdo->prepare('UPDATE `table_resto` SET `statut` = ? WHERE `numero` = ?');
    foreach ($tables as $table) {
        if (!is_array($table) || !isset($table['number'], $table['status'])) {
            continue;
        }
        $number = filter_var($table['number'], FILTER_VALIDATE_INT);
        $status = $table['status'];
        if ($number === false || $number < 1 || !in_array($status, ['free', 'occupied', 'ready'], true)) {
            continue;
        }
        $update->execute([$status, $number]);
    }
}

function syncUsers(PDO $pdo, string $json): void
{
    $users = json_decode($json, true);
    if (!is_array($users)) return;
    $update = $pdo->prepare(
        'UPDATE `utilisateur` SET `nom_complet` = ?, `email` = ?, `telephone` = ?, `role` = ?, `avatar` = ?, `actif` = ? '
        . 'WHERE `code_utilisateur` = ?'
    );
    $roles = ['gerant', 'serveur', 'cuisinier', 'caissier'];
    foreach ($users as $user) {
        if (!is_array($user) || empty($user['id']) || empty($user['name']) || empty($user['email'])
            || !in_array($user['role'] ?? '', $roles, true)) continue;
        $update->execute([
            substr((string) $user['name'], 0, 100), substr((string) $user['email'], 0, 120),
            isset($user['phone']) ? substr((string) $user['phone'], 0, 30) : null,
            $user['role'], substr((string) ($user['avatar'] ?? '👤'), 0, 10),
            !empty($user['active']) ? 1 : 0, substr((string) $user['id'], 0, 20),
        ]);
    }
}

function syncOrders(PDO $pdo, string $json): void
{
    $orders = json_decode($json, true);
    if (!is_array($orders)) {
        return;
    }

    $findTable = $pdo->prepare('SELECT `id` FROM `table_resto` WHERE `numero` = ?');
    $findServer = $pdo->prepare("SELECT `id` FROM `utilisateur` WHERE `nom_complet` = ? AND `role` = 'serveur' LIMIT 1");
    $defaultServer = (int) $pdo->query("SELECT `id` FROM `utilisateur` WHERE `role` = 'serveur' ORDER BY `id` LIMIT 1")->fetchColumn();
    if ($defaultServer < 1) {
        return;
    }
    $defaultCashier = (int) $pdo->query("SELECT `id` FROM `utilisateur` WHERE `role` = 'caissier' ORDER BY `id` LIMIT 1")->fetchColumn();

    $saveOrder = $pdo->prepare(
        'INSERT INTO `commande` (`numero_commande`, `table_resto_id`, `serveur_id`, `statut`, `sous_total`, '
        . '`remise_pourcent`, `remise_montant`, `total`, `envoye_caisse`, `date_creation`, `date_debut_prep`, '
        . '`date_prete`, `date_servie`, `date_paiement`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) '
        . 'ON DUPLICATE KEY UPDATE `table_resto_id` = VALUES(`table_resto_id`), `serveur_id` = VALUES(`serveur_id`), '
        . '`statut` = VALUES(`statut`), `sous_total` = VALUES(`sous_total`), `remise_pourcent` = VALUES(`remise_pourcent`), '
        . '`remise_montant` = VALUES(`remise_montant`), `total` = VALUES(`total`), `envoye_caisse` = VALUES(`envoye_caisse`), '
        . '`date_debut_prep` = VALUES(`date_debut_prep`), `date_prete` = VALUES(`date_prete`), '
        . '`date_servie` = VALUES(`date_servie`), `date_paiement` = VALUES(`date_paiement`)'
    );
    $findOrder = $pdo->prepare('SELECT `id` FROM `commande` WHERE `numero_commande` = ?');
    $deleteLines = $pdo->prepare('DELETE FROM `ligne_commande` WHERE `commande_id` = ?');
    $findDish = $pdo->prepare('SELECT `id` FROM `plat` WHERE `code_plat` = ? OR `nom` = ? LIMIT 1');
    $findCategory = $pdo->prepare('SELECT `id` FROM `categorie` WHERE `code` = ?');
    $defaultCategory = (int) $pdo->query('SELECT `id` FROM `categorie` ORDER BY `id` LIMIT 1')->fetchColumn();
    $catalogJson = $pdo->query("SELECT `state_value` FROM `dm_app_state` WHERE `state_key` = 'dm_dishes_v1'")->fetchColumn();
    $catalog = is_string($catalogJson) ? json_decode($catalogJson, true) : [];
    $catalogById = [];
    if (is_array($catalog)) {
        foreach ($catalog as $dish) {
            if (is_array($dish) && isset($dish['id'])) $catalogById[(string) $dish['id']] = $dish;
        }
    }
    $createDish = $pdo->prepare(
        'INSERT INTO `plat` (`categorie_id`, `code_plat`, `nom`, `description`, `prix`, `image`, `origine`, `temps_prep_min`, `disponible`) '
        . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `nom` = VALUES(`nom`), `prix` = VALUES(`prix`), '
        . '`disponible` = VALUES(`disponible`)'
    );
    $saveLine = $pdo->prepare(
        'INSERT INTO `ligne_commande` (`commande_id`, `plat_id`, `quantite`, `prix_unitaire`, `total_ligne`, `note_cuisson`) '
        . 'VALUES (?, ?, ?, ?, ?, ?)'
    );
    $saveInvoice = $pdo->prepare(
        'INSERT INTO `facture` (`numero_facture`, `commande_id`, `caissier_id`, `sous_total`, `remise_pourcent`, '
        . '`remise_montant`, `accord_gerant_remise`, `total_net`, `mode_paiement`, `montant_recu`, `monnaie_rendue`, '
        . '`reference_transaction`, `client_email`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) '
        . 'ON DUPLICATE KEY UPDATE `caissier_id` = VALUES(`caissier_id`), `sous_total` = VALUES(`sous_total`), '
        . '`remise_pourcent` = VALUES(`remise_pourcent`), `remise_montant` = VALUES(`remise_montant`), '
        . '`accord_gerant_remise` = VALUES(`accord_gerant_remise`), `total_net` = VALUES(`total_net`), '
        . '`mode_paiement` = VALUES(`mode_paiement`), `montant_recu` = VALUES(`montant_recu`), '
        . '`monnaie_rendue` = VALUES(`monnaie_rendue`), `reference_transaction` = VALUES(`reference_transaction`), '
        . '`client_email` = VALUES(`client_email`)'
    );

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) $pdo->beginTransaction();

    try {
      foreach ($orders as $order) {
        if (!is_array($order) || empty($order['orderNumber']) || empty($order['tableNumber'])) {
            continue;
        }
        $number = (string) $order['orderNumber'];
        $status = (string) ($order['status'] ?? 'en_attente');
        $allowedStatuses = ['en_attente', 'en_preparation', 'prete', 'servie', 'payee', 'annulee'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'en_attente';
        }

        $findTable->execute([(int) $order['tableNumber']]);
        $tableId = (int) $findTable->fetchColumn();
        if ($tableId < 1) {
            continue;
        }

        $findServer->execute([(string) ($order['serverName'] ?? '')]);
        $serverId = (int) $findServer->fetchColumn();
        if ($serverId < 1) {
            $serverId = $defaultServer;
        }

        $toSqlDate = static function ($value): ?string {
            if (!is_string($value) || $value === '') return null;
            $timestamp = strtotime($value);
            return $timestamp === false ? null : date('Y-m-d H:i:s', $timestamp);
        };
        $createdAt = $toSqlDate($order['createdAt'] ?? null) ?? date('Y-m-d H:i:s');
        $saveOrder->execute([
            $number, $tableId, $serverId, $status,
            (float) ($order['subtotal'] ?? 0), (float) ($order['discountPercent'] ?? 0),
            (float) ($order['discountAmount'] ?? 0), (float) ($order['total'] ?? 0),
            !empty($order['sentToCashier']) ? 1 : 0, $createdAt,
            $toSqlDate($order['startedAt'] ?? null), $toSqlDate($order['readyAt'] ?? null),
            $toSqlDate($order['servedAt'] ?? null), $toSqlDate($order['paidAt'] ?? null),
        ]);

        $findOrder->execute([$number]);
        $dbOrderId = (int) $findOrder->fetchColumn();
        if ($dbOrderId < 1) {
            continue;
        }
        $lines = [];
        $allItemsMapped = true;
        foreach (($order['items'] ?? []) as $item) {
            if (!is_array($item)) continue;
            $dishCode = (string) ($item['dishId'] ?? '');
            $dishName = (string) ($item['name'] ?? '');
            $findDish->execute([$dishCode, $dishName]);
            $dishId = (int) $findDish->fetchColumn();
            if ($dishId < 1 && isset($catalogById[$dishCode])) {
                $dish = $catalogById[$dishCode];
                $findCategory->execute([(string) ($dish['category'] ?? '')]);
                $categoryId = (int) $findCategory->fetchColumn();
                if ($categoryId < 1) $categoryId = $defaultCategory;
                if ($categoryId > 0 && $dishName !== '') {
                    $createDish->execute([
                        $categoryId, $dishCode, $dishName, (string) ($dish['desc'] ?? ''),
                        (float) ($dish['price'] ?? $item['price'] ?? 0), (string) ($dish['image'] ?? ''),
                        (string) ($dish['origin'] ?? ''), max(0, (int) ($dish['prepTimeMin'] ?? 15)),
                        !empty($dish['available']) ? 1 : 0,
                    ]);
                    $findDish->execute([$dishCode, $dishName]);
                    $dishId = (int) $findDish->fetchColumn();
                }
            }
            if ($dishId < 1) {
                $allItemsMapped = false;
                continue;
            }
            $quantity = max(1, (int) ($item['qty'] ?? 1));
            $price = (float) ($item['price'] ?? 0);
            $lines[] = [$dbOrderId, $dishId, $quantity, $price, $quantity * $price, (string) ($item['note'] ?? '')];
        }
        if ($allItemsMapped) {
            $deleteLines->execute([$dbOrderId]);
            foreach ($lines as $line) $saveLine->execute($line);
        }

        if (($status === 'payee' || !empty($order['isPaid'])) && $defaultCashier > 0 && $allItemsMapped) {
            $paymentMethod = (string) ($order['paymentMethod'] ?? 'especes');
            if (!in_array($paymentMethod, ['especes', 'mobile_money', 'carte'], true)) $paymentMethod = 'especes';
            $saveInvoice->execute([
                'FACT-DB-' . $dbOrderId, $dbOrderId, $defaultCashier,
                (float) ($order['subtotal'] ?? 0), (float) ($order['discountPercent'] ?? 0),
                (float) ($order['discountAmount'] ?? 0), !empty($order['managerDiscountApproved']) ? 1 : 0,
                (float) ($order['total'] ?? 0), $paymentMethod,
                isset($order['amountReceived']) ? (float) $order['amountReceived'] : null,
                isset($order['changeReturned']) ? (float) $order['changeReturned'] : null,
                isset($order['transactionRef']) ? substr((string) $order['transactionRef'], 0, 100) : null,
                isset($order['clientEmail']) ? substr((string) $order['clientEmail'], 0, 120) : null,
            ]);
        }
      }
      if ($ownsTransaction) $pdo->commit();
    } catch (Throwable $error) {
      if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
      throw $error;
    }
}

try {
    $pdo = db();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `dm_app_state` (
            `state_key` VARCHAR(100) NOT NULL PRIMARY KEY,
            `state_value` MEDIUMTEXT NOT NULL,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $input = $method === 'POST'
        ? json_decode((string) file_get_contents('php://input'), true)
        : [];
    if (!is_array($input)) {
        respond(['success' => false, 'message' => 'Requête JSON invalide.'], 400);
    }

    if (($input['action'] ?? '') === 'bootstrap') {
        $state = $input['state'] ?? [];
        if (!is_array($state)) {
            respond(['success' => false, 'message' => 'État initial invalide.'], 400);
        }

        $count = (int) $pdo->query('SELECT COUNT(*) FROM `dm_app_state`')->fetchColumn();
        if ($count === 0) {
            $insert = $pdo->prepare('INSERT INTO `dm_app_state` (`state_key`, `state_value`) VALUES (?, ?)');
            foreach ($state as $key => $value) {
                if (is_string($key) && strpos($key, 'dm_') === 0 && is_string($value)) {
                    $insert->execute([$key, $value]);
                }
            }
        }
        $tableState = $pdo->prepare('SELECT `state_value` FROM `dm_app_state` WHERE `state_key` = ?');
        $tableState->execute(['dm_tables_v1']);
        $savedTables = $tableState->fetchColumn();
        if (is_string($savedTables)) {
            syncTableStatuses($pdo, $savedTables);
        }
        $orderState = $pdo->prepare('SELECT `state_value` FROM `dm_app_state` WHERE `state_key` = ?');
        $orderState->execute(['dm_orders_v1']);
        $savedOrders = $orderState->fetchColumn();
        if (is_string($savedOrders)) {
            syncOrders($pdo, $savedOrders);
        }
        $userState = $pdo->prepare('SELECT `state_value` FROM `dm_app_state` WHERE `state_key` = ?');
        $userState->execute(['dm_users_v1']);
        $savedUsers = $userState->fetchColumn();
        if (is_string($savedUsers)) syncUsers($pdo, $savedUsers);
    } elseif (($input['action'] ?? '') === 'save') {
        $key = $input['key'] ?? '';
        $value = $input['value'] ?? null;
        if (!is_string($key) || !preg_match('/^dm_[a-z0-9_]{1,96}$/i', $key) || !is_string($value)) {
            respond(['success' => false, 'message' => 'Clé ou valeur invalide.'], 400);
        }
        $user = dm_current_user();
        if (in_array($key, ['dm_users_v1', 'dm_dishes_v1', 'dm_categories_v1'], true)
            && ($user['role'] ?? '') !== 'gerant') {
            respond(['success' => false, 'message' => 'Droits insuffisants pour cette modification.'], 403);
        }

        $pdo->beginTransaction();
        $save = $pdo->prepare(
            'INSERT INTO `dm_app_state` (`state_key`, `state_value`) VALUES (?, ?) '
            . 'ON DUPLICATE KEY UPDATE `state_value` = VALUES(`state_value`)'
        );
        $save->execute([$key, $value]);
        if ($key === 'dm_tables_v1') {
            syncTableStatuses($pdo, $value);
        } elseif ($key === 'dm_orders_v1') {
            syncOrders($pdo, $value);
        } elseif ($key === 'dm_users_v1') {
            syncUsers($pdo, $value);
        }
        $pdo->commit();
    } else {
        respond(['success' => false, 'message' => 'Action inconnue.'], 400);
    }

    $rows = $pdo->query('SELECT `state_key`, `state_value` FROM `dm_app_state`')->fetchAll();
    $state = [];
    foreach ($rows as $row) {
        $state[$row['state_key']] = $row['state_value'];
    }
    $currentUser = dm_current_user();
    if (($currentUser['role'] ?? '') !== 'gerant') unset($state['dm_users_v1']);
    respond(['success' => true, 'state' => $state]);
} catch (Throwable $error) {
    error_log('DineManager state API: ' . $error->getMessage());
    respond(['success' => false, 'message' => 'Connexion à la base impossible. Vérifiez MySQL et la configuration.'], 500);
}
