<?php
// ============================================================
//  login.php — Authentification des agents & administrateurs
//  Mairie de Sacré-Cœur, Dakar
// ============================================================
require_once 'config.php';
session_start();

// ── Déjà connecté → redirection
if (isset($_SESSION['user_id'])) {
    $dest = $_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'agent'
        ? 'admin_dashboard.php'
        : 'index.php';
    redirect($dest);
}

$errors  = [];
$email   = '';
$success = false;

// ══════════════════════════════════════════════════════════
//  TRAITEMENT DU FORMULAIRE (POST)
// ══════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $conn = get_db_connection();

    $email       = trim($_POST['email']       ?? '');
    $mot_de_passe = trim($_POST['mot_de_passe'] ?? '');
    $remember    = isset($_POST['remember']);

    // ── Validation basique
    if (empty($email)) {
        $errors['email'] = 'L\'adresse email est obligatoire.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Adresse email invalide.';
    }

    if (empty($mot_de_passe)) {
        $errors['mot_de_passe'] = 'Le mot de passe est obligatoire.';
    }

    // ── Recherche en base si pas d'erreurs de saisie
    if (empty($errors)) {
        $email_esc = mysqli_real_escape_string($conn, $email);

        $sql = "SELECT id, nom, prenom, email, mot_de_passe, role, est_actif
                FROM utilisateurs
                WHERE email = '$email_esc'
                LIMIT 1";
        $res = mysqli_query($conn, $sql);

        if ($res && mysqli_num_rows($res) === 1) {
            $user = mysqli_fetch_assoc($res);

            // Vérification du compte actif
            if (!(int)$user['est_actif']) {
                $errors['global'] = 'Votre compte a été désactivé. Contactez l\'administrateur.';

            // Vérification du mot de passe (bcrypt)
            } elseif (!password_verify($mot_de_passe, $user['mot_de_passe'])) {
                $errors['mot_de_passe'] = 'Mot de passe incorrect.';
                // Log de tentative échouée (en prod, ajouter throttling/brute-force)
                error_log("Tentative de connexion échouée pour : $email");

            } else {
                // ── CONNEXION RÉUSSIE
                session_regenerate_id(true);

                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_nom']   = $user['prenom'] . ' ' . $user['nom'];
                $_SESSION['user_role']  = $user['role'];

                // Cookie "Se souvenir" (30 jours)
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + 60 * 60 * 24 * 30, '/', '', false, true);
                    // En prod : stocker le token en base pour validation
                }

                set_flash('success',
                    'Bienvenue ' . htmlspecialchars($user['prenom']) . ' ! Vous êtes connecté(e).');

                $dest = ($user['role'] === 'admin' || $user['role'] === 'agent')
                    ? 'admin_dashboard.php'
                    : 'index.php';

                redirect($dest);
            }
        } else {
            // Email non trouvé — message volontairement générique (sécurité)
            $errors['global'] = 'Identifiants incorrects. Vérifiez votre email et mot de passe.';
        }
    }

    mysqli_close($conn);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Connexion — Mairie de Sacré-Cœur</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>

    <script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    display: ['"Playfair Display"', 'serif'],
                    body:    ['"DM Sans"', 'sans-serif'],
                },
                colors: {
                    marine: { DEFAULT:'#0D2B55', light:'#1A3F7A', dark:'#091D3A', 50:'#EEF2F9' },
                    or:     { DEFAULT:'#C9941A', light:'#E8B84B', pale:'#FDF4E3' },
                    sable:  '#F5F0E8',
                    encre:  '#1C1C2E',
                },
                animation: {
                    'fade-up'   : 'fadeUp .6s ease forwards',
                    'fade-in'   : 'fadeIn .5s ease forwards',
                    'float'     : 'float 6s ease-in-out infinite',
                    'float-slow': 'float 9s ease-in-out infinite',
                    'shimmer'   : 'shimmer 2s linear infinite',
                    'shake'     : 'shake .4s ease',
                },
                keyframes: {
                    fadeUp  : { from:{ opacity:0, transform:'translateY(22px)' }, to:{ opacity:1, transform:'translateY(0)' } },
                    fadeIn  : { from:{ opacity:0 }, to:{ opacity:1 } },
                    float   : { '0%,100%':{ transform:'translateY(0) rotate(0deg)' }, '50%':{ transform:'translateY(-18px) rotate(2deg)' } },
                    shimmer : { '0%':{ backgroundPosition:'-200% 0' }, '100%':{ backgroundPosition:'200% 0' } },
                    shake   : {
                        '0%,100%':{ transform:'translateX(0)' },
                        '20%':{ transform:'translateX(-8px)' },
                        '40%':{ transform:'translateX(8px)' },
                        '60%':{ transform:'translateX(-5px)' },
                        '80%':{ transform:'translateX(5px)' },
                    },
                },
            }
        }
    };
    </script>

    <style>
        * { font-family: 'DM Sans', sans-serif; }
        h1, h2 { font-family: 'Playfair Display', serif; }

        /* Fond dégradé animé */
        body {
            background: linear-gradient(135deg, #091D3A 0%, #0D2B55 45%, #1A3F7A 100%);
            min-height: 100vh;
        }

        /* Particules décoratives flottantes */
        .particle {
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            opacity: .06;
        }

        /* Carte login */
        .login-card {
            background: rgba(255,255,255,.97);
            backdrop-filter: blur(20px);
            box-shadow:
                0 32px 80px rgba(9,29,58,.45),
                0 0 0 1px rgba(255,255,255,.08),
                inset 0 1px 0 rgba(255,255,255,.9);
        }

        /* Champ */
        .field-wrap { position: relative; }
        .field-input {
            transition: border-color .2s, box-shadow .2s, background .2s;
            padding-left: 2.75rem;
        }
        .field-input:focus {
            outline: none;
            border-color: #C9941A;
            box-shadow: 0 0 0 3px rgba(201,148,26,.18);
            background: #FFFDF7;
        }
        .field-input.error {
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239,68,68,.12);
        }
        .field-icon {
            position: absolute; left: .875rem;
            top: 50%; transform: translateY(-50%);
            pointer-events: none;
            transition: color .2s;
        }
        .field-input:focus ~ .field-icon-label,
        .field-wrap:focus-within .field-icon { color: #C9941A; }

        /* Bouton submit */
        .btn-login {
            background: linear-gradient(135deg, #0D2B55 0%, #1A3F7A 100%);
            position: relative; overflow: hidden;
            transition: all .25s ease;
        }
        .btn-login::after {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(90deg,
                transparent 0%, rgba(255,255,255,.08) 50%, transparent 100%);
            background-size: 200% 100%;
            animation: shimmer 2s linear infinite;
        }
        .btn-login:hover {
            box-shadow: 0 10px 32px rgba(13,43,85,.5);
            transform: translateY(-2px);
        }
        .btn-login:active { transform: translateY(0); }
        .btn-login:disabled { opacity: .65; cursor: not-allowed; transform: none; }

        /* Diviseur décoratif */
        .divider { position: relative; text-align: center; }
        .divider::before {
            content: ''; position: absolute; top: 50%; left: 0; right: 0;
            height: 1px; background: linear-gradient(90deg, transparent, #e5e7eb, transparent);
        }
        .divider span {
            position: relative; background: white;
            padding: 0 .75rem; font-size: .7rem;
            color: #9ca3af; font-weight: 500; letter-spacing: .05em;
        }

        /* Lien retour */
        .back-link { transition: all .2s ease; }
        .back-link:hover { letter-spacing: .03em; }

        /* Toggle password */
        .pwd-toggle {
            position: absolute; right: .875rem; top: 50%;
            transform: translateY(-50%);
            cursor: pointer; color: #9ca3af;
            transition: color .2s;
        }
        .pwd-toggle:hover { color: #C9941A; }

        /* Remember me checkbox personnalisé */
        .custom-check {
            appearance: none; -webkit-appearance: none;
            width: 16px; height: 16px;
            border: 1.5px solid #d1d5db; border-radius: 4px;
            cursor: pointer; transition: all .2s;
            position: relative; flex-shrink: 0;
        }
        .custom-check:checked {
            background: #C9941A; border-color: #C9941A;
        }
        .custom-check:checked::after {
            content: '';
            position: absolute; left: 4px; top: 1px;
            width: 5px; height: 9px;
            border: 2px solid white; border-top: none; border-left: none;
            transform: rotate(45deg);
        }
        .custom-check:focus { box-shadow: 0 0 0 3px rgba(201,148,26,.2); outline: none; }

        /* Erreur shake */
        .has-error { animation: shake .4s ease; }

        /* Rôle badges */
        .role-badge {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 10px; font-weight: 700; letter-spacing: .06em;
            padding: 3px 8px; border-radius: 20px; border: 1px solid;
        }
    </style>
</head>

<body class="flex items-center justify-center min-h-screen p-4">

<!-- ── Particules décoratives ────────────────────────────── -->
<div class="particle w-96 h-96 bg-or"
     style="top:-80px; left:-100px; animation: float 8s ease-in-out infinite;"></div>
<div class="particle w-72 h-72 bg-blue-300"
     style="bottom:-60px; right:-80px; animation: float 11s ease-in-out infinite reverse;"></div>
<div class="particle w-48 h-48 bg-or-light"
     style="top:40%; left:5%; animation: float 7s ease-in-out infinite; animation-delay:2s;"></div>
<div class="particle w-32 h-32 bg-white"
     style="top:15%; right:10%; animation: float 13s ease-in-out infinite; animation-delay:1s;"></div>

<!-- ── Grille de fond ─────────────────────────────────────── -->
<div class="fixed inset-0 pointer-events-none"
     style="background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);
            background-size:32px 32px"></div>

<!-- ══════════════════════════════════════════════════════ -->
<!--                    CARTE DE CONNEXION                 -->
<!-- ══════════════════════════════════════════════════════ -->
<div class="w-full max-w-md relative z-10">

    <!-- ── En-tête hors carte ──────────────────────────── -->
    <div class="text-center mb-8 animate-fade-up">
        <!-- Emblème SVG -->
        <div class="inline-flex items-center justify-center w-16 h-16 mb-4">
            <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="32" cy="32" r="30" stroke="#C9941A" stroke-width="2.5"/>
                <circle cx="32" cy="32" r="22" stroke="#E8B84B" stroke-width="1" opacity=".5"/>
                <path d="M32 10L36.5 23H50L39 31L43 44L32 36.5L21 44L25 31L14 23H27.5L32 10Z"
                      fill="#C9941A" opacity=".9"/>
                <circle cx="32" cy="32" r="5" fill="#E8B84B"/>
            </svg>
        </div>
        <p class="text-or text-xs font-semibold tracking-widest uppercase mb-1">
            République du Sénégal
        </p>
        <h1 class="text-white font-display text-2xl md:text-3xl leading-tight">
            Mairie de Sacré-Cœur
        </h1>
        <p class="text-white/40 text-sm mt-1">Espace agents & administrateurs</p>
    </div>

    <!-- ── Carte blanche ────────────────────────────────── -->
    <div class="login-card rounded-3xl overflow-hidden animate-fade-up" style="animation-delay:.12s">

        <!-- Bandeau supérieur doré -->
        <div class="h-1.5 bg-gradient-to-r from-or via-or-light to-or"></div>

        <div class="px-8 py-8">

            <!-- Titre de la carte -->
            <div class="mb-7">
                <h2 class="font-display text-2xl text-marine">Connexion</h2>
                <div class="w-10 h-0.5 bg-gradient-to-r from-or to-or-light rounded mt-2 mb-2"></div>
                <p class="text-encre/50 text-sm">
                    Accès réservé aux agents et administrateurs de la mairie.
                </p>
            </div>

            <!-- ── Erreur globale ──────────────────────── -->
            <?php if (!empty($errors['global'])): ?>
            <div class="flex items-start gap-3 bg-red-50 border border-red-200 text-red-800
                        rounded-xl px-4 py-3.5 mb-6 animate-fade-in has-error text-sm">
                <svg class="w-5 h-5 flex-shrink-0 mt-0.5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                          d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012
                             0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                          clip-rule="evenodd"/>
                </svg>
                <span><?= $errors['global'] ?></span>
            </div>
            <?php endif; ?>

            <!-- ── FORMULAIRE ─────────────────────────── -->
            <form action="login.php" method="POST" id="login-form" novalidate>

                <!-- Champ Email -->
                <div class="mb-5">
                    <label for="email"
                           class="block text-xs font-semibold text-encre/60
                                  uppercase tracking-wider mb-1.5">
                        Adresse email <span class="text-red-400">*</span>
                    </label>
                    <div class="field-wrap">
                        <!-- Icône email -->
                        <svg class="field-icon w-4 h-4 text-gray-400" fill="none"
                             stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7
                                     a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <input type="email"
                               id="email"
                               name="email"
                               value="<?= htmlspecialchars($email) ?>"
                               placeholder="votre@email.com"
                               autocomplete="email"
                               class="field-input w-full border
                                      <?= isset($errors['email']) ? 'error border-red-300' : 'border-gray-200' ?>
                                      rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                    </div>
                    <?php if (isset($errors['email'])): ?>
                    <p class="text-red-500 text-xs mt-1.5 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                  d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1
                                     1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                  clip-rule="evenodd"/>
                        </svg>
                        <?= htmlspecialchars($errors['email']) ?>
                    </p>
                    <?php endif; ?>
                </div>

                <!-- Champ Mot de passe -->
                <div class="mb-5">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="mot_de_passe"
                               class="block text-xs font-semibold text-encre/60
                                      uppercase tracking-wider">
                            Mot de passe <span class="text-red-400">*</span>
                        </label>
                        <a href="reinitialiser.php"
                           class="text-xs text-or hover:text-or-light transition-colors font-medium">
                            Mot de passe oublié ?
                        </a>
                    </div>
                    <div class="field-wrap">
                        <!-- Icône cadenas -->
                        <svg class="field-icon w-4 h-4 text-gray-400" fill="none"
                             stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0
                                     00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <input type="password"
                               id="mot_de_passe"
                               name="mot_de_passe"
                               placeholder="••••••••••"
                               autocomplete="current-password"
                               class="field-input w-full border pr-11
                                      <?= isset($errors['mot_de_passe']) ? 'error border-red-300' : 'border-gray-200' ?>
                                      rounded-xl px-4 py-3 text-sm text-encre bg-white"/>
                        <!-- Toggle visibilité -->
                        <button type="button"
                                id="pwd-toggle"
                                class="pwd-toggle"
                                aria-label="Afficher/masquer le mot de passe">
                            <!-- Œil ouvert (par défaut) -->
                            <svg id="eye-open" class="w-4 h-4" fill="none"
                                 stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268
                                         2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477
                                         0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <!-- Œil barré (masqué) -->
                            <svg id="eye-closed" class="w-4 h-4 hidden" fill="none"
                                 stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478
                                         0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3
                                         3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29
                                         -3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953
                                         0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0
                                         01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                    <?php if (isset($errors['mot_de_passe'])): ?>
                    <p class="text-red-500 text-xs mt-1.5 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                  d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1
                                     1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                  clip-rule="evenodd"/>
                        </svg>
                        <?= htmlspecialchars($errors['mot_de_passe']) ?>
                    </p>
                    <?php endif; ?>
                </div>

                <!-- Se souvenir de moi -->
                <div class="flex items-center justify-between mb-7">
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox"
                               name="remember"
                               id="remember"
                               class="custom-check"
                               <?= isset($_POST['remember']) ? 'checked' : '' ?>/>
                        <span class="text-sm text-encre/65">Se souvenir de moi</span>
                    </label>
                    <span class="text-xs text-encre/35">Session sécurisée</span>
                </div>

                <!-- Bouton connexion -->
                <button type="submit"
                        id="btn-submit"
                        class="btn-login w-full text-white font-semibold text-sm
                               py-3.5 rounded-xl flex items-center justify-center gap-2.5
                               relative z-10">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0
                                 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    Se connecter
                </button>

            </form>

            <!-- Diviseur -->
            <div class="divider my-6">
                <span>ACCÈS RÉSERVÉ</span>
            </div>

            <!-- Badges rôles disponibles -->
            <div class="flex flex-wrap justify-center gap-2 mb-6">
                <span class="role-badge bg-marine-50 text-marine border-marine/20">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                              d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"
                              clip-rule="evenodd"/>
                    </svg>
                    Administrateur
                </span>
                <span class="role-badge bg-blue-50 text-blue-700 border-blue-200">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14
                                 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972
                                 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973
                                 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z"/>
                    </svg>
                    Agent
                </span>
            </div>

            <!-- Séparateur -->
            <div class="border-t border-gray-100 pt-5 text-center">
                <a href="index.php"
                   class="back-link inline-flex items-center gap-2 text-sm text-encre/45
                          hover:text-marine transition-colors font-medium">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10
                                 a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011
                                 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    Retour au portail citoyen
                </a>
            </div>

        </div><!-- /px-8 -->
    </div><!-- /login-card -->

    <!-- Mention sécurité -->
    <p class="text-center text-white/25 text-xs mt-5 animate-fade-in" style="animation-delay:.3s">
        <svg class="w-3.5 h-3.5 inline mr-1 opacity-70" fill="none" stroke="currentColor"
             viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0
                     002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
        Connexion chiffrée — Mairie de Sacré-Cœur © <?= date('Y') ?>
    </p>

</div><!-- /max-w-md -->

<script>
    // ── Toggle visibilité mot de passe
    const pwdInput  = document.getElementById('mot_de_passe');
    const pwdBtn    = document.getElementById('pwd-toggle');
    const eyeOpen   = document.getElementById('eye-open');
    const eyeClosed = document.getElementById('eye-closed');

    if (pwdBtn) {
        pwdBtn.addEventListener('click', function () {
            const isHidden = pwdInput.type === 'password';
            pwdInput.type  = isHidden ? 'text' : 'password';
            eyeOpen.classList.toggle('hidden',  isHidden);
            eyeClosed.classList.toggle('hidden', !isHidden);
            pwdInput.focus();
        });
    }

    // ── Spinner au submit
    const form = document.getElementById('login-form');
    const btn  = document.getElementById('btn-submit');
    if (form && btn) {
        form.addEventListener('submit', function () {
            // Ne spinner que si pas d'erreurs client
            const email = document.getElementById('email').value.trim();
            const pwd   = document.getElementById('mot_de_passe').value.trim();
            if (email && pwd) {
                btn.disabled = true;
                btn.innerHTML = `
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10"
                                stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor"
                              d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    Connexion en cours…`;
            }
        });
    }

    // ── Auto-focus email si vide
    const emailInput = document.getElementById('email');
    if (emailInput && !emailInput.value) {
        emailInput.focus();
    }

    // ── Uppercase auto sur email (nettoyage espaces)
    if (emailInput) {
        emailInput.addEventListener('blur', function () {
            this.value = this.value.trim().toLowerCase();
        });
    }
</script>

</body>
</html>
