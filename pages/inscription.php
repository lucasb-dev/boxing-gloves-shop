<?php
/**
 * Page d'inscription utilisateur
 * Permet aux nouveaux utilisateurs de créer un compte
 */

session_start();
require_once '../config/database.php';

// Si l'utilisateur est déjà connecté, rediriger vers l'accueil
if (is_logged_in()) {
    redirect('../index.php');
}

$errors = [];
$success = '';

// Traitement du formulaire d'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données
    $nom = clean_input($_POST['nom']);
    $prenom = clean_input($_POST['prenom']);
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $adresse = clean_input($_POST['adresse'] ?? '');
    $ville = clean_input($_POST['ville'] ?? '');
    $code_postal = clean_input($_POST['code_postal'] ?? '');
    
    // Validation côté serveur
    if (empty($nom)) {
        $errors[] = "Le nom est obligatoire.";
    }
    
    if (empty($prenom)) {
        $errors[] = "Le prénom est obligatoire.";
    }
    
    if (empty($email)) {
        $errors[] = "L'email est obligatoire.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide.";
    } else {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Cet email est déjà utilisé.";
        }
    }
    
    if (empty($password)) {
        $errors[] = "Le mot de passe est obligatoire.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }
    
    // Si aucune erreur, créer le compte
    if (empty($errors)) {
        try {
            // Hachage sécurisé du mot de passe
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insertion dans la base de données
            $stmt = $pdo->prepare("
                INSERT INTO users (nom, prenom, email, password, adresse, ville, code_postal) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $nom, 
                $prenom, 
                $email, 
                $password_hash, 
                $adresse, 
                $ville, 
                $code_postal
            ]);
            
            $success = "Compte créé avec succès ! Vous pouvez maintenant vous connecter.";
            
            // Redirection après 2 secondes
            header("refresh:2;url=connexion.php");
            
        } catch(PDOException $e) {
            $errors[] = "Erreur lors de la création du compte : " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-6 mx-auto">
        <div class="form-container">
            <h2 class="text-center mb-4">
                <i class="fas fa-user-plus text-danger"></i> Inscription
            </h2>
            
            <!-- Affichage des erreurs -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <!-- Affichage du message de succès -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                    <div class="spinner-border spinner-border-sm ms-2" role="status">
                        <span class="visually-hidden">Redirection...</span>
                    </div>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" onsubmit="return validateInscription()">
                <!-- Nom -->
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom *</label>
                    <input type="text" class="form-control" id="nom" name="nom" 
                           value="<?php echo $_POST['nom'] ?? ''; ?>" required>
                </div>
                
                <!-- Prénom -->
                <div class="mb-3">
                    <label for="prenom" class="form-label">Prénom *</label>
                    <input type="text" class="form-control" id="prenom" name="prenom" 
                           value="<?php echo $_POST['prenom'] ?? ''; ?>" required>
                </div>
                
                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?php echo $_POST['email'] ?? ''; ?>" required>
                </div>
                
                <!-- Mot de passe -->
                <div class="mb-3">
                    <label for="password" class="form-label">Mot de passe *</label>
                    <input type="password" class="form-control" id="password" name="password" 
                           required minlength="8">
                    <small class="text-muted">Minimum 8 caractères</small>
                </div>
                
                <!-- Confirmation mot de passe -->
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirmer le mot de passe *</label>
                    <input type="password" class="form-control" id="confirm_password" 
                           name="confirm_password" required minlength="8">
                </div>
                
                <hr>
                
                <h5 class="mb-3">Adresse de facturation (optionnel)</h5>
                
                <!-- Adresse -->
                <div class="mb-3">
                    <label for="adresse" class="form-label">Adresse</label>
                    <input type="text" class="form-control" id="adresse" name="adresse" 
                           value="<?php echo $_POST['adresse'] ?? ''; ?>">
                </div>
                
                <!-- Ville -->
                <div class="mb-3">
                    <label for="ville" class="form-label">Ville</label>
                    <input type="text" class="form-control" id="ville" name="ville" 
                           value="<?php echo $_POST['ville'] ?? ''; ?>">
                </div>
                
                <!-- Code postal -->
                <div class="mb-3">
                    <label for="code_postal" class="form-label">Code postal</label>
                    <input type="text" class="form-control" id="code_postal" name="code_postal" 
                           value="<?php echo $_POST['code_postal'] ?? ''; ?>" 
                           pattern="[0-9]{5}" maxlength="5">
                </div>
                
                <!-- Bouton de soumission -->
                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="fas fa-user-check"></i> Créer mon compte
                </button>
                
                <p class="text-center mb-0">
                    Déjà un compte ? 
                    <a href="connexion.php">Se connecter</a>
                </p>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>