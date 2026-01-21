<?php
require_once 'db.php';

$message = '';
$resultats = [];
$search_sport = '';
$search_niveau = '';
$search_departement = '';

// Vérifier si l'utilisateur est connecté
if (!isset($_COOKIE['user_email'])) {
    // Rediriger vers la page d'inscription
    header('Location: ajout.php');
    exit();
}

$db = getDB();

// Récupérer les listes pour les formulaires
$sports = $db->query("SELECT * FROM sport ORDER BY nom_sport ASC")->fetchAll();
$departements = $db->query("SELECT DISTINCT departement FROM personne ORDER BY departement ASC")->fetchAll();

// Traitement de la recherche
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $search_sport = isset($_POST['sport']) ? clean($_POST['sport']) : '';
    $search_niveau = isset($_POST['niveau']) ? clean($_POST['niveau']) : '';
    $search_departement = isset($_POST['departement']) ? clean($_POST['departement']) : '';
    
    if (!empty($search_sport) && !empty($search_niveau) && !empty($search_departement)) {
        // Requête de recherche
        $sql = "SELECT p.nom, p.prenom, p.departement, p.email, s.nom_sport, pr.niveau
                FROM personne p
                INNER JOIN pratique pr ON p.id = pr.id_personne
                INNER JOIN sport s ON pr.id_sport = s.id
                WHERE s.id = ? AND pr.niveau = ? AND p.departement = ?
                ORDER BY p.nom ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$search_sport, $search_niveau, $search_departement]);
        $resultats = $stmt->fetchAll();
        
        if (count($resultats) == 0) {
            $message = '<div class="message error">Aucun partenaire trouvé avec ces critères.</div>';
        } else {
            $message = '<div class="message success">'. count($resultats) . ' partenaire(s) trouvé(s) !</div>';
        }
    } else {
        $message = '<div class="message error">Veuillez remplir tous les critères de recherche.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche - Site de Rencontres Sportives</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>🔍 Recherche de Partenaires</h1>
            <p>Trouvez des sportifs dans votre région !</p>
        </header>
        
        <div class="content">
            <?php if (isset($_COOKIE['user_name'])): ?>
                <div class="message welcome">
                    Bonjour <?php echo htmlspecialchars($_COOKIE['user_name']); ?> !
                </div>
            <?php endif; ?>
            
            <?php echo $message; ?>
            
            <form method="POST" action="">
                <div class="section">
                    <h3>Critères de recherche</h3>
                    
                    <div class="form-group">
                        <label for="sport">Sport :</label>
                        <select id="sport" name="sport" required>
                            <option value="">-- Sélectionnez un sport --</option>
                            <?php foreach ($sports as $sport): ?>
                                <option value="<?php echo $sport['id']; ?>" 
                                        <?php echo ($search_sport == $sport['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($sport['nom_sport']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="niveau">Niveau :</label>
                        <select id="niveau" name="niveau" required>
                            <option value="">-- Sélectionnez un niveau --</option>
                            <option value="débutant" <?php echo ($search_niveau == 'débutant') ? 'selected' : ''; ?>>Débutant</option>
                            <option value="confirmé" <?php echo ($search_niveau == 'confirmé') ? 'selected' : ''; ?>>Confirmé</option>
                            <option value="pro" <?php echo ($search_niveau == 'pro') ? 'selected' : ''; ?>>Pro</option>
                            <option value="supporter" <?php echo ($search_niveau == 'supporter') ? 'selected' : ''; ?>>Supporter</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="departement">Département :</label>
                        <select id="departement" name="departement" required>
                            <option value="">-- Sélectionnez un département --</option>
                            <?php foreach ($departements as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['departement']); ?>"
                                        <?php echo ($search_departement == $dept['departement']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['departement']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">🔍 Rechercher</button>
            </form>
            
            <?php if (!empty($resultats)): ?>
            <div class="section" style="margin-top: 30px;">
                <h3>Résultats de la recherche</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Département</th>
                            <th>Sport</th>
                            <th>Niveau</th>
                            <th>E-mail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resultats as $personne): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($personne['nom']); ?></td>
                            <td><?php echo htmlspecialchars($personne['prenom']); ?></td>
                            <td><?php echo htmlspecialchars($personne['departement']); ?></td>
                            <td><?php echo htmlspecialchars($personne['nom_sport']); ?></td>
                            <td><?php echo htmlspecialchars($personne['niveau']); ?></td>
                            <td>
                                <a href="mailto:<?php echo htmlspecialchars($personne['email']); ?>" 
                                   style="color: #667eea; text-decoration: none;">
                                    <?php echo htmlspecialchars($personne['email']); ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <div class="nav-links">
                <a href="index.php" class="btn btn-link">🏠 Accueil</a>
                <a href="ajout.php" class="btn btn-link">➕ S'inscrire pour un sport</a>
            </div>
        </div>
    </div>
</body>
</html>