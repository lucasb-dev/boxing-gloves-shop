<?php
/**
 * Gestion des produits - Liste et actions CRUD
 * Accessible uniquement aux administrateurs
 */

session_start();
require_once '../config/database.php';

// Vérifier que l'utilisateur est administrateur
if (!is_admin()) {
    redirect('../pages/connexion.php');
}

$message = '';
$error = '';

// Traitement de la suppression
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $id_to_delete = intval($_GET['delete']);
    
    try {
        // Supprimer le produit (cascade supprime aussi le stock)
        $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
        $stmt->execute([$id_to_delete]);
        
        $message = "Produit supprimé avec succès.";
    } catch(PDOException $e) {
        $error = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// Récupérer tous les produits avec leur stock
try {
    $stmt = $pdo->query("
        SELECT i.*, s.quantite 
        FROM items i 
        LEFT JOIN stock s ON i.id = s.id_item 
        ORDER BY i.date_publication DESC
    ");
    $produits = $stmt->fetchAll();
} catch(PDOException $e) {
    $produits = [];
    $error = "Erreur lors du chargement des produits.";
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="fas fa-boxes"></i> Gestion des Produits
        </h1>
    </div>
</div>

<!-- Messages -->
<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Actions -->
<div class="row mb-4">
    <div class="col-12">
        <a href="ajouter-produit.php" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Ajouter un nouveau produit
        </a>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Retour au dashboard
        </a>
    </div>
</div>

<!-- Table des produits -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Nom</th>
                                <th>Marque</th>
                                <th>Catégorie</th>
                                <th>Prix</th>
                                <th>Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($produits) > 0): ?>
                                <?php foreach ($produits as $produit): ?>
                                    <tr>
                                        <td><?php echo $produit['id']; ?></td>
                                        <td>
                                            <?php 
                                            $image_path = '../assets/images/products/' . $produit['image'];
                                            if (file_exists($image_path)) {
                                                echo '<img src="' . $image_path . '" alt="' . htmlspecialchars($produit['nom']) . '" style="width: 60px; height: 60px; object-fit: cover; border-radius: 5px;">';
                                            } else {
                                                echo '<div style="width: 60px; height: 60px; background-color: #e9ecef; border-radius: 5px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-image text-muted"></i></div>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($produit['nom']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($produit['poids']); ?> - <?php echo htmlspecialchars($produit['couleur']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($produit['marque']); ?></td>
                                        <td>
                                            <span class="badge badge-category">
                                                <?php echo htmlspecialchars($produit['categorie']); ?>
                                            </span>
                                        </td>
                                        <td><strong><?php echo number_format($produit['prix'], 2); ?> €</strong></td>
                                        <td>
                                            <?php
                                            $quantite = $produit['quantite'] ?? 0;
                                            if ($quantite > 10) {
                                                echo '<span class="badge badge-stock-ok">' . $quantite . '</span>';
                                            } elseif ($quantite > 0) {
                                                echo '<span class="badge badge-stock-low">' . $quantite . '</span>';
                                            } else {
                                                echo '<span class="badge badge-stock-out">0</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="modifier-produit.php?id=<?php echo $produit['id']; ?>" 
                                                   class="btn btn-sm btn-warning" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="gestion-images.php?id=<?php echo $produit['id']; ?>" 
                                                   class="btn btn-sm btn-info" title="Gérer les images">
                                                    <i class="fas fa-images"></i>
                                                </a>
                                                <a href="?delete=<?php echo $produit['id']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirmDelete('<?php echo htmlspecialchars($produit['nom']); ?>');"
                                                   title="Supprimer">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        Aucun produit disponible.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Résumé -->
<div class="row mt-4">
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <h3 class="text-primary"><?php echo count($produits); ?></h3>
                <p class="mb-0">Produits au total</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <h3 class="text-success">
                    <?php 
                    $stock_ok = array_filter($produits, fn($p) => ($p['quantite'] ?? 0) > 10);
                    echo count($stock_ok); 
                    ?>
                </h3>
                <p class="mb-0">En stock suffisant</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <h3 class="text-danger">
                    <?php 
                    $stock_bas = array_filter($produits, fn($p) => ($p['quantite'] ?? 0) < 5);
                    echo count($stock_bas); 
                    ?>
                </h3>
                <p class="mb-0">Stock faible ou rupture</p>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>