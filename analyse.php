<?php
// Connexion à la base de données avec PDO
$pdo = new PDO('mysql:host=localhost;dbname=XXX', 'XXX', '&XXX;');

// Récupération des productions avec jointures sur les tables eleves et dictees
// pour obtenir les informations sur l'élève et le texte original de la dictée
$productions = $pdo->query("SELECT p.id_production, p.texte_corrige, d.contenu AS texte_original, e.nom, e.prenom, d.titre
                             FROM productions p
                             JOIN eleves e ON p.id_eleve = e.id_eleve
                             JOIN dictees d ON p.id_dictee = d.id_dictee")->fetchAll(PDO::FETCH_ASSOC);

// Analyse des dictées pour chaque production
$analyses = [];
foreach ($productions as $p) {
    // Conversion des textes en tableaux de mots, en minuscules pour faciliter la comparaison
    $original = preg_split('/\s+/', strtolower(trim($p['texte_original'])));
    $corrige = preg_split('/\s+/', strtolower(trim($p['texte_corrige'])));
    
    // Initialisation des compteurs et tableaux pour l'analyse
    $correct = 0;
    $omissions = [];
    $fautes = [];
    
    // Parcours des mots du texte original pour les comparer avec ceux du texte corrigé
    foreach ($original as $i => $mot) {
        if (!isset($corrige[$i])) {
            // Cas où le mot est absent du texte corrigé (omission)
            $omissions[] = $mot;
        } elseif ($corrige[$i] !== $mot) {
            // Cas où le mot est différent (faute d'orthographe)
            $fautes[] = $corrige[$i];
        } else {
            // Cas où le mot est correctement écrit
            $correct++;
        }
    }
    
    // Calcul du nombre total de mots dans le texte original
    $total = count($original);
    
    // Stockage des résultats d'analyse pour cette production
    $analyses[] = [
        'id_production' => $p['id_production'],
        'eleve' => $p['prenom'] . ' ' . $p['nom'],
        'titre_dictee' => $p['titre'],
        'total' => $total,
        'correct' => $correct,
        'omissions' => $omissions,
        'fautes' => $fautes,
        'score' => "$correct / $total" // Format du score: mots corrects / total des mots
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Analyse des dictées</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <h2>Résultat de l'analyse</h2>
  <!-- Formulaire pour exporter les résultats en CSV -->
  <form action="export_analyse_csv.php" method="post">
    <button type="submit">⬇️ Télécharger l'analyse CSV</button>
  </form>
  
  <!-- Tableau des résultats d'analyse -->
  <table border="1">
    <thead>
      <tr>
        <th>ID</th>
        <th>Élève</th>
        <th>Dictée</th>
        <th>Mots corrects</th>
        <th>Mots omis</th>
        <th>Fautes orthographe</th>
        <th>Score</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($analyses as $a): ?>
        <tr>
          <td><?= $a['id_production'] ?></td>
          <td><?= htmlspecialchars($a['eleve']) ?></td><!-- Protection contre les injections XSS -->
          <td><?= htmlspecialchars($a['titre_dictee']) ?></td><!-- Protection contre les injections XSS -->
          <td><?= $a['correct'] ?></td>
          <td><?= implode(', ', $a['omissions']) ?></td><!-- Affichage des mots omis séparés par des virgules -->
          <td><?= implode(', ', $a['fautes']) ?></td><!-- Affichage des fautes séparées par des virgules -->
          <td><?= $a['score'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>