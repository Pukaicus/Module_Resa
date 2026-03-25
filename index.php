<?php
$success = false;
$prenom_client = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'reserver') {
    
    $act_brute = $_POST['activite'] ?? 'Bowling';
    // On convertit l'activité en nom de fichier (ex: événement -> evenement.xml)
    $file_cible = str_replace(['é', 'è', 'ê'], 'e', strtolower($act_brute)) . '.xml';

    if (!file_exists($file_cible) || filesize($file_cible) == 0) {
        file_put_contents($file_cible, '<?xml version="1.0" encoding="UTF-8"?><reservations></reservations>');
    }

    $xmlResa = simplexml_load_file($file_cible);
    
    if ($xmlResa !== false) {
        $nouvelleResa = $xmlResa->addChild('reservation');
        $nouvelleResa->addChild('nom', strtoupper(htmlspecialchars($_POST['nom'])));
        $nouvelleResa->addChild('prenom', htmlspecialchars($_POST['prenom']));
        $nouvelleResa->addChild('email', htmlspecialchars($_POST['email']));
        $nouvelleResa->addChild('tel', htmlspecialchars($_POST['tel']));
        $nouvelleResa->addChild('date', $_POST['date']);
        $nouvelleResa->addChild('heure', $_POST['heure']);
        $chaussures = isset($_POST['location_chaussures']) ? "OUI" : "NON";
        $nouvelleResa->addChild('chaussures', $chaussures);
        $nouvelleResa->addChild('nb_personnes', htmlspecialchars($_POST['nb_personnes']));

        $dom = new DOMDocument('1.0');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xmlResa->asXML());
        
        if ($dom->save($file_cible)) {
           header("Location: index.php?success=1&prenom=" . urlencode($_POST['prenom']) .
           "&act=" . urlencode($act_brute) .
           "&date=" . urlencode($_POST['date']) .
           "&heure=" . urlencode($_POST['heure']));
        exit();
       }
    }
}

if (isset($_GET['success'])) {
    $success = true;
    $prenom_client = htmlspecialchars($_GET['prenom']);
    $res_activite = htmlspecialchars($_GET['act'] ?? '');
    $res_date     = htmlspecialchars($_GET['date'] ?? '');
    $res_heure    = htmlspecialchars($_GET['heure'] ?? '');
}

$complets = [];
$fichiers = ['bowling.xml', 'billard.xml', 'evenement.xml'];
$quotas = ['bowling' => 6, 'billard' => 4, 'evenement' => 1];

