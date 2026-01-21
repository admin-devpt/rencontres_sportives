<?php
require_once 'db.php';

$message = '';
$user_data = null;
$show_links = false;

// Vérifier si un email est dans le cookie
if (isset($_COOKIE['user_email'])) {
    $email = $_COOKIE['user_email'];
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM personne WHERE email = ?");
    $stmt->execute([$email]);
    $user_data = $stmt->fetch();
    
    if ($user_data) {
        $show_links = true;
    }
}

// Traitement du formulaire d'identification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = clean($_POST['email']);
    
    if (!empty($email)) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM personne WHERE email = ?");
        $stmt->execute([$email]);
        $user_data = $stmt->fetch();
        
        if ($user_data) {
            // L'email existe, créer le cookie et afficher le message de bienvenue
            setcookie('user_email', $email, time() + 3600 * 24 * 30, '/');
            setcookie('user_name', $user_data['prenom'] . ' ' . $user_data['nom'], time() + 3600 * 24 * 30, '/');
            $message = '<div class="message welcome">Bienvenue ' . htmlspecialchars($user_data['prenom'] . ' ' . $user_data['nom']) . ' !</div>';
            $show_links = true;
        } else {
            // L'email n'existe pas, rediriger vers la page d'inscription
            header('Location: ajout.php?email=' . urlencode($email));
            exit();
        }
    }
}

// Récupérer la liste des sports
$db = getDB();
$sports = $db->query("SELECT * FROM sport ORDER BY nom_sport ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site de Rencontres Sportives - Accueil</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>🏆 Rencontres Sportives</h1>
            <p>Trouvez des partenaires pour pratiquer votre sport préféré !</p>
        </header>
        
        <div class="content">
            <?php echo $message; ?>
            
            <div class="section">
                <h3>Sports disponibles sur notre plateforme</h3>
                <div class="sport-list">
                    <?php 
                    $sport_icons = ['⚽', '🏀', '🎾', '🏊', '🏐', '🏉', '🤾', '🚴', '🏃', '💪', '⛳', '🏓', '🥋', '🎿'];
                    foreach ($sports as $index => $sport): 
                        $icon = $sport_icons[$index % count($sport_icons)];
                    ?>
                        <div class="sport-item">
                            <span><?php echo $icon; ?></span>
                            <strong><?php echo htmlspecialchars($sport['nom_sport']); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <?php if (!$show_links): ?>
            <div class="section">
                <h3>Identifiez-vous</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email">Votre adresse e-mail :</label>
                        <input type="email" id="email" name="email" required placeholder="exemple@email.com">
                    </div>
                    <button type="submit" class="btn btn-primary">Se connecter</button>
                </form>
            </div>
            
            <div class="nav-links">
                <p>Pas encore inscrit ?</p>
                <a href="ajout.php" class="btn btn-link">S'inscrire maintenant</a>
            </div>
            <?php else: ?>
            <div class="nav-links">
                <a href="recherche.php" class="btn btn-primary">🔍 Rechercher des partenaires</a>
                <a href="ajout.php" class="btn btn-link">➕ S'inscrire pour un nouveau sport</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>