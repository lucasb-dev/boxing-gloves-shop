<?php
/**
 * Ajouter un nouveau produit
 * Accessible uniquement aux administrateurs
 */

session_start();
require_once '../config/database.php';

// Vérifier que l'utilisateur est administrateur
if (!is_admin()) {
    redirect('../pages/connexion.php');
}

$errors = [];
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données
    $nom = clean_input($_POST['nom']);
    $description = clean_input($_POST['description']);
    $prix = floatval($_POST['prix']);
    $taille = clean_input($_POST['taille']);
    $poids = clean_input($_POST['poids']);
    $marque = clean_input($_POST['marque']);
    $couleur = clean_input($_POST['couleur']);
    $categorie = clean_input($_POST['categorie']);
    $quantite = intval($_POST['quantite']);
    
    // Validation
    if (empty($nom)) {
        $errors[] = "Le nom du produit est obligatoire.";
    }
    
    if ($prix <= 0) {
        $errors[] = "Le prix doit être supérieur à 0.";
    }
    
    if ($quantite < 0) {
        $errors[] = "La quantité ne peut pas être négative.";
    }
    
    // Gestion de l'upload d'image
    $image_name = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_extensions)) {
            $errors[] = "Format d'image non autorisé. Formats acceptés : jpg, jpeg, png, gif, webp.";
        } else {
            // Générer un nom unique pour l'image
            $image_name = uniqid() . '.' . $file_extension;
            $upload_path = '../assets/images/products/' . $image_name;
            
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $errors[] = "Erreur lors de l'upload de l'image.";
            }
        }
    } else {
        $image_name = 'default.jpg'; // Image par défaut si aucune image n'est uploadée
    }
    
    // Si aucune erreur, insérer dans la base de données
    if (empty($errors)) {
        try {
            // Démarrer une transaction
            $pdo->beginTransaction();
            
            // Insérer le produit
            $stmt = $pdo->prepare("
                INSERT INTO items (nom, description, prix, taille, poids, marque, couleur, categorie, image) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $nom, 
                $description, 
                $prix, 
                $taille, 
                $poids, 
                $marque, 
                $couleur, 
                $categorie, 
                $image_name
            ]);
            
            // Récupérer l'ID du produit inséré
            $item_id = $pdo->lastInsertId();
            
            // Insérer le stock
            $stmt = $pdo->prepare("INSERT INTO stock (id_item, quantite) VALUES (?, ?)");
            $stmt->execute([$item_id, $quantite]);
            
            // Valider la transaction
            $pdo->commit();
            
            $success = "Produit ajouté avec succès !";
            
            // Redirection après 2 secondes
            header("refresh:2;url=gestion-produits.php");
            
        } catch(PDOException $e) {
            // Annuler la transaction en cas d'erreur
            $pdo->rollBack();
            $errors[] = "Erreur lors de l'ajout du produit : " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <h1 class="mb-4">
            <i class="fas fa-plus-circle"></i> Ajouter un Produit
        </h1>
        
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="gestion-produits.php">Gestion des produits</a></li>
                <li class="breadcrumb-item active">Ajouter</li>
            </ol>
        </nav>
        
        <!-- Messages -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <div class="spinner-border spinner-border-sm ms-2" role="status">
                    <span class="visually-hidden">Redirection...</span>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Formulaire -->
        <div class="card">
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validateProduit()">
                    
                    <!-- Nom du produit -->
                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom du produit *</label>
                        <input type="text" class="form-control" id="nom" name="nom" 
                               value="<?php echo $_POST['nom'] ?? ''; ?>" required>
                    </div>
                    
                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo $_POST['description'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <!-- Prix -->
                        <div class="col-md-6 mb-3">
                            <label for="prix" class="form-label">Prix (€) *</label>
                            <input type="number" step="0.01" class="form-control" id="prix" name="prix" 
                                   value="<?php echo $_POST['prix'] ?? ''; ?>" required>
                        </div>
                        
                        <!-- Quantité en stock -->
                        <div class="col-md-6 mb-3">
                            <label for="quantite" class="form-label">Quantité en stock *</label>
                            <input type="number" class="form-control" id="quantite" name="quantite" 
                                   value="<?php echo $_POST['quantite'] ?? '0'; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Marque -->
                        <div class="col-md-4 mb-3">
                            <label for="marque" class="form-label">Marque</label>
                            <input type="text" class="form-control" id="marque" name="marque" 
                                   value="<?php echo $_POST['marque'] ?? ''; ?>">
                        </div>
                        
                        <!-- Poids -->
                        <div class="col-md-4 mb-3">
                            <label for="poids" class="form-label">Poids (oz)</label>
                            <select class="form-select" id="poids" name="poids">
                                <option value="8oz">8 oz</option>
                                <option value="10oz">10 oz</option>
                                <option value="12oz" selected>12 oz</option>
                                <option value="14oz">14 oz</option>
                                <option value="16oz">16 oz</option>
                                <option value="N/A">N/A</option>
                            </select>
                        </div>
                        
                        <!-- Taille -->
                        <div class="col-md-4 mb-3">
                            <label for="taille" class="form-label">Taille</label>
                            <select class="form-select" id="taille" name="taille">
                                <option value="S">S</option>
                                <option value="M">M</option>
                                <option value="L" selected>L</option>
                                <option value="XL">XL</option>
                                <option value="Unique">Unique</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Couleur -->
                        <div class="col-md-6 mb-3">
                            <label for="couleur" class="form-label">Couleur</label>
                            <input type="text" class="form-control" id="couleur" name="couleur" 
                                   value="<?php echo $_POST['couleur'] ?? ''; ?>">
                        </div>
                        
                        <!-- Catégorie -->
                        <div class="col-md-6 mb-3">
                            <label for="categorie" class="form-label">Catégorie *</label>
                            <select class="form-select" id="categorie" name="categorie" required>
                                <option value="entrainement">Entraînement</option>
                                <option value="competition">Compétition</option>
                                <option value="sac">Sac de frappe</option>
                                <option value="mma">MMA</option>
                                <option value="accessoires">Accessoires</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Upload d'image -->
                    <div class="mb-3">
                        <label for="image" class="form-label">Image du produit</label>
                        <input type="file" class="form-control" id="image" name="image" 
                               accept="image/*" onchange="previewImage(this)">
                        <small class="text-muted">Formats acceptés : JPG, JPEG, PNG, GIF, WEBP</small>
                        
                        <!-- Prévisualisation -->
                        <img id="image-preview" class="image-preview mt-3" style="display: none;">
                    </div>
                    
                    <hr>
                    
                    <!-- Boutons -->
                    <div class="d-flex justify-content-between">
                        <a href="gestion-produits.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enregistrer le produit
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>