foreach ($fichiers as $f) {
    if (file_exists($f) && filesize($f) > 0) {
        $xml_scan = @simplexml_load_file($f);
        if ($xml_scan) {
            $counts = [];
            $act_name = str_replace('.xml', '', $f);
            foreach ($xml_scan->reservation as $res) {
                $d = trim((string)$res->date);
                $h = trim((string)$res->heure);

                $key = $d . "_" . $h . "_" . ucfirst($act_name);
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
            foreach ($counts as $key => $nb) {
                if ($nb >= $quotas[$act_name]) {
                    $complets[] = $key;
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réservation - Chateaubriant</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/dark.css">
    
    <link rel="stylesheet" href="style.css?v=1.1">

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/fr.js"></script>
</head>

<body>

<body style="margin: 0; padding: 0;">
    <div class="header-banner" style="background-image: url('images/banni.jpg');">
        <div class="banner-content">
            <h1 style="color: #ffffff !important; font-weight: 900 !important;">
                BOWLING CHÂTEAUBRIANT
            </h1>
        </div>
    </div>
</div>

<div class="container">
        <div class="activities-grid">

<?php if ($success): ?>
    <div class="success-screen">
        <div class="success-card">
            <div class="success-icon">✓</div>
            <h2>C'est validé, <?php echo $prenom_client; ?> !</h2>
            
            <p>Ta session a été enregistrée avec succès.</p>

            <div class="reservation-summary">
                <p><strong>Activité :</strong> <?php echo $res_activite; ?></p>
                <p><strong>Date :</strong> <?php echo $res_date; ?></p>
                <p><strong>Heure :</strong> <?php echo $res_heure; ?></p>
            </div>

            <div class="rappel-paiement-success">
                <strong>Rappel : Paiement sur place par CB, Chèque ou Chèques Vacances.</strong>
            </div>

            <button onclick="window.location.href='index.php'" class="btn-reserve-red">Retour à l'accueil</button>
        </div>
    </div>
<?php else: ?>

    <div id="step1">
        <div class="activities-grid">
            <div class="activity-wrapper">
                <div class="activity-card" style="background-image: url('images/bowling.png');">
                    <div class="overlay"><h3 class="card-title">Bowling</h3></div>
                </div>
                <button type="button" class="btn-reserve-red" onclick="goToStep2('Bowling')">Réserver</button>
            </div>
            <div class="activity-wrapper">
                <div class="activity-card" style="background-image: url('images/billard.jpg');">
                    <div class="overlay"><h3 class="card-title">Billard</h3></div>
                </div>
                <button type="button" class="btn-reserve-red" onclick="goToStep2('Billard')">Réserver</button>
            </div>
            <div class="activity-wrapper">
                <div class="activity-card" style="background-image: url('images/evenement.jpg');">
                    <div class="overlay"><h3 class="card-title">Événement</h3></div>
                </div>
                <button type="button" class="btn-reserve-red" onclick="goToStep2('événement')">Réserver</button>
            </div>
        </div>
    </div>

        <form id="step2" class="hidden resa-modal" method="POST" onsubmit="return validerFormulaire()">
            <button type="button" onclick="location.reload()" class="btn-back">← RETOUR</button>
        
        <h2 id="display-activite">Sélectionnez une date</h2>
        
        <input type="hidden" name="action" value="reserver">
        <input type="hidden" name="activite" id="input-activite">
        
        <label for="date-picker">1. CHOISIR LA DATE :</label>
        <input type="text" name="date" id="date-picker" placeholder="Cliquer pour choisir une date" required>

        <div id="creneaux-container">
            <label for="input-heure">2. HORAIRES DISPONIBLES :</label>
            <div class="grid-creneaux" id="grid-creneaux"></div>
            <input type="hidden" name="heure" id="input-heure" required>
        </div>
        <div class="input-group" style="margin-bottom: 20px;">
            <div>
                <label for="nb_personnes">NOMBRE DE PERSONNES :</label>
                <select name="nb_personnes" id="nb_personnes" onchange="calculerTotal()" style="width: 100%; padding: 12px; border-radius: 8px; background: #2c3e50; color: white; border: 1px solid rgba(255,255,255,0.2);">
                    <?php for($i=1; $i<=20; $i++) {
                        echo "<option value='$i'>$i Personne" . ($i > 1 ? "s" : "") . "</option>";
                    } ?>
                </select>
            </div>
        </div>

        <div class="form-info-client">
            <h3 class="section-title">3. VOS INFORMATIONS :</h3>
            <div class="input-group">
                <div>
                    <label for="nom">NOM :</label>
                    <input type="text" name="nom" id="nom" placeholder="VOTRE NOM" required>
                </div>
                <div>
                    <label for="prenom">PRÉNOM :</label>
                    <input type="text" name="prenom" id="prenom" placeholder="VOTRE PRÉNOM" required>
                </div>
            </div>
            <div class="input-group">
                <div>
                    <label for="email">EMAIL :</label>
                    <input type="email" name="email" id="email" placeholder="CONTACT@EMAIL.FR" required>
                </div>
                <div>
                    <label for="tel">TÉLÉPHONE :</label>
                    <input type="tel" name="tel" id="tel" placeholder="0600000000" pattern="[0-9]{10}" maxlength="10" required>
                </div>
            </div>
        </div>

        <div id="bloc-chaussures" class="option-chaussures" style="margin-bottom: 20px; padding: 15px; background: rgba(255,255,255,0.05); border-radius: 10px;">
            <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                <input type="checkbox" name="location_chaussures" onchange="calculerTotal()" style="width: 20px; height: 20px;">
                <span>LOCATION DES CHAUSSURES (+2€ par personne)</span>
            </label>
        </div>

        <div id="affich-total" style="text-align: center; margin-bottom: 10px;"></div>

        <button type="submit" class="btn-confirm btn-reserve-red">
            CONFIRMER MA SESSION
        </button>

        <div style="margin-top: 15px; padding: 10px; border-top: 1px solid rgba(255, 77, 77, 0.3); text-align: center; color: #0e0b0b; font-size: 13px;">
            <p style="margin-bottom: 5px; color: #ff4d4d; font-weight: bold; text-transform: uppercase; font-size: 11px; letter-spacing: 1px;">
                ⚠️ Paiement sur place uniquement
            </p>
            <p style="opacity: 0.8;">
                Modes acceptés : <strong>CB • Chèques • ANCV</strong>
            </p>
        </div>

    </form>
    <?php endif; ?>
</div>

<script>
const listeComplets = <?php echo json_encode($complets); ?>;

function goToStep2(act) {
    document.getElementById('input-heure').value = "";
    document.querySelectorAll('.slot').forEach(el => el.classList.remove('selected'));
    document.getElementById('step1').classList.add('hidden');
    document.getElementById('step2').classList.remove('hidden');
    document.getElementById('display-activite').innerText = "RÉSERVER : " + act;
    document.getElementById('input-activite').value = act;

    const blocChaussures = document.getElementById('bloc-chaussures');
    if (act === 'Bowling') {
        blocChaussures.style.display = "block";
    } else {
        blocChaussures.style.display = "none";
        document.querySelector('input[name="location_chaussures"]').checked = false;
    }
    
    calculerTotal();
}

function selectHeure(h, element) {
    document.querySelectorAll('.slot').forEach(el => el.classList.remove('selected'));
    element.classList.add('selected');
    document.getElementById('input-heure').value = h;
}

function verifierDispo() {
    const picker = document.getElementById('date-picker')._flatpickr;
    if(!picker || picker.selectedDates.length === 0) return;

    const dateChoisie = picker.selectedDates[0];
    const jourSemaine = dateChoisie.getDay();
    const dateTechnique = picker.formatDate(dateChoisie, "Y-m-d");
    const activite = document.getElementById('input-activite').value;
    const grid = document.getElementById('grid-creneaux');
    
    // On enlève les accents pour comparer avec les clés des fichiers XML
    const actTechnique = activite.replace(/[éèê]/g, 'e');
    // On met la première lettre en majuscule
    const actClee = actTechnique.charAt(0).toUpperCase() + actTechnique.slice(1);
    
    const maintenant = new Date();
    const dateAujourdhui = picker.formatDate(maintenant, "Y-m-d");
    const heureActuelle = maintenant.getHours();
    
    grid.innerHTML = "";

    let heures = [];
    if (jourSemaine === 1) {
        grid.innerHTML = "<p style='color: #ff4d4d; grid-column: 1/-1;'>L'établissement est fermé le lundi.</p>";
        return;
    } else if (jourSemaine === 0){
        heures = ["14:00", "15:00", "16:00", "17:00", "18:00", "19:00"];
    } else {
        heures = ["15:00", "16:00", "17:00", "18:00", "19:00", "20:00", "21:00", "22:00", "23:00", "00:00"];
    }

    let prixBase = (jourSemaine === 5 || jourSemaine === 6) ? 6 : 4;

    heures.forEach(h => {
        const cleVerif = dateTechnique + "_" + h + "_" + actClee;
        const div = document.createElement('div');
        div.className = 'slot';
        
        const heureSlot = parseInt(h.split(':')[0]);
        const heureSlotCompare = (heureSlot === 0) ? 24 : heureSlot;
        const estTropTard = (dateTechnique === dateAujourdhui && heureSlotCompare <= heureActuelle);

        if (activite === 'Bowling') {
            div.innerHTML = `<strong>${h}</strong><br><small style="font-size:10px">${prixBase}€/pers</small>`;
        } else {
            div.innerHTML = `<strong>${h}</strong>`;
        }
        
        if (listeComplets.includes(cleVerif) || estTropTard) {
            div.classList.add('full');
            div.style.opacity = "0.2";
            div.style.pointerEvents = "none";
            div.style.textDecoration = "line-through";
        } else {
            div.onclick = function() { selectHeure(h, this); };
        }
        grid.appendChild(div);
    });
}

function calculerTotal() {
    const picker = document.getElementById('date-picker')._flatpickr;
    const affichage = document.getElementById('affich-total');
    const activite = document.getElementById('input-activite').value;

    if(!picker || picker.selectedDates.length === 0 || activite !== 'Bowling') {
        if(affichage) affichage.innerHTML = "";
        return;
    }

    const dateChoisie = picker.selectedDates[0];
    const jourSemaine = dateChoisie.getDay();
    const nbPers = parseInt(document.getElementById('nb_personnes').value);
    const veutChaussures = document.querySelector('input[name="location_chaussures"]').checked;

    let prixUnitaire = (jourSemaine === 5 || jourSemaine === 6) ? 6 : 4;
    let total = nbPers * prixUnitaire;
    if (veutChaussures) total += (nbPers * 2);

affichage.innerHTML = `
    <div style="background: #f1f1f1; padding: 15px; border-radius: 8px; border: 2px solid #ff4d4d; margin-top: 10px; text-align: center;">
        <strong style="font-size: 18px; color: #000000 !important;">
            TOTAL À RÉGLER SUR PLACE : <span style="color: #000000 !important; font-weight: 900;">${total}€</span>
        </strong>
    </div>`;
}

function validerFormulaire() {
    const heure = document.getElementById('input-heure').value;
    const date = document.getElementById('date-picker').value;

    if (!date) {
        alert("Merci de choisir une date.");
        return false;
    }
    if (!heure) {
        alert("Merci de cliquer sur un créneau horaire.");
        return false;
    }
    return true;
}

flatpickr("#date-picker", {
    "locale": "fr",
    altInput: true,
    altFormat: "j F Y",
    dateFormat: "Y-m-d",
    minDate: "today",
    maxDate: new Date().fp_incr(30),
    onChange: function() {
        verifierDispo();
        calculerTotal();
    }
});
</script>
</body>
</html>
