<?php
require_once 'db.php';

$message = '';
$user_data = null;
$email_prefill = '';

// Vérifier si l'utilisateur est déjà identifié
if (isset($_COOKIE['user_email'])) {
    $email = $_COOKIE['user_email'];
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM personne WHERE email = ?");
    $stmt->execute([$email]);
    $user_data = $stmt->fetch();
}

// Récupérer l'email depuis l'URL si présent
if (isset($_GET['email'])) {
    $email_prefill = clean($_GET['email']);
}

// Traitement de l'ajout d'un nouveau sport
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nouveau_sport'])) {
    $nouveau_sport = clean($_POST['nouveau_sport']);
    
    if (!empty($nouveau_sport)) {
        $db = getDB();
        try {
            $stmt = $db->prepare("INSERT INTO sport (nom_sport) VALUES (?)");
            $stmt->execute([$nouveau_sport]);
            $message = '<div class="message success">Le sport "' . htmlspecialchars($nouveau_sport) . '" a été ajouté avec succès !</div>';
            header('Refresh: 2; URL=ajout.php');
        } catch (PDOException $e) {
            $message = '<div class="message error">Ce sport existe déjà ou erreur lors de l\'ajout.</div>';
        }
    }
}

// Traitement de l'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inscription'])) {
    $nom = clean($_POST['nom']);
    $prenom = clean($_POST['prenom']);
    $departement = clean($_POST['departement']);
    $email = clean($_POST['email']);
    $id_sport = clean($_POST['sport']);
    $niveau = clean($_POST['niveau']);
    
    if (!empty($nom) && !empty($prenom) && !empty($departement) && !empty($email) && !empty($id_sport) && !empty($niveau)) {
        $db = getDB();
        
        try {
            // Vérifier si la personne existe déjà
            $stmt = $db->prepare("SELECT id FROM personne WHERE email = ?");
            $stmt->execute([$email]);
            $personne = $stmt->fetch();
            
            if ($personne) {
                // La personne existe, ajouter seulement la pratique
                $id_personne = $personne['id'];
                
                // Vérifier si cette pratique n'existe pas déjà
                $stmt = $db->prepare("SELECT * FROM pratique WHERE id_personne = ? AND id_sport = ?");
                $stmt->execute([$id_personne, $id_sport]);
                
                if ($stmt->fetch()) {
                    $message = '<div class="message error">Vous êtes déjà inscrit pour ce sport !</div>';
                } else {
                    $stmt = $db->prepare("INSERT INTO pratique (id_personne, id_sport, niveau) VALUES (?, ?, ?)");
                    $stmt->execute([$id_personne, $id_sport, $niveau]);
                    $message = '<div class="message success">Inscription réussie pour ce nouveau sport ! Votre ID est : ' . $id_personne . '</div>';
                }
            } else {
                // Nouvelle personne, tout créer
                $stmt = $db->prepare("INSERT INTO personne (nom, prenom, departement, email) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nom, $prenom, $departement, $email]);
                $id_personne = $db->lastInsertId();
                
                $stmt = $db->prepare("INSERT INTO pratique (id_personne, id_sport, niveau) VALUES (?, ?, ?)");
                $stmt->execute([$id_personne, $id_sport, $niveau]);
                
                // Créer les cookies
                setcookie('user_email', $email, time() + 3600 * 24 * 30, '/');
                setcookie('user_name', $prenom . ' ' . $nom, time() + 3600 * 24 * 30, '/');
                
                $message = '<div class="message success">Inscription réussie ! Votre identifiant est : ' . $id_personne . '</div>';
            }
        } catch (PDOException $e) {
            $message = '<div class="message error">Erreur lors de l\'inscription : ' . $e->getMessage() . '</div>';
        }
    } else {
        $message = '<div class="message error">Veuillez remplir tous les champs obligatoires.</div>';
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
    <title>Inscription - Site de Rencontres Sportives</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>📝 Inscription</h1>
            <p>Rejoignez notre communauté sportive !</p>
        </header>
        
        <div class="content">
            <?php echo $message; ?>
            
            <form method="POST" action="">
                <div class="section">
                    <h3>Vos informations personnelles</h3>
                    
                    <div class="form-group">
                        <label for="nom">Nom :</label>
                        <input type="text" id="nom" name="nom" required 
                               value="<?php echo $user_data ? htmlspecialchars($user_data['nom']) : ''; ?>"
                               <?php echo $user_data ? 'readonly' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label for="prenom">Prénom :</label>
                        <input type="text" id="prenom" name="prenom" required 
                               value="<?php echo $user_data ? htmlspecialchars($user_data['prenom']) : ''; ?>"
                               <?php echo $user_data ? 'readonly' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label for="departement">Département :</label>
                        <input type="text" id="departement" name="departement" required 
                               value="<?php echo $user_data ? htmlspecialchars($user_data['departement']) : ''; ?>"
                               <?php echo $user_data ? 'readonly' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">E-mail :</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo $user_data ? htmlspecialchars($user_data['email']) : htmlspecialchars($email_prefill); ?>"
                               <?php echo $user_data ? 'readonly' : ''; ?>>
                    </div>
                </div>
                
                <div class="section">
                    <h3>Choix du sport</h3>
                    
                    <div class="form-group">
                        <label for="sport">Sport :</label>
                        <select id="sport" name="sport" required>
                            <option value="">-- Sélectionnez un sport --</option>
                            <?php foreach ($sports as $sport): ?>
                                <option value="<?php echo $sport['id']; ?>">
                                    <?php echo htmlspecialchars($sport['nom_sport']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="niveau">Niveau :</label>
                        <select id="niveau" name="niveau" required>
                            <option value="">-- Sélectionnez votre niveau --</option>
                            <option value="débutant">Débutant</option>
                            <option value="confirmé">Confirmé</option>
                            <option value="pro">Pro</option>
                            <option value="supporter">Supporter</option>
                        </select>
                    </div>
                    
                    <div class="add-sport">
                        <div class="form-group">
                            <label for="nouveau_sport">Votre sport n'est pas dans la liste ?</label>
                            <input type="text" id="nouveau_sport" name="nouveau_sport" 
                                   placeholder="Nom du nouveau sport">
                        </div>
                        <button type="submit" class="btn btn-secondary btn-small">Ajouter</button>
                    </div>
                </div>
                
                <div style="margin-top: 30px;">
                    <button type="submit" name="inscription" class="btn btn-primary">S'inscrire</button>
                    <button type="reset" class="btn btn-secondary">Réinitialiser</button>
                </div>
            </form>
            
            <div class="nav-links">
                <a href="index.php" class="btn btn-link">🏠 Retour à l'accueil</a>
            </div>
        </div>
    </div>
</body>
</html>