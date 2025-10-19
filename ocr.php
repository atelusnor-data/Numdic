<?php 
// Connexion à la base de données avec gestion des erreurs
try {
    $pdo = new PDO('mysql:host=localhost;dbname=telnora', 'xxxx', '&xxxx;');
} catch (Exception $e) {
    die('Erreur : ' . $e->getMessage());
}

// Récupération des dictées pour peupler la liste déroulante
$dictées = [];
$sql = "SELECT id_dictee, titre FROM dictees";
$stmt = $pdo->query($sql);
if ($stmt) {
    $dictées = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Numérisation et correction</title>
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
  <h2>Numériser une dictée</h2>

  <!-- Formulaire pour envoyer l'image + infos de l'élève -->
  <!-- À la soumission, le traitement se fait dans ocr-handler.php -->
  <form id="ocrForm" enctype="multipart/form-data" method="POST" action="ocr-handler.php">
    <label for="imageInput">Image de la dictée :</label>
    <input type="file" name="image" id="imageInput" required>

    <label for="id_dictee">Choisir une dictée :</label>
    <select name="id_dictee" id="id_dictee" required>
      <option value="">-- Sélectionner une dictée --</option>
      <?php foreach ($dictées as $d): ?>
        <option value="<?= $d['id_dictee'] ?>"><?= htmlspecialchars($d['titre']) ?></option>
      <?php endforeach; ?>
    </select>

    <label for="nom">Nom de l’élève :</label>
    <input type="text" name="nom" id="nom" required>

    <label for="prenom">Prénom de l’élève :</label>
    <input type="text" name="prenom" id="prenom" required>

    <!-- Le texte reconnu et à corriger sera affiché APRÈS l’analyse OCR -->
    <!-- Donc on ne le met pas dans ce formulaire -->

    <button type="submit">Soumettre</button>
  </form>
</main>

</body>
</html>
