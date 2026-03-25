<?php
$date_selectionnee = $_GET['date'] ?? date('Y-m-d');

$fichiers = [
    'Bowling' => 'bowling.xml',
    'Billard' => 'billard.xml',
    'Événement' => 'evenement.xml'
];

// --- LOGIQUE DE SUPPRESSION ---
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $file_target = $_GET['file'];
    $nom_target = trim(urldecode($_GET['nom']));
    $heure_target = trim($_GET['heure']);

    if (file_exists($file_target)) {
        $xml = simplexml_load_file($file_target);
        for ($i = 0; $i < count($xml->reservation); $i++) {
            $res = $xml->reservation[$i];
            if (trim((string)$res->nom) === $nom_target && trim((string)$res->heure) === $heure_target && trim((string)$res->date) === $date_selectionnee) {
                unset($xml->reservation[$i]);
                $xml->asXML($file_target);
                break;
            }
        }
        header("Location: planning.php?date=" . $date_selectionnee);
        exit();
    }
}

$toutes_les_resas = [];
foreach ($fichiers as $activite => $nom_fichier) {
    if (file_exists($nom_fichier) && filesize($nom_fichier) > 0) {
        $xml = simplexml_load_file($nom_fichier);
        foreach ($xml->reservation as $res) {
            if (trim((string)$res->date) === $date_selectionnee) {
                $toutes_les_resas[] = [
                    'activite' => $activite,
                    'heure'    => trim((string)$res->heure),
                    'nom'      => (string)$res->nom,
                    'prenom'   => (string)$res->prenom,
                    'nb'       => (int)($res->nb_personnes ?: 1),
                    'chaussures' => (string)$res->chaussures,
                    'tel'      => (string)$res->tel,
                    'file'     => $nom_fichier
                ];
            }
        }
    }
}

