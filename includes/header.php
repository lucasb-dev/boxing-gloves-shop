<?php
// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boxing Gloves Shop - Boutique de Gants de Boxe</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS personnalisé -->
    <link rel="stylesheet" href="/boxing-gloves-shop/assets/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-boxing-glove"></i> Boxing Gloves Shop
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/boxing-gloves-shop/index.php">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/boxing-gloves-shop/pages/qui-sommes-nous.php">Qui sommes-nous ?</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/boxing-gloves-shop/pages/articles.php">Articles</a>
                    </li>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Menu pour utilisateur connecté -->
                        <li class="nav-item">
                            <a class="nav-link" href="/boxing-gloves-shop/pages/panier.php">
                                <i class="fas fa-shopping-cart"></i> Panier
                                <?php if (isset($_SESSION['panier']) && count($_SESSION['panier']) > 0): ?>
                                    <span class="badge bg-danger"><?php echo count($_SESSION['panier']); ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['prenom']); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                    <li><a class="dropdown-item" href="/boxing-gloves-shop/admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Administration</a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="/boxing-gloves-shop/pages/logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <!-- Menu pour visiteur -->
                        <li class="nav-item">
                            <a class="nav-link" href="/boxing-gloves-shop/pages/inscription.php">Inscription</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/boxing-gloves-shop/pages/connexion.php">Connexion</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Container principal -->
    <main class="container my-4">