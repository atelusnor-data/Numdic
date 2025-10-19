<?php
// Bloc de connexion à la base de données
try {
    // Création d'un objet PDO pour la connexion à MySQL
    // Format: new PDO('type:host;dbname=nom_base', 'utilisateur', 'mot_de_passe')
    $pdo = new PDO('mysql:host=localhost;dbname=xxx', 'xxx', '&xxx;');
} catch (Exception $e) {
    // En cas d'erreur, arrêt du script et affichage du message d'erreur
    die('Erreur : ' . $e->getMessage());
}

// Requête pour récupérer les productions avec jointures multiples
// Cette requête SQL combine 3 tables:
// - productions (p): contient les textes des élèves
// - eleves (e): informations sur les élèves
// - dictees (d): textes de référence des dictées
// La commande ORDER BY trie les résultats par date (plus récentes en premier)
$productions = $pdo->query("SELECT p.id_production, p.texte_reconnu, p.texte_corrige, d.contenu, p.date_soumission, p.image_path, 
                                   e.nom, e.prenom, d.titre AS titre_dictee
                            FROM productions p 
                            JOIN eleves e ON p.id_eleve = e.id_eleve
                            JOIN dictees d ON p.id_dictee = d.id_dictee
                            ORDER BY p.date_soumission DESC")->fetchAll(PDO::FETCH_ASSOC);
// fetchAll(PDO::FETCH_ASSOC) récupère tous les résultats sous forme de tableau associatif

// Requête pour récupérer toutes les dictées de référence
// Cette requête simple sélectionne tous les champs nécessaires de la table dictees
$dictees = $pdo->query("SELECT id_dictee, titre, contenu FROM dictees")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestionnaire de dictées</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>Dictée Numérique</h1>
    <nav>
      <ul>
        <li><a href="index.html">Accueil</a></li>
        <li><a href="ocr.php">Numérisation et correction</a></li>
        <li><a href="gestionnaire.php">Gestionnaire de dictées</a></li>
        <li><a href="enregistrer-dictee.php">Ajouter des dictées</a></li>
      </ul>
    </nav>
</header>

<main>
<!-- Navigation entre les deux vues principales -->
<div class="box-navigation">
	<button class="switch-btn" onclick="switchView('productions')">📄 Liste des productions</button>
	<button class="switch-btn" onclick="switchView('dictees')">📘 Liste des dictées</button>
</div>

<!-- Actions disponibles sur les productions -->
<div class="box-actions">
  <form method="POST" action="telecharger_csv_total.php" style="display: inline;">
    <button type="submit">⬇️ Télécharger toutes les productions (CSV)</button>
  </form>
  <form method="POST" action="analyse.php" style="display:inline;">
    <button type="submit">🧠 Analyser les productions</button>
  </form>
</div>

<!-- Vue des productions des élèves -->
<section id="view-productions">
    <table>
      <thead>
        <tr>
          <th>ID Production</th>
          <th>Élève</th>
          <th>Titre de la dictée</th>
          <th>Texte reconnu</th>
          <th>Texte corrigé</th>
          <th>Contenu dictée</th>
          <th>Date de soumission</th>
          <th>Image</th>
          <th>Exporter ligne</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($productions as $p): ?>
          <!-- Boucle foreach qui parcourt chaque production récupérée -->
          <tr>
            <td><?= $p['id_production'] ?></td>
            <td><?= htmlspecialchars($p['prenom'] . " " . $p['nom']) ?></td>
            <td><?= htmlspecialchars($p['titre_dictee']) ?></td> <!-- Titre de la dictée -->
            <td><?= nl2br(htmlspecialchars($p['texte_reconnu'])) ?></td>
            <td><?= nl2br(htmlspecialchars($p['texte_corrige'])) ?></td>
            <td><?= nl2br(htmlspecialchars($p['contenu'])) ?></td>
            <td><?= $p['date_soumission'] ?></td>
            <td><a href="<?= $p['image_path'] ?>" target="_blank">👁️ Voir</a></td>
            <td>
              <!-- Formulaire pour exporter une ligne spécifique en CSV -->
              <form method="POST" action="telecharger_csv_ligne.php">
                <!-- Les données sont encodées en base64 pour sécuriser la transmission -->
                <input type="hidden" name="ligne" value="<?= base64_encode(json_encode($p)) ?>">
                <button type="submit">⬇️ Exporter</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <!-- Vue des dictées de référence -->
  <section id="view-dictees" >
    <h2>Dictées de référence</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Titre</th><th>Contenu</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($dictees as $d): ?>
          <!-- Boucle foreach qui parcourt chaque dictée récupérée -->
          <tr>
            <td><?= $d['id_dictee'] ?></td>
            <td><?= htmlspecialchars($d['titre']) ?></td>
            <!-- nl2br convertit les retours à la ligne en balises <br> pour l'affichage HTML -->
            <!-- htmlspecialchars sécurise l'affichage en encodant les caractères spéciaux HTML -->
            <td><?= nl2br(htmlspecialchars($d['contenu'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</main>

<script>
// Fonction JavaScript pour basculer entre les deux vues
function switchView(view) {
  document.getElementById("view-productions").style.display = view === 'productions' ? 'block' : 'none';
  document.getElementById("view-dictees").style.display = view === 'dictees' ? 'block' : 'none';
}
</script>
</body>
</html>