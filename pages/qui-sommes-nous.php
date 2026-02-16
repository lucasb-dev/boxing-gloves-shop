<?php
/**
 * Page "Qui sommes-nous" - Présentation de l'entreprise
 */

session_start();
require_once '../config/database.php';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <h1 class="text-center mb-5">Qui sommes-nous ?</h1>
        
        <!-- Notre Histoire -->
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="card-title"><i class="fas fa-history text-danger"></i> Notre Histoire</h2>
                <p class="card-text">
                    Fondée en 2024, <strong>Boxing Gloves Shop</strong> est née de la passion de trois boxeurs 
                    professionnels qui ont décidé de mettre leur expertise au service des amateurs et professionnels 
                    de la boxe. Frustrés par la difficulté de trouver des équipements de qualité à des prix 
                    accessibles, nous avons créé cette boutique en ligne pour offrir le meilleur de l'équipement 
                    de boxe.
                </p>
                <p class="card-text">
                    Aujourd'hui, nous sommes fiers de servir des milliers de clients à travers la France et 
                    l'Europe, en proposant une sélection rigoureuse de gants de boxe et d'accessoires de 
                    grandes marques internationales.
                </p>
            </div>
        </div>

        <!-- Notre Mission -->
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="card-title"><i class="fas fa-bullseye text-danger"></i> Notre Mission</h2>
                <p class="card-text">
                    Notre mission est simple : <strong>rendre la boxe accessible à tous</strong> en proposant 
                    des équipements de qualité professionnelle à des prix justes. Nous croyons fermement que 
                    chaque boxeur, qu'il soit débutant ou champion, mérite d'avoir accès aux meilleurs outils 
                    pour progresser et atteindre ses objectifs.
                </p>
                <ul class="mt-3">
                    <li><strong>Qualité :</strong> Nous ne sélectionnons que les meilleures marques</li>
                    <li><strong>Expertise :</strong> Nos conseils proviennent de vrais professionnels</li>
                    <li><strong>Accessibilité :</strong> Des prix compétitifs sans compromis sur la qualité</li>
                    <li><strong>Service :</strong> Un accompagnement personnalisé pour chaque client</li>
                </ul>
            </div>
        </div>

        <!-- Notre Équipe -->
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="card-title"><i class="fas fa-users text-danger"></i> Notre Équipe</h2>
                <div class="row mt-4">
                    <div class="col-md-4 text-center mb-4">
                        <i class="fas fa-user-circle fa-5x text-danger mb-3"></i>
                        <h5>Marc Dupont</h5>
                        <p class="text-muted">Fondateur & Expert Boxe</p>
                        <p class="small">
                            15 ans d'expérience en boxe anglaise, ancien champion régional. 
                            Spécialiste en équipements d'entraînement.
                        </p>
                    </div>
                    <div class="col-md-4 text-center mb-4">
                        <i class="fas fa-user-circle fa-5x text-danger mb-3"></i>
                        <h5>Sophie Martin</h5>
                        <p class="text-muted">Co-fondatrice & Responsable Qualité</p>
                        <p class="small">
                            Boxeuse professionnelle, médaillée nationale. 
                            Garantit la qualité de chaque produit sélectionné.
                        </p>
                    </div>
                    <div class="col-md-4 text-center mb-4">
                        <i class="fas fa-user-circle fa-5x text-danger mb-3"></i>
                        <h5>Jean Lefebvre</h5>
                        <p class="text-muted">Co-fondateur & Coach</p>
                        <p class="small">
                            Entraîneur diplômé avec 20 ans d'expérience. 
                            Conseille nos clients sur le choix de leurs équipements.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Nos Valeurs -->
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="card-title"><i class="fas fa-heart text-danger"></i> Nos Valeurs</h2>
                <div class="row mt-4">
                    <div class="col-md-6 mb-3">
                        <h5><i class="fas fa-check-circle text-success"></i> Passion</h5>
                        <p>La boxe n'est pas qu'un sport, c'est un art de vivre. Cette passion guide chacune de nos décisions.</p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <h5><i class="fas fa-check-circle text-success"></i> Intégrité</h5>
                        <p>Nous croyons en la transparence et l'honnêteté dans toutes nos relations avec nos clients.</p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <h5><i class="fas fa-check-circle text-success"></i> Excellence</h5>
                        <p>Nous visons l'excellence dans chaque aspect de notre service, du produit à la livraison.</p>
                    </div>
                    <div class="col-md-6 mb-3">
                        <h5><i class="fas fa-check-circle text-success"></i> Communauté</h5>
                        <p>Nous soutenons activement la communauté de la boxe à travers des partenariats et sponsorings.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Nos Partenaires -->
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="card-title"><i class="fas fa-handshake text-danger"></i> Nos Partenaires</h2>
                <p class="card-text">
                    Nous collaborons avec les plus grandes marques de l'industrie de la boxe pour vous offrir 
                    le meilleur choix possible :
                </p>
                <div class="row text-center mt-4">
                    <div class="col-md-3 mb-3">
                        <h4 class="text-danger">Everlast</h4>
                    </div>
                    <div class="col-md-3 mb-3">
                        <h4 class="text-danger">Venum</h4>
                    </div>
                    <div class="col-md-3 mb-3">
                        <h4 class="text-danger">RDX</h4>
                    </div>
                    <div class="col-md-3 mb-3">
                        <h4 class="text-danger">Twins Special</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact -->
        <div class="card mb-4">
            <div class="card-body text-center">
                <h2 class="card-title"><i class="fas fa-envelope text-danger"></i> Contactez-nous</h2>
                <p class="card-text">
                    Vous avez des questions ? Notre équipe est à votre écoute !
                </p>
                <div class="row mt-4">
                    <div class="col-md-4">
                        <i class="fas fa-phone fa-2x text-danger mb-2"></i>
                        <p><strong>+33 1 23 45 67 89</strong></p>
                    </div>
                    <div class="col-md-4">
                        <i class="fas fa-envelope fa-2x text-danger mb-2"></i>
                        <p><strong>contact@boxinggloves.com</strong></p>
                    </div>
                    <div class="col-md-4">
                        <i class="fas fa-map-marker-alt fa-2x text-danger mb-2"></i>
                        <p><strong>75001 Paris, France</strong></p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>