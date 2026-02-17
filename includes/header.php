<?php
// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Compter les articles dans le panier
$nb_panier = 0;
if (isset($_SESSION['panier']) && !empty($_SESSION['panier'])) {
    foreach ($_SESSION['panier'] as $item) {
        $nb_panier += $item['quantite'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KO Shop - Équipements de Boxe Professionnels</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Oswald:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/boxing-gloves-shop/assets/style.css">
</head>
<body>

    <!-- Barre supérieure -->
    <div class="topbar">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="topbar-left">
                <span><i class="fas fa-shipping-fast me-1"></i> Livraison gratuite dès 50€</span>
                <span class="ms-3 d-none d-md-inline"><i class="fas fa-shield-alt me-1"></i> Paiement sécurisé</span>
            </div>
            <div class="topbar-right d-none d-md-flex">
                <span><i class="fas fa-phone me-1"></i> +33 1 23 45 67 89</span>
            </div>
        </div>
    </div>

    <!-- Navbar principale -->
    <nav class="navbar navbar-expand-lg main-navbar">
        <div class="container">

            <!-- Logo -->
            <a class="navbar-brand logo-brand" href="/boxing-gloves-shop/index.php">
                <div class="logo-box">
                    <span class="logo-ko">KO</span>
                    <div class="logo-text-group">
                        <span class="logo-shop">SHOP</span>
                        <span class="logo-tagline">BOXING GEAR</span>
                    </div>
                </div>
            </a>

            <!-- Toggler mobile -->
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <i class="fas fa-bars text-white fs-4"></i>
            </button>

            <!-- Menu -->
            <div class="collapse navbar-collapse" id="navbarNav">

                <!-- Liens centre -->
                <ul class="navbar-nav mx-auto gap-1">
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="/boxing-gloves-shop/index.php">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="/boxing-gloves-shop/pages/articles.php">Boutique</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link nav-link-custom dropdown-toggle" href="#" data-bs-toggle="dropdown">Catégories</a>
                        <ul class="dropdown-menu dropdown-menu-custom">
                            <li><a class="dropdown-item dropdown-item-custom" href="/boxing-gloves-shop/pages/articles.php?categorie=entrainement"><i class="fas fa-dumbbell me-2 text-danger"></i>Entraînement</a></li>
                            <li><a class="dropdown-item dropdown-item-custom" href="/boxing-gloves-shop/pages/articles.php?categorie=competition"><i class="fas fa-trophy me-2 text-warning"></i>Compétition</a></li>
                            <li><a class="dropdown-item dropdown-item-custom" href="/boxing-gloves-shop/pages/articles.php?categorie=sac"><i class="fas fa-fist-raised me-2 text-primary"></i>Sac de frappe</a></li>
                            <li><a class="dropdown-item dropdown-item-custom" href="/boxing-gloves-shop/pages/articles.php?categorie=mma"><i class="fas fa-hand-rock me-2 text-success"></i>MMA</a></li>
                            <li><hr class="dropdown-divider border-secondary"></li>
                            <li><a class="dropdown-item dropdown-item-custom" href="/boxing-gloves-shop/pages/articles.php?categorie=accessoires"><i class="fas fa-box me-2 text-secondary"></i>Accessoires</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom" href="/boxing-gloves-shop/pages/qui-sommes-nous.php">À propos</a>
                    </li>
                </ul>

                <!-- Actions droite -->
                <div class="d-flex align-items-center gap-2">

                    <?php if (isset($_SESSION['user_id'])): ?>

                        <!-- Panier -->
                        <a href="/boxing-gloves-shop/pages/panier.php" class="cart-icon-btn">
                            <i class="fas fa-shopping-cart"></i>
                            <?php if ($nb_panier > 0): ?>
                                <span class="cart-badge"><?php echo $nb_panier; ?></span>
                            <?php endif; ?>
                        </a>

                        <!-- User dropdown -->
                        <div class="dropdown">
                            <button class="user-dropdown-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['prenom'], 0, 1)); ?></div>
                                <span class="d-none d-lg-inline ms-2"><?php echo htmlspecialchars($_SESSION['prenom']); ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom">
                                <li class="px-3 py-2">
                                    <p class="mb-0 fw-bold text-white"><?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?></p>
                                    <small class="text-muted"><?php echo htmlspecialchars($_SESSION['email']); ?></small>
                                </li>
                                <li><hr class="dropdown-divider border-secondary"></li>
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                    <li><a class="dropdown-item dropdown-item-custom" href="/boxing-gloves-shop/admin/dashboard.php"><i class="fas fa-tachometer-alt me-2 text-danger"></i>Administration</a></li>
                                    <li><hr class="dropdown-divider border-secondary"></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item dropdown-item-custom text-danger" href="/boxing-gloves-shop/pages/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a></li>
                            </ul>
                        </div>

                    <?php else: ?>

                        <!-- Panier (non connecté) -->
                        <a href="/boxing-gloves-shop/pages/connexion.php" class="cart-icon-btn">
                            <i class="fas fa-shopping-cart"></i>
                        </a>

                        <a href="/boxing-gloves-shop/pages/connexion.php" class="btn-nav-connexion">Connexion</a>
                        <a href="/boxing-gloves-shop/pages/inscription.php" class="btn-nav-inscription">S'inscrire</a>

                    <?php endif; ?>
                </div>

            </div>
        </div>
    </nav>

    <main>