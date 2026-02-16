<?php
/**
 * Dashboard Admin - Interface d'administration
 * Accessible uniquement aux administrateurs
 */

session_start();
require_once '../config/database.php';

// Vérifier que l'utilisateur est administrateur
if (!is_admin()) {
    redirect('../pages/connexion.php');
}

// Statistiques
try {
    // Nombre total de produits
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM items");
    $total_produits = $stmt->fetch()['total'];
    
    // Nombre total d'utilisateurs
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
    $total_users = $stmt->fetch()['total'];
    
    // Nombre total de commandes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $total_commandes = $stmt->fetch()['total'];
    
    // Revenu total
    $stmt = $pdo->query("SELECT SUM(montant) as total FROM invoice WHERE statut = 'payee'");
    $revenu_total = $stmt->fetch()['total'] ?? 0;
    
    // Dernières commandes
    $stmt = $pdo->query("
        SELECT o.*, u.nom, u.prenom, i.nom as produit_nom 
        FROM orders o
        JOIN users u ON o.id_user = u.id
        JOIN items i ON o.id_item = i.id
        ORDER BY o.date_commande DESC
        LIMIT 5
    ");
    $dernieres_commandes = $stmt->fetchAll();
    
    // Produits en rupture de stock
    $stmt = $pdo->query("
        SELECT i.nom, s.quantite 
        FROM items i
        JOIN stock s ON i.id = s.id_item
        WHERE s.quantite < 5
        ORDER BY s.quantite ASC
    ");
    $produits_stock_bas = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des statistiques.";
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="fas fa-tachometer-alt"></i> Dashboard Administration
        </h1>
        <p class="lead">Bienvenue, <?php echo htmlspecialchars($_SESSION['prenom']); ?> !</p>
    </div>
</div>

<!-- Statistiques principales -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="admin-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Produits</h6>
                    <h3 class="mb-0"><?php echo $total_produits; ?></h3>
                </div>
                <i class="fas fa-boxes"></i>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="admin-card" style="background: linear-gradient(135deg, #28a745, #20873a);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Utilisateurs</h6>
                    <h3 class="mb-0"><?php echo $total_users; ?></h3>
                </div>
                <i class="fas fa-users"></i>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="admin-card" style="background: linear-gradient(135deg, #ffc107, #e0a800);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Commandes</h6>
                    <h3 class="mb-0"><?php echo $total_commandes; ?></h3>
                </div>
                <i class="fas fa-shopping-cart"></i>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="admin-card" style="background: linear-gradient(135deg, #17a2b8, #138496);">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Revenu Total</h6>
                    <h3 class="mb-0"><?php echo number_format($revenu_total, 2); ?> €</h3>
                </div>
                <i class="fas fa-euro-sign"></i>
            </div>
        </div>
    </div>
</div>

<!-- Menu rapide -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-3">
                    <i class="fas fa-tools"></i> Actions Rapides
                </h4>
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="ajouter-produit.php" class="btn btn-primary w-100">
                            <i class="fas fa-plus-circle"></i> Ajouter un produit
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="gestion-produits.php" class="btn btn-info w-100">
                            <i class="fas fa-list"></i> Gérer les produits
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="gestion-users.php" class="btn btn-success w-100">
                            <i class="fas fa-users-cog"></i> Gérer les utilisateurs
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="../index.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-home"></i> Retour au site
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Dernières commandes -->
    <div class="col-lg-7 mb-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">
                    <i class="fas fa-shopping-bag"></i> Dernières Commandes
                </h4>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Client</th>
                                <th>Produit</th>
                                <th>Qté</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($dernieres_commandes) > 0): ?>
                                <?php foreach ($dernieres_commandes as $commande): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($commande['date_commande'])); ?></td>
                                        <td><?php echo htmlspecialchars($commande['prenom'] . ' ' . $commande['nom']); ?></td>
                                        <td><?php echo htmlspecialchars($commande['produit_nom']); ?></td>
                                        <td><?php echo $commande['quantite']; ?></td>
                                        <td><?php echo number_format($commande['prix_unitaire'] * $commande['quantite'], 2); ?> €</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Aucune commande</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Alertes stock -->
    <div class="col-lg-5 mb-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">
                    <i class="fas fa-exclamation-triangle text-warning"></i> Alertes Stock
                </h4>
                
                <?php if (count($produits_stock_bas) > 0): ?>
                    <div class="list-group">
                        <?php foreach ($produits_stock_bas as $produit): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span><?php echo htmlspecialchars($produit['nom']); ?></span>
                                <span class="badge <?php echo $produit['quantite'] == 0 ? 'badge-stock-out' : 'badge-stock-low'; ?>">
                                    <?php echo $produit['quantite']; ?> en stock
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> Tous les produits ont un stock suffisant.
                    </div>
                <?php endif; ?>
                
                <a href="gestion-produits.php" class="btn btn-outline-primary w-100 mt-3">
                    Gérer le stock
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>