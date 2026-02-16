<?php
/**
 * Gestion des utilisateurs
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
    
    // Ne pas permettre la suppression de l'admin connecté
    if ($id_to_delete == $_SESSION['user_id']) {
        $error = "Vous ne pouvez pas supprimer votre propre compte.";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
            $stmt->execute([$id_to_delete]);
            
            if ($stmt->rowCount() > 0) {
                $message = "Utilisateur supprimé avec succès.";
            } else {
                $error = "Impossible de supprimer cet utilisateur.";
            }
        } catch(PDOException $e) {
            $error = "Erreur lors de la suppression : " . $e->getMessage();
        }
    }
}

// Récupérer tous les utilisateurs
try {
    $stmt = $pdo->query("
        SELECT id, nom, prenom, email, role, date_inscription 
        FROM users 
        ORDER BY date_inscription DESC
    ");
    $utilisateurs = $stmt->fetchAll();
    
    // Compter les commandes par utilisateur
    $commandes_count = [];
    foreach ($utilisateurs as $user) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE id_user = ?");
        $stmt->execute([$user['id']]);
        $commandes_count[$user['id']] = $stmt->fetch()['total'];
    }
    
} catch(PDOException $e) {
    $utilisateurs = [];
    $error = "Erreur lors du chargement des utilisateurs.";
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="mb-4">
            <i class="fas fa-users"></i> Gestion des Utilisateurs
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
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Retour au dashboard
        </a>
    </div>
</div>

<!-- Statistiques -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-users fa-3x text-primary mb-3"></i>
                <h3><?php echo count($utilisateurs); ?></h3>
                <p class="mb-0">Total Utilisateurs</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-user-shield fa-3x text-danger mb-3"></i>
                <h3>
                    <?php 
                    $admins = array_filter($utilisateurs, fn($u) => $u['role'] === 'admin');
                    echo count($admins); 
                    ?>
                </h3>
                <p class="mb-0">Administrateurs</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <i class="fas fa-user fa-3x text-success mb-3"></i>
                <h3>
                    <?php 
                    $users = array_filter($utilisateurs, fn($u) => $u['role'] === 'user');
                    echo count($users); 
                    ?>
                </h3>
                <p class="mb-0">Utilisateurs Standard</p>
            </div>
        </div>
    </div>
</div>

<!-- Table des utilisateurs -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom Complet</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Date d'inscription</th>
                                <th>Commandes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($utilisateurs) > 0): ?>
                                <?php foreach ($utilisateurs as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></strong>
                                            <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                <span class="badge bg-info ms-2">Vous</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <?php if ($user['role'] === 'admin'): ?>
                                                <span class="badge bg-danger">
                                                    <i class="fas fa-user-shield"></i> Admin
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-user"></i> User
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($user['date_inscription'])); ?></td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo $commandes_count[$user['id']] ?? 0; ?> commande(s)
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['role'] !== 'admin' && $user['id'] != $_SESSION['user_id']): ?>
                                                <a href="?delete=<?php echo $user['id']; ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?> ?');">
                                                    <i class="fas fa-trash"></i> Supprimer
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">Protégé</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Aucun utilisateur trouvé.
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

<!-- Informations supplémentaires -->
<div class="row mt-4">
    <div class="col-12">
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>Note :</strong> Les comptes administrateurs sont protégés et ne peuvent pas être supprimés depuis cette interface.
            Vous ne pouvez pas supprimer votre propre compte.
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>