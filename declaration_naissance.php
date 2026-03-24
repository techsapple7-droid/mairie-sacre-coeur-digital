<?php
// ============================================================
//  declaration_naissance.php — Déclaration de naissance
//  Mairie de Sacré-Cœur, Dakar
// ============================================================
require_once 'config.php';
session_start();

// ── État initial
$success    = false;
$id_naissance = 0;
$errors     = [];
$old        = [];

// ============================================================
//  TRAITEMENT DU FORMULAIRE (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $conn = get_db_connection();

    // ── 1. Récupération et échappement de tous les champs
    $enfant_prenom         = trim(mysqli_real_escape_string($conn, $_POST['enfant_prenom']         ?? ''));
    $enfant_nom            = trim(mysqli_real_escape_string($conn, $_POST['enfant_nom']            ?? ''));
    $enfant_sexe           = trim(mysqli_real_escape_string($conn, $_POST['enfant_sexe']           ?? ''));
    $enfant_date_naissance = trim(mysqli_real_escape_string($conn, $_POST['enfant_date_naissance'] ?? ''));
    $enfant_heure_naissance= trim(mysqli_real_escape_string($conn, $_POST['enfant_heure_naissance']?? ''));
    $enfant_lieu_naissance = trim(mysqli_real_escape_string($conn, $_POST['enfant_lieu_naissance'] ?? ''));

    $pere_nom              = trim(mysqli_real_escape_string($conn, $_POST['pere_nom']              ?? ''));
    $pere_prenom           = trim(mysqli_real_escape_string($conn, $_POST['pere_prenom']           ?? ''));
    $pere_telephone        = trim(mysqli_real_escape_string($conn, $_POST['pere_telephone']        ?? ''));
    $pere_nationalite      = trim(mysqli_real_escape_string($conn, $_POST['pere_nationalite']      ?? ''));
    $pere_profession       = trim(mysqli_real_escape_string($conn, $_POST['pere_profession']       ?? ''));

    $mere_nom              = trim(mysqli_real_escape_string($conn, $_POST['mere_nom']              ?? ''));
    $mere_prenom           = trim(mysqli_real_escape_string($conn, $_POST['mere_prenom']           ?? ''));
    $mere_telephone        = trim(mysqli_real_escape_string($conn, $_POST['mere_telephone']        ?? ''));
    $mere_nationalite      = trim(mysqli_real_escape_string($conn, $_POST['mere_nationalite']      ?? ''));
    $mere_profession       = trim(mysqli_real_escape_string($conn, $_POST['mere_profession']       ?? ''));

    // Sauvegarde pour repopulation
    $old = $_POST;

    // ── 2. Validation
    // Enfant
    if (empty($enfant_nom))    $errors['enfant_nom']    = 'Le nom de l\'enfant est obligatoire.';
    if (empty($enfant_prenom)) $errors['enfant_prenom'] = 'Le prénom de l\'enfant est obligatoire.';

    if (!in_array($enfant_sexe, ['M', 'F'])) {
        $errors['enfant_sexe'] = 'Veuillez indiquer le sexe de l\'enfant.';
    }

    if (empty($enfant_date_naissance)) {
        $errors['enfant_date_naissance'] = 'La date de naissance est obligatoire.';
    } else {
        $ts = strtotime($enfant_date_naissance);
        if ($ts > time()) {
            $errors['enfant_date_naissance'] = 'La date de naissance ne peut pas être dans le futur.';
        }
        // Vérification délai légal (30 jours)
        $jours_ecoules = (time() - $ts) / 86400;
        if ($jours_ecoules > 30) {
            // Avertissement non bloquant, on l'affichera en alerte
            $old['retard_legal'] = true;
        }
    }

    if (empty($enfant_lieu_naissance)) {
        $errors['enfant_lieu_naissance'] = 'Le lieu de naissance est obligatoire.';
    }

    // Mère (obligatoire)
    if (empty($mere_nom))    $errors['mere_nom']    = 'Le nom de la mère est obligatoire.';
    if (empty($mere_prenom)) $errors['mere_prenom'] = 'Le prénom de la mère est obligatoire.';
    if (empty($mere_telephone)) {
        $errors['mere_telephone'] = 'Le téléphone de la mère est obligatoire.';
    }

    // ── 3. Insertion si aucune erreur
    if (empty($errors)) {

        // Champs optionnels nullables
        $heure_val    = !empty($enfant_heure_naissance) ? "'$enfant_heure_naissance'" : 'NULL';
        $pere_nom_val = !empty($pere_nom)    ? "'$pere_nom'"    : 'NULL';
        $pere_pre_val = !empty($pere_prenom) ? "'$pere_prenom'" : 'NULL';
        $pere_tel_val = !empty($pere_telephone)   ? "'$pere_telephone'"   : 'NULL';
        $pere_nat_val = !empty($pere_nationalite) ? "'$pere_nationalite'" : 'NULL';
        $pere_pro_val = !empty($pere_profession)  ? "'$pere_profession'"  : 'NULL';
        $mere_nat_val = !empty($mere_nationalite) ? "'$mere_nationalite'" : 'NULL';
        $mere_pro_val = !empty($mere_profession)  ? "'$mere_profession'"  : 'NULL';
        $mere_tel_val = !empty($mere_telephone)   ? "'$mere_telephone'"   : 'NULL';

        $sql = "INSERT INTO naissances (
                    enfant_nom, enfant_prenom, enfant_sexe,
                    enfant_date_naissance, enfant_heure_naissance, enfant_lieu_naissance,
                    pere_nom, pere_prenom, pere_telephone, pere_nationalite, pere_profession,
                    mere_nom, mere_prenom, mere_telephone, mere_nationalite, mere_profession,
                    statut
                ) VALUES (
                    '$enfant_nom', '$enfant_prenom', '$enfant_sexe',
                    '$enfant_date_naissance', $heure_val, '$enfant_lieu_naissance',
                    $pere_nom_val, $pere_pre_val, $pere_tel_val, $pere_nat_val, $pere_pro_val,
                    '$mere_nom', '$mere_prenom', $mere_tel_val, $mere_nat_val, $mere_pro_val,
                    'soumise'
                )";

        if (mysqli_query($conn, $sql)) {
            $success      = true;
            $id_naissance = mysqli_insert_id($conn);
            $old = [];
        } else {
            $errors['global'] = 'Erreur lors de l\'enregistrement : ' . mysqli_error($conn);
        }
    }

    mysqli_close($conn);
}

// Helpers
function field_class($errors, $key) {
    return isset($errors[$key])
        ? 'border-red-300 focus:border-red-400 focus:ring-red-100'
        : 'border-gray-200';
}
function old_val($old, $key) {
    return htmlspecialchars($old[$key] ?? '');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Déclaration de naissance — Mairie de Sacré-Cœur</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        display: ['"Cormorant Garamond"', 'serif'],
                        body:    ['"DM Sans"', 'sans-serif'],
                    },
                    colors: {
                        marine: { DEFAULT: '#0D2B55', light: '#1A3F7A', dark: '#091D3A' },
                        or:     { DEFAULT: '#C9941A', light: '#E8B84B', pale: '#FDF4E3' },
                        sable:  '#F5F0E8',
                        encre:  '#1C1C2E',
                        rose:   { soft: '#FFF1F3', medium: '#FDA4AF' },
                        bleu:   { soft: '#EFF6FF', medium: '#93C5FD' },
                    },
                    animation: {
                        'fade-up': 'fadeUp .55s ease forwards',
                        'pop':     'pop .5s cubic-bezier(.34,1.56,.64,1) forwards',
                        'bounce-soft': 'bounceSoft 2s ease-in-out infinite',
                        'draw':    'draw 1.4s ease forwards',
                    },
                    keyframes: {
                        fadeUp:     { from: { opacity:0, transform:'translateY(18px)' }, to: { opacity:1, transform:'translateY(0)' } },
                        pop:        { from: { opacity:0, transform:'scale(0.82)' },     to: { opacity:1, transform:'scale(1)' } },
                        bounceSoft: { '0%,100%':{ transform:'translateY(0)' }, '50%':{ transform:'translateY(-6px)' } },
                        draw:       { from:{ 'stroke-dashoffset':'200' }, to:{ 'stroke-dashoffset':'0' } },
                    },
                }
            }
        };
    </script>

    <style>
        * { font-family: 'DM Sans', sans-serif; }
        h1, h2, h3 { font-family: 'Cormorant Garamond', serif; }

        .field-input {
            transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
        }
        .field-input:focus {
            outline: none;
            border-color: #C9941A;
            box-shadow: 0 0 0 3px rgba(201,148,26,.14);
            background-color: #FFFDF7;
        }

        /* Onglets parent */
        .tab-btn { transition: all .2s ease; }
        .tab-btn.active {
            background: #0D2B55;
            color: #fff;
            box-shadow: 0 4px 12px rgba(13,43,85,.25);
        }

        /* Segment sexe */
        .sexe-btn { transition: all .22s ease; }
        .sexe-btn.selected-M {
            background: #EFF6FF; border-color: #3B82F6; color: #1D4ED8;
        }
        .sexe-btn.selected-F {
            background: #FFF1F3; border-color: #F43F5E; color: #BE123C;
        }

        /* Card section */
        .card-section {
            animation: fadeUp .5s ease forwards;
            opacity: 0;
        }
        /* Keyframes définis localement en fallback */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .gold-line { width: 40px; height: 3px; background: linear-gradient(90deg,#C9941A,#E8B84B); border-radius:2px; }

        /* Vertical bar section */
        .vbar { border-left: 3px solid; padding-left: 1rem; }
        .vbar-or  { border-color: #C9941A; }
        .vbar-blue{ border-color: #3B82F6; }
        .vbar-rose{ border-color: #F43F5E; }

        /* Submit button */
        .btn-submit {
            background: linear-gradient(135deg,#C9941A,#E8B84B);
            transition: all .25s ease;
        }
        .btn-submit:hover:not(:disabled) {
            box-shadow: 0 8px 28px rgba(201,148,26,.5);
            transform: translateY(-2px);
        }
        .btn-submit:disabled { opacity:.6; cursor:not-allowed; }

        /* Check SVG success */
        .check-path { stroke-dasharray:200; stroke-dashoffset:200; }
        .animate-draw { animation: draw 1.4s ease .4s forwards; }

        /* Stagger delays */
        .card-section:nth-child(1) { animation-delay:.05s }
        .card-section:nth-child(2) { animation-delay:.12s }
        .card-section:nth-child(3) { animation-delay:.19s }
        .card-section:nth-child(4) { animation-delay:.26s }
    </style>
</head>

<body class="bg-sable min-h-screen antialiased">

<!-- ══ HEADER ══════════════════════════════════════════════ -->
<header class="bg-marine shadow-lg">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <a href="index.php" class="flex items-center gap-3 group">
                <div class="w-9 h-9 flex-shrink-0">
                    <svg viewBox="0 0 48 48" fill="none">
                        <circle cx="24" cy="24" r="22" stroke="#C9941A" stroke-width="2"/>
                        <path d="M24 8L28 18H38L30 24L33 34L24 28L15 34L18 24L10 18H20L24 8Z"
                              fill="#C9941A" opacity=".85"/>
                        <circle cx="24" cy="24" r="4" fill="#E8B84B"/>
                    </svg>
                </div>
                <span class="text-white font-display text-lg group-hover:text-or transition-colors">
                    Mairie de Sacré-Cœur
                </span>
            </a>
            <a href="index.php"
               class="flex items-center gap-2 text-white/60 hover:text-or text-sm transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Retour à l'accueil
            </a>
        </div>
    </div>
</header>

<!-- ══ HERO ════════════════════════════════════════════════ -->
<div class="bg-gradient-to-br from-marine via-marine-light to-marine py-10 px-4 relative overflow-hidden">
    <!-- Pattern géométrique -->
    <div class="absolute inset-0 opacity-[.04]"
         style="background-image:radial-gradient(circle, #fff 1px, transparent 1px);background-size:28px 28px"></div>
    <!-- Accent décoratif -->
    <div class="absolute right-0 top-0 w-64 h-64 bg-or/10 rounded-full
                translate-x-1/2 -translate-y-1/2 blur-3xl"></div>

    <div class="max-w-5xl mx-auto relative z-10 flex items-start gap-5">
        <div class="w-14 h-14 rounded-2xl bg-or/20 flex items-center justify-center flex-shrink-0 mt-1 animate-bounce-soft">
            <svg class="w-7 h-7 text-or" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                      d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0
                         00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
        </div>
        <div>
            <p class="text-or text-xs font-semibold tracking-widest uppercase mb-1">État civil</p>
            <h1 class="text-white font-display text-3xl md:text-4xl leading-tight">
                Déclaration de naissance
            </h1>
            <p class="text-white/50 text-sm mt-1 max-w-xl">
                Enregistrez la naissance de votre enfant. La déclaration doit intervenir
                <strong class="text-or font-semibold">dans les 30 jours</strong> suivant la naissance.
            </p>
        </div>
    </div>
</div>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

<?php if ($success): ?>
<!-- ════════════════════════════════════════════════════════ -->
<!--                  MESSAGE DE SUCCÈS                      -->
<!-- ════════════════════════════════════════════════════════ -->
<div class="animate-pop flex flex-col items-center text-center py-14 px-6
            bg-white rounded-3xl shadow-xl border border-green-100 max-w-2xl mx-auto">

    <!-- Icône nouveau-né animée -->
    <div class="relative mb-8">
        <div class="w-28 h-28 rounded-full bg-green-50 flex items-center justify-center">
            <div class="w-20 h-20 rounded-full bg-green-100 flex items-center justify-center
                        animate-bounce-soft">
                <svg class="w-10 h-10 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                          d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>
        <!-- Cercle SVG animé -->
        <svg class="absolute inset-0 w-28 h-28" viewBox="0 0 100 100">
            <circle cx="50" cy="50" r="46" fill="none" stroke="#bbf7d0" stroke-width="2"/>
            <circle cx="50" cy="50" r="46" fill="none" stroke="#15803d" stroke-width="3"
                    stroke-linecap="round" class="check-path animate-draw"/>
        </svg>
    </div>

    <h2 class="font-display text-3xl text-marine mb-1">Naissance enregistrée !</h2>
    <div class="gold-line mx-auto mb-4"></div>
    <p class="text-encre/60 text-sm max-w-md mb-8">
        La déclaration de naissance a été soumise avec succès à la Mairie de Sacré-Cœur.
        Votre dossier sera vérifié et un acte de naissance vous sera délivré.
    </p>

    <!-- Référence dossier -->
    <div class="bg-marine/5 border border-marine/15 rounded-2xl px-8 py-4 mb-6 w-full max-w-sm text-left">
        <p class="text-xs font-semibold text-encre/40 uppercase tracking-widest mb-1">Référence dossier</p>
        <p class="font-mono text-2xl font-bold text-marine">
            #<?= str_pad($id_naissance, 6, '0', STR_PAD_LEFT) ?>
        </p>
        <p class="text-xs text-encre/40 mt-1">Soumis le <?= date('d/m/Y à H:i') ?></p>
    </div>

    <!-- Prochaines étapes -->
    <div class="w-full max-w-md text-left mb-8">
        <p class="text-xs font-semibold uppercase tracking-wider text-encre/40 mb-4">
            Ce qui se passe maintenant
        </p>
        <div class="space-y-3">
            <?php
            $nexts = [
                ['🔍', 'Vérification du dossier',        'Nos agents contrôlent les informations fournies.'],
                ['📋', 'Établissement de l\'acte',        'L\'acte de naissance officiel est rédigé et signé.'],
                ['📲', 'Notification',                    'Vous serez contacté(e) pour retirer le document.'],
            ];
            foreach ($nexts as $n):
            ?>
            <div class="flex items-start gap-3 p-3 rounded-xl bg-gray-50 border border-gray-100">
                <span class="text-xl flex-shrink-0"><?= $n[0] ?></span>
                <div>
                    <p class="text-sm font-semibold text-encre"><?= $n[1] ?></p>
                    <p class="text-xs text-encre/50 mt-0.5"><?= $n[2] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Info légale -->
    <div class="w-full max-w-md bg-amber-50 border border-amber-200 rounded-xl px-4 py-3
                flex gap-3 items-start text-left mb-8">
        <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75
                  1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1
                  1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                  clip-rule="evenodd"/>
        </svg>
        <p class="text-xs text-amber-800 leading-relaxed">
            <strong>Rappel légal :</strong> Si la déclaration est faite après 30 jours, un jugement supplétif
            d'acte de naissance sera nécessaire auprès du Tribunal Départemental.
        </p>
    </div>

    <div class="flex flex-col sm:flex-row gap-3 w-full max-w-sm">
        <a href="declaration_naissance.php"
           class="flex-1 btn-submit text-white text-sm font-semibold px-6 py-3 rounded-xl
                  text-center flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 4v16m8-8H4"/>
            </svg>
            Nouvelle déclaration
        </a>
        <a href="index.php"
           class="flex-1 border border-marine/20 text-marine text-sm font-medium px-6 py-3
                  rounded-xl text-center hover:bg-marine hover:text-white transition-colors">
            Accueil
        </a>
    </div>
</div>

<?php else: ?>
<!-- ════════════════════════════════════════════════════════ -->
<!--                      FORMULAIRE                         -->
<!-- ════════════════════════════════════════════════════════ -->

<!-- Alerte délai légal -->
<?php if (!empty($old['retard_legal'])): ?>
<div class="mb-5 flex gap-3 items-start bg-amber-50 border border-amber-300 rounded-xl px-4 py-3
            text-sm text-amber-900 animate-fade-up">
    <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
    </svg>
    <div>
        <strong>Délai légal dépassé :</strong> La date de naissance indiquée dépasse les 30 jours.
        La déclaration sera tout de même enregistrée, mais un jugement supplétif pourra être requis.
    </div>
</div>
<?php endif; ?>

<!-- Erreurs globales -->
<?php if (!empty($errors['global'])): ?>
<div class="mb-5 flex gap-3 items-start bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-800">
    <svg class="w-5 h-5 text-red-400 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
    </svg>
    <?= htmlspecialchars($errors['global']) ?>
</div>
<?php endif; ?>

<?php if (!empty($errors) && !isset($errors['global'])): ?>
<div class="mb-5 flex gap-3 items-start bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-sm text-amber-900">
    <svg class="w-5 h-5 text-amber-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
    </svg>
    Veuillez corriger les <strong><?= count($errors) ?> erreur(s)</strong> dans le formulaire.
</div>
<?php endif; ?>

<form action="declaration_naissance.php" method="POST" id="form-naissance" novalidate>

    <!-- ═══════════════════════════════════════════════════ -->
    <!-- SECTION 1 : Informations de l'enfant               -->
    <!-- ═══════════════════════════════════════════════════ -->
    <div class="card-section bg-white rounded-2xl shadow-sm border border-gray-100 mb-6 overflow-hidden">
        <!-- En-tête de section -->
        <div class="bg-gradient-to-r from-or/8 to-transparent px-6 py-5 border-b border-or/10
                    flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-or/15 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-or" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                </svg>
            </div>
            <div class="vbar vbar-or">
                <h2 class="font-display text-xl text-marine">Informations de l'enfant</h2>
                <p class="text-xs text-encre/45 mt-0.5">Identité et détails de la naissance</p>
            </div>
        </div>

        <div class="p-6">
            <!-- Sexe — sélecteur visuel -->
            <div class="mb-6">
                <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-2.5">
                    Sexe de l'enfant <span class="text-red-400">*</span>
                </label>
                <div class="flex gap-4">
                    <button type="button" id="btn-M" onclick="selectSexe('M')"
                            class="sexe-btn flex-1 border-2 rounded-2xl py-4 flex flex-col items-center gap-2
                                   <?= ($old['enfant_sexe'] ?? '') === 'M' ? 'selected-M border-blue-400 bg-blue-50' : 'border-gray-200' ?>">
                        <span class="text-3xl">👦</span>
                        <span class="font-semibold text-sm text-blue-700">Masculin</span>
                    </button>
                    <button type="button" id="btn-F" onclick="selectSexe('F')"
                            class="sexe-btn flex-1 border-2 rounded-2xl py-4 flex flex-col items-center gap-2
                                   <?= ($old['enfant_sexe'] ?? '') === 'F' ? 'selected-F border-rose-400 bg-rose-50' : 'border-gray-200' ?>">
                        <span class="text-3xl">👧</span>
                        <span class="font-semibold text-sm text-rose-700">Féminin</span>
                    </button>
                </div>
                <input type="hidden" name="enfant_sexe" id="enfant_sexe"
                       value="<?= old_val($old, 'enfant_sexe') ?>"/>
                <?php if (isset($errors['enfant_sexe'])): ?>
                <p class="text-red-500 text-xs mt-2 flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <?= htmlspecialchars($errors['enfant_sexe']) ?>
                </p>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                <!-- Nom enfant -->
                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                        Nom de famille <span class="text-red-400">*</span>
                    </label>
                    <input type="text" name="enfant_nom"
                           value="<?= old_val($old,'enfant_nom') ?>"
                           placeholder="NOM"
                           class="field-input w-full border <?= field_class($errors,'enfant_nom') ?>
                                  rounded-xl px-4 py-3 text-sm text-encre bg-white uppercase"/>
                    <?php if (isset($errors['enfant_nom'])): ?>
                    <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['enfant_nom']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Prénom enfant -->
                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                        Prénom(s) <span class="text-red-400">*</span>
                    </label>
                    <input type="text" name="enfant_prenom"
                           value="<?= old_val($old,'enfant_prenom') ?>"
                           placeholder="Prénom(s) de l'enfant"
                           class="field-input w-full border <?= field_class($errors,'enfant_prenom') ?>
                                  rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                    <?php if (isset($errors['enfant_prenom'])): ?>
                    <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['enfant_prenom']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Date de naissance -->
                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                        Date de naissance <span class="text-red-400">*</span>
                    </label>
                    <input type="date" name="enfant_date_naissance"
                           value="<?= old_val($old,'enfant_date_naissance') ?>"
                           max="<?= date('Y-m-d') ?>"
                           class="field-input w-full border <?= field_class($errors,'enfant_date_naissance') ?>
                                  rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                    <?php if (isset($errors['enfant_date_naissance'])): ?>
                    <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['enfant_date_naissance']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Heure de naissance -->
                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                        Heure de naissance
                        <span class="text-encre/30 font-normal normal-case tracking-normal ml-1">(si connue)</span>
                    </label>
                    <div class="relative">
                        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-encre/30"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <input type="time" name="enfant_heure_naissance"
                               value="<?= old_val($old,'enfant_heure_naissance') ?>"
                               class="field-input w-full border border-gray-200 rounded-xl
                                      pl-10 pr-4 py-3 text-sm text-encre bg-white"/>
                    </div>
                </div>

                <!-- Lieu de naissance (clinique/hôpital) -->
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                        Lieu de naissance (Clinique / Hôpital / Domicile) <span class="text-red-400">*</span>
                    </label>
                    <div class="relative">
                        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-encre/30"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <input type="text" name="enfant_lieu_naissance"
                               value="<?= old_val($old,'enfant_lieu_naissance') ?>"
                               placeholder="Ex: Clinique du Cap, Hôpital Principal de Dakar, Domicile Sacré-Cœur…"
                               class="field-input w-full border <?= field_class($errors,'enfant_lieu_naissance') ?>
                                      rounded-xl pl-10 pr-4 py-3 text-sm text-encre bg-white"/>
                    </div>
                    <?php if (isset($errors['enfant_lieu_naissance'])): ?>
                    <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['enfant_lieu_naissance']) ?></p>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════ -->
    <!-- SECTIONS PARENTS — Onglets                          -->
    <!-- ═══════════════════════════════════════════════════ -->
    <div class="card-section bg-white rounded-2xl shadow-sm border border-gray-100 mb-6 overflow-hidden">

        <!-- Onglets -->
        <div class="flex border-b border-gray-100">
            <button type="button" id="tab-pere" onclick="switchTab('pere')"
                    class="tab-btn active flex-1 py-4 text-sm font-semibold flex items-center
                           justify-center gap-2 rounded-tl-2xl">
                <span>👨</span> Informations du père
            </button>
            <button type="button" id="tab-mere" onclick="switchTab('mere')"
                    class="tab-btn flex-1 py-4 text-sm font-semibold flex items-center
                           justify-center gap-2 text-encre/60 hover:text-encre rounded-tr-2xl
                           border-l border-gray-100">
                <span>👩</span> Informations de la mère
                <span class="w-1.5 h-1.5 rounded-full bg-red-400 inline-block ml-1"
                      title="Obligatoire"></span>
            </button>
        </div>

        <!-- ── PANNEAU PÈRE ── -->
        <div id="panel-pere" class="p-6">
            <div class="vbar vbar-blue mb-5">
                <p class="text-sm font-semibold text-marine">Informations du père</p>
                <p class="text-xs text-encre/45">Facultatif — mais recommandé pour l'acte officiel</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">Nom</label>
                    <input type="text" name="pere_nom" value="<?= old_val($old,'pere_nom') ?>"
                           placeholder="NOM du père"
                           class="field-input w-full border border-gray-200 rounded-xl px-4 py-3 text-sm text-encre bg-white uppercase"/>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">Prénom(s)</label>
                    <input type="text" name="pere_prenom" value="<?= old_val($old,'pere_prenom') ?>"
                           placeholder="Prénom(s) du père"
                           class="field-input w-full border border-gray-200 rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">Téléphone</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-encre/40 text-sm">🇸🇳</span>
                        <input type="tel" name="pere_telephone" value="<?= old_val($old,'pere_telephone') ?>"
                               placeholder="+221 77 000 00 00"
                               class="field-input w-full border border-gray-200 rounded-xl pl-10 pr-4 py-3 text-sm text-encre bg-white"/>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">Nationalité</label>
                    <input type="text" name="pere_nationalite" value="<?= old_val($old,'pere_nationalite') ?>"
                           placeholder="Sénégalaise"
                           class="field-input w-full border border-gray-200 rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">Profession</label>
                    <input type="text" name="pere_profession" value="<?= old_val($old,'pere_profession') ?>"
                           placeholder="Ex: Commerçant, Enseignant, Ingénieur…"
                           class="field-input w-full border border-gray-200 rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                </div>

            </div>
        </div>

        <!-- ── PANNEAU MÈRE ── -->
        <div id="panel-mere" class="p-6 hidden">
            <div class="vbar vbar-rose mb-5">
                <p class="text-sm font-semibold text-marine">
                    Informations de la mère
                    <span class="text-xs font-normal text-red-500 ml-2">— Obligatoire</span>
                </p>
                <p class="text-xs text-encre/45">Ces informations sont requises pour l'acte de naissance</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                        Nom <span class="text-red-400">*</span>
                    </label>
                    <input type="text" name="mere_nom" value="<?= old_val($old,'mere_nom') ?>"
                           placeholder="NOM de la mère"
                           class="field-input w-full border <?= field_class($errors,'mere_nom') ?>
                                  rounded-xl px-4 py-3 text-sm text-encre bg-white uppercase"/>
                    <?php if (isset($errors['mere_nom'])): ?>
                    <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['mere_nom']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                        Prénom(s) <span class="text-red-400">*</span>
                    </label>
                    <input type="text" name="mere_prenom" value="<?= old_val($old,'mere_prenom') ?>"
                           placeholder="Prénom(s) de la mère"
                           class="field-input w-full border <?= field_class($errors,'mere_prenom') ?>
                                  rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                    <?php if (isset($errors['mere_prenom'])): ?>
                    <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['mere_prenom']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">
                        Téléphone <span class="text-red-400">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-encre/40 text-sm">🇸🇳</span>
                        <input type="tel" name="mere_telephone" value="<?= old_val($old,'mere_telephone') ?>"
                               placeholder="+221 77 000 00 00"
                               class="field-input w-full border <?= field_class($errors,'mere_telephone') ?>
                                      rounded-xl pl-10 pr-4 py-3 text-sm text-encre bg-white"/>
                    </div>
                    <?php if (isset($errors['mere_telephone'])): ?>
                    <p class="text-red-500 text-xs mt-1.5"><?= htmlspecialchars($errors['mere_telephone']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">Nationalité</label>
                    <input type="text" name="mere_nationalite" value="<?= old_val($old,'mere_nationalite') ?>"
                           placeholder="Sénégalaise"
                           class="field-input w-full border border-gray-200 rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-encre/60 uppercase tracking-wider mb-1.5">Profession</label>
                    <input type="text" name="mere_profession" value="<?= old_val($old,'mere_profession') ?>"
                           placeholder="Ex: Sage-femme, Commerçante, Infirmière…"
                           class="field-input w-full border border-gray-200 rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                </div>

            </div>
        </div>

    </div><!-- /card parents -->

    <!-- ═══════════════════════════════════════════════════ -->
    <!-- RÉCAPITULATIF LÉGAL                                 -->
    <!-- ═══════════════════════════════════════════════════ -->
    <div class="card-section bg-marine/4 border border-marine/12 rounded-2xl p-5 mb-8
                flex gap-4 items-start">
        <div class="w-10 h-10 rounded-xl bg-marine/10 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5 text-marine" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0
                         01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622
                         5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
        </div>
        <div class="text-sm text-marine/80">
            <p class="font-semibold text-marine mb-1">Attestation sur l'honneur</p>
            <p class="leading-relaxed text-xs text-encre/55">
                En soumettant ce formulaire, je certifie que les informations fournies sont exactes et
                sincères. Toute fausse déclaration est passible de sanctions conformément à la
                législation sénégalaise en vigueur.
            </p>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════ -->
    <!-- BOUTON SOUMETTRE                                    -->
    <!-- ═══════════════════════════════════════════════════ -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
        <p class="text-xs text-encre/40 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0
                         002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            Données chiffrées et traitées de façon confidentielle.
        </p>
        <button type="submit" id="btn-submit"
                class="btn-submit w-full sm:w-auto text-white font-semibold text-sm
                       px-10 py-4 rounded-2xl flex items-center justify-center gap-2.5
                       shadow-lg shadow-or/25">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438
                         0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806
                         1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0
                         01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42
                         0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42
                         3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
            </svg>
            Enregistrer la déclaration
        </button>
    </div>

</form>
<?php endif; ?>

</div><!-- /container -->

<!-- ══ FOOTER ══════════════════════════════════════════════ -->
<footer class="mt-16 border-t border-gray-200 py-6 text-center text-xs text-encre/35">
    © <?= date('Y') ?> Mairie de Sacré-Cœur — Dakar, Sénégal
</footer>

<script>
    // ── Sélection du sexe
    function selectSexe(sexe) {
        const btnM = document.getElementById('btn-M');
        const btnF = document.getElementById('btn-F');
        const input = document.getElementById('enfant_sexe');

        // Reset
        btnM.className = btnM.className.replace(/selected-\w+|border-blue-400|bg-blue-50|border-rose-400|bg-rose-50/g, '');
        btnF.className = btnF.className.replace(/selected-\w+|border-blue-400|bg-blue-50|border-rose-400|bg-rose-50/g, '');
        btnM.classList.add('border-gray-200');
        btnF.classList.add('border-gray-200');

        if (sexe === 'M') {
            btnM.classList.remove('border-gray-200');
            btnM.classList.add('selected-M', 'border-blue-400', 'bg-blue-50');
        } else {
            btnF.classList.remove('border-gray-200');
            btnF.classList.add('selected-F', 'border-rose-400', 'bg-rose-50');
        }
        input.value = sexe;
    }

    // ── Onglets père / mère
    function switchTab(panel) {
        const tabs   = ['pere', 'mere'];
        tabs.forEach(function(t) {
            const btn   = document.getElementById('tab-' + t);
            const pnl   = document.getElementById('panel-' + t);
            if (t === panel) {
                btn.classList.add('active');
                btn.classList.remove('text-encre/60', 'hover:text-encre');
                pnl.classList.remove('hidden');
            } else {
                btn.classList.remove('active');
                btn.classList.add('text-encre/60', 'hover:text-encre');
                pnl.classList.add('hidden');
            }
        });
    }

    // ── Validation légère avant soumission : basculer sur onglet mère si erreur
    const hasMereErrors = <?= json_encode(
        isset($errors['mere_nom']) || isset($errors['mere_prenom']) || isset($errors['mere_telephone'])
    ) ?>;
    if (hasMereErrors) { switchTab('mere'); }

    // ── Soumission avec spinner
    const form = document.getElementById('form-naissance');
    const btn  = document.getElementById('btn-submit');
    if (form && btn) {
        form.addEventListener('submit', function() {
            btn.disabled = true;
            btn.innerHTML = `
                <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10"
                            stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor"
                          d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                Envoi en cours…`;
        });
    }
</script>

</body>
</html>