usort($toutes_les_resas, function($a, $b) {
    return strcmp($a['heure'], $b['heure']);
});
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Planning Admin - Châteaubriant</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_blue.css">
    
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/fr.js"></script>

    <style>
        body { margin: 0; padding: 0; font-family: 'Montserrat', sans-serif; background-color: #f0f4f8; color: #2d3436; }

        .admin-banner {
            width: 100%; height: 120px;
            background-image: url('images/banni.jpg');
            background-size: cover; background-position: center;
            display: flex; align-items: center; justify-content: center;
            border-bottom: 4px solid #ff4d4d;
        }

        .admin-banner h1 {
            color: white !important; text-transform: uppercase; font-weight: 900;
            letter-spacing: 2px; text-shadow: 2px 2px 8px rgba(0,0,0,0.5); margin: 0;
        }

        .planning-container { padding: 40px; max-width: 1300px; margin: auto; }

        .header-planning { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }

        /* LOOK DU BOUTON DE DATE */
        #date-select {
            padding: 12px 25px;
            border-radius: 50px;
            background: #ffffff !important;
            color: #000000 !important; /* TEXTE NOIR PUR */
            border: 3px solid #3498db;
            font-weight: 900;
            font-size: 1.1rem;
            width: 250px;
            text-align: center;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        /* TABLEAU PROFESSIONNEL */
        .table-planning { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .table-planning th { background: #ff4d4d; color: white; padding: 18px; text-transform: uppercase; font-weight: 900; }
        .table-planning td { padding: 15px; border-bottom: 1px solid #dfe6e9; color: #000000 !important; font-weight: 600; }

        .badge-activite { padding: 6px 12px; border-radius: 6px; font-weight: 900; color: white; text-transform: uppercase; font-size: 11px; }
        .Bowling { background: #0984e3; }
        .Billard { background: #27ae60; }
        .Événement { background: #6c5ce7; }

        tfoot tr { background: #ffeaa7; font-weight: 900; font-size: 1.2rem; }
/* CIBLE LE CHAMP GÉNÉRÉ PAR FLATPICKR */
.flatpickr-input.form-control.input,
.flatpickr-input + input,
#date-select {
    display: inline-block !important;
    padding: 12px 25px !important;
    border-radius: 50px !important;
    background-color: #ffffff !important;
    color: #000000 !important; /* NOIR PUR */
    border: 3px solid #3498db !important;
    font-weight: 900 !important;
    font-size: 1.1rem !important;
    width: 280px !important;
    text-align: center !important;
    cursor: pointer !important;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1) !important;
    outline: none !important;
}

/* FORCE L'ÉCRITURE NOIRE MÊME SI LE NAVIGATEUR VEUT DU GRIS */
.flatpickr-input + input::placeholder { color: #000000 !important; }
    </style>
</head>
<body>

<div class="admin-banner">
    <h1>PLANNING GÉNÉRAL</h1>
</div>

<div class="planning-container">
    <div class="header-planning">
        <h2 style="margin:0; font-weight: 900; color: #2d3436;">RÉSERVATIONS DU JOUR</h2>
        <form method="GET" id="form-planning">
            <label for="date-select" style="font-weight: bold; margin-right: 10px;">CHOISIR UN JOUR :</label>
            <input type="text" id="date-select" name="date" value="<?php echo $date_selectionnee; ?>">
        </form>
    </div>

    <?php if (empty($toutes_les_resas)): ?>
        <div style="text-align: center; background: white; padding: 50px; border-radius: 15px;">
            <p style="font-size: 18px; color: #636e72;">Aucune réservation pour ce jour.</p>
        </div>
    <?php else: ?>
        <table class="table-planning">
            <thead>
                <tr>
                    <th>HEURE</th>
                    <th>ACTIVITÉ</th>
                    <th>CLIENT</th>
                    <th>PERS.</th>
                    <th>CHAUSSURES</th>
                    <th>CONTACT</th>
                    <th>PRIX TOTAL</th>
                    <th>ACTION</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $recettes_du_jour = 0;
                foreach ($toutes_les_resas as $r):
                    $totalLigne = 0; $prixAffiche = "—";
                    if ($r['activite'] === 'Bowling') {
                        $timestamp = strtotime($date_selectionnee);
                        $jourNum = date('w', $timestamp);
                        $prixUnitaire = ($jourNum == 5 || $jourNum == 6) ? 6 : 4;
                        $totalLigne = $r['nb'] * $prixUnitaire;
                        if ($r['chaussures'] === 'OUI') { $totalLigne += ($r['nb'] * 2); }
                        $recettes_du_jour += $totalLigne;
                        $prixAffiche = $totalLigne . " €";
                    }
                ?>
                <tr>
                    <td><strong><?php echo $r['heure']; ?></strong></td>
                    <td><span class="badge-activite <?php echo $r['activite']; ?>"><?php echo $r['activite']; ?></span></td>
                    <td><strong style="text-transform: uppercase;"><?php echo $r['nom']; ?></strong> <?php echo $r['prenom']; ?></td>
                    <td style="text-align: center;"><?php echo $r['nb']; ?></td>
                    <td style="text-align: center;">
                        <?php if ($r['activite'] === 'Bowling'): ?>
                            <strong style="color: <?php echo ($r['chaussures'] == 'OUI') ? '#27ae60' : '#d63031'; ?>;">
                                <?php echo $r['chaussures']; ?>
                            </strong>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?php echo $r['tel']; ?></td>
                    <td style="color: #ff4d4d; font-weight: 900;"><?php echo $prixAffiche; ?></td>
                    <td style="text-align: center;">
                        <a href="?action=delete&file=<?php echo $r['file']; ?>&nom=<?php echo urlencode($r['nom']); ?>&heure=<?php echo $r['heure']; ?>&date=<?php echo $date_selectionnee; ?>"
                           onclick="return confirm('Supprimer cette réservation ?');"
                           style="text-decoration:none; background:#fab1a0; padding:8px; border-radius:5px;">🗑️</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" style="text-align: right; padding: 20px;">TOTAL BOWLING DU JOUR :</td>
                    <td colspan="2" style="color: #d63031; padding: 20px;"><?php echo $recettes_du_jour; ?> €</td>
                </tr>
            </tfoot>
        </table>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    flatpickr("#date-select", {
        "locale": "fr",
        altInput: true,
        altFormat: "j F Y",
        dateFormat: "Y-m-d",
        altInputClass: "flatpickr-input form-control input",
        onChange: function() {
            document.getElementById('form-planning').submit();
        }
    });
});
</script>
</body>
</html>
