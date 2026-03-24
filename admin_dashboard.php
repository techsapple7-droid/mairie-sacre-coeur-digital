<?php
// ============================================================
//  admin_dashboard.php — Tableau de bord administrateur
//  Mairie de Sacré-Cœur, Dakar
// ============================================================
require_once 'config.php';
session_start();

// ── Vérification d'accès (à remplacer par une vraie auth en prod)
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
//     redirect('login.php');
// }

$conn = get_db_connection();

// ══════════════════════════════════════════════════════════
//  ACTIONS AJAX / POST (changement de statut)
// ══════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'changer_statut' && $id > 0) {
        $statut_autorisés = ['en_attente', 'en_traitement', 'approuvee', 'rejetee', 'retiree'];
        $nouveau_statut   = $_POST['statut'] ?? '';

        if (in_array($nouveau_statut, $statut_autorisés)) {
            $nouveau_statut_esc = mysqli_real_escape_string($conn, $nouveau_statut);
            $sql = "UPDATE demandes
                    SET statut = '$nouveau_statut_esc',
                        traite_le = NOW()
                    WHERE id = $id";
            if (mysqli_query($conn, $sql)) {
                set_flash('success', "Statut de la demande #$id mis à jour : $nouveau_statut_esc.");
            } else {
                set_flash('error', 'Erreur lors de la mise à jour : ' . mysqli_error($conn));
            }
        }
    }

    if ($action === 'supprimer' && $id > 0) {
        mysqli_query($conn, "DELETE FROM demandes WHERE id = $id");
        set_flash('success', "Demande #$id supprimée.");
    }

    redirect('admin_dashboard.php' . (isset($_GET['statut']) ? '?statut=' . urlencode($_GET['statut']) : ''));
}

// ══════════════════════════════════════════════════════════
//  FILTRES & RECHERCHE
// ══════════════════════════════════════════════════════════
$filtre_statut  = mysqli_real_escape_string($conn, $_GET['statut']    ?? 'tous');
$filtre_search  = mysqli_real_escape_string($conn, $_GET['search']    ?? '');
$page_courante  = max(1, (int)($_GET['page'] ?? 1));
$par_page       = 15;
$offset         = ($page_courante - 1) * $par_page;

// Clause WHERE
$where_parts = [];
if ($filtre_statut !== 'tous') {
    $where_parts[] = "d.statut = '$filtre_statut'";
}
if (!empty($filtre_search)) {
    $where_parts[] = "(d.numero_suivi LIKE '%$filtre_search%'
                    OR d.demandeur_nom LIKE '%$filtre_search%'
                    OR d.demandeur_prenom LIKE '%$filtre_search%'
                    OR d.concerne_nom LIKE '%$filtre_search%'
                    OR d.concerne_prenom LIKE '%$filtre_search%')";
}
$where_sql = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// Compter le total
$count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM demandes d $where_sql");
$total_rows   = (int)mysqli_fetch_assoc($count_result)['total'];
$total_pages  = max(1, ceil($total_rows / $par_page));

// Récupérer les demandes paginées
$sql = "SELECT d.*,
               CONCAT(u.prenom, ' ', u.nom) AS agent_nom
        FROM demandes d
        LEFT JOIN utilisateurs u ON u.id = d.traite_par
        $where_sql
        ORDER BY d.created_at DESC
        LIMIT $par_page OFFSET $offset";
$result_demandes = mysqli_query($conn, $sql);

// ── Compteurs par statut pour les badges
$stats = [];
$res_stats = mysqli_query($conn, "SELECT statut, COUNT(*) AS n FROM demandes GROUP BY statut");
while ($r = mysqli_fetch_assoc($res_stats)) {
    $stats[$r['statut']] = (int)$r['n'];
}
$stats['tous'] = array_sum($stats);

mysqli_close($conn);

// ── Flash message
$flash = get_flash();

// ── Helpers UI
function badge_statut($statut) {
    $map = [
        'en_attente'    => ['bg-amber-100 text-amber-800 border-amber-200',   '⏳', 'En attente'],
        'en_traitement' => ['bg-blue-100 text-blue-800 border-blue-200',      '🔄', 'En traitement'],
        'approuvee'     => ['bg-green-100 text-green-800 border-green-200',   '✅', 'Approuvée'],
        'rejetee'       => ['bg-red-100 text-red-800 border-red-200',         '❌', 'Rejetée'],
        'retiree'       => ['bg-gray-100 text-gray-600 border-gray-200',      '📦', 'Retirée'],
    ];
    $d = $map[$statut] ?? ['bg-gray-100 text-gray-500 border-gray-200', '•', ucfirst($statut)];
    return "<span class=\"inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1
                   rounded-full border {$d[0]}\">{$d[1]} {$d[2]}</span>";
}

function qs_with($params) {
    $current = $_GET;
    foreach ($params as $k => $v) {
        $current[$k] = $v;
    }
    return '?' . http_build_query($current);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Dashboard Admin — Mairie de Sacré-Cœur</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>

    <script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    display: ['"Playfair Display"', 'serif'],
                    body:    ['"DM Sans"', 'sans-serif'],
                },
                colors: {
                    marine: { DEFAULT: '#0D2B55', light: '#1A3F7A', dark: '#091D3A', 50: '#EEF2F9' },
                    or:     { DEFAULT: '#C9941A', light: '#E8B84B', pale: '#FDF4E3' },
                    sable:  '#F5F0E8',
                    encre:  '#1C1C2E',
                },
                animation: {
                    'fade-in': 'fadeIn .4s ease forwards',
                    'slide-in': 'slideIn .35s ease forwards',
                },
                keyframes: {
                    fadeIn:  { from: { opacity: 0 }, to: { opacity: 1 } },
                    slideIn: { from: { opacity: 0, transform: 'translateY(12px)' }, to: { opacity: 1, transform: 'translateY(0)' } },
                },
            }
        }
    };
    </script>

    <style>
        * { font-family: 'DM Sans', sans-serif; }
        h1, h2 { font-family: 'Playfair Display', serif; }

        /* Sidebar */
        .sidebar-link { transition: all .2s ease; }
        .sidebar-link:hover, .sidebar-link.active {
            background: rgba(201,148,26,.12);
            color: #E8B84B;
            border-right: 3px solid #C9941A;
        }

        /* Table hover */
        .tr-row { transition: background .15s ease; }
        .tr-row:hover { background: #F5F0E8; }

        /* Stat card */
        .stat-card { transition: transform .2s ease, box-shadow .2s ease; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 28px rgba(13,43,85,.12); }

        /* Filtre tab */
        .filtre-tab { transition: all .2s ease; }
        .filtre-tab.active { background: #0D2B55; color: #fff; box-shadow: 0 2px 10px rgba(13,43,85,.25); }

        /* Scrollbar custom */
        .table-wrapper::-webkit-scrollbar { height: 5px; }
        .table-wrapper::-webkit-scrollbar-thumb { background: #D1D5DB; border-radius: 3px; }

        /* Dropdown */
        .dropdown-menu { display: none; }
        .dropdown:hover .dropdown-menu, .dropdown.open .dropdown-menu { display: block; }

        /* Modal */
        #modal-backdrop { display: none; }
        #modal-backdrop.open { display: flex; }
    </style>
</head>

<body class="bg-gray-50 min-h-screen antialiased flex">

<!-- ════════════════════════════════════════════════════════ -->
<!--                      SIDEBAR                           -->
<!-- ════════════════════════════════════════════════════════ -->
<aside class="w-64 bg-marine min-h-screen flex flex-col fixed left-0 top-0 z-30 shadow-2xl
              hidden lg:flex">

    <!-- Logo -->
    <div class="px-6 py-6 border-b border-white/10">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 flex-shrink-0">
                <svg viewBox="0 0 48 48" fill="none">
                    <circle cx="24" cy="24" r="22" stroke="#C9941A" stroke-width="2"/>
                    <path d="M24 8L28 18H38L30 24L33 34L24 28L15 34L18 24L10 18H20L24 8Z" fill="#C9941A" opacity=".85"/>
                    <circle cx="24" cy="24" r="4" fill="#E8B84B"/>
                </svg>
            </div>
            <div>
                <p class="text-or text-[10px] font-semibold tracking-widest uppercase">Administration</p>
                <p class="text-white font-display text-sm leading-tight">Sacré-Cœur</p>
            </div>
        </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-3 py-4 space-y-0.5">
        <a href="admin_dashboard.php"
           class="sidebar-link active flex items-center gap-3 px-4 py-3 rounded-l-xl text-sm
                  text-white font-medium">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
            </svg>
            Toutes les demandes
        </a>
        <a href="index.php"
           class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-l-xl text-sm text-white/55">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            Portail citoyen
        </a>
    </nav>

    <!-- Agent info -->
    <div class="px-4 py-4 border-t border-white/10">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-or/20 flex items-center justify-center">
                <svg class="w-5 h-5 text-or" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-white text-xs font-semibold truncate">Administrateur</p>
                <p class="text-white/40 text-xs truncate">Mairie SC</p>
            </div>
        </div>
    </div>
</aside>

<!-- ════════════════════════════════════════════════════════ -->
<!--                  CONTENU PRINCIPAL                     -->
<!-- ════════════════════════════════════════════════════════ -->
<div class="flex-1 lg:ml-64 flex flex-col min-h-screen">

    <!-- ── TOP BAR ──────────────────────────────────────── -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-20 shadow-sm">
        <div class="px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <!-- Burger mobile -->
                <button class="lg:hidden p-1.5 text-gray-500 hover:text-marine">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="font-display text-xl text-marine">Tableau de bord</h1>
                <span class="hidden sm:inline text-xs text-gray-400">
                    — <?= date('l d F Y', strtotime('now')) ?>
                </span>
            </div>
            <div class="flex items-center gap-3">
                <a href="index.php" target="_blank"
                   class="hidden sm:flex items-center gap-1.5 text-xs text-gray-500 hover:text-marine
                          border border-gray-200 rounded-lg px-3 py-1.5 hover:border-marine/40 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                    Voir le portail
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 px-4 sm:px-6 lg:px-8 py-8">

        <!-- ── FLASH MESSAGE ────────────────────────────── -->
        <?php if ($flash): ?>
        <div class="mb-6 flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium
                    animate-slide-in <?= $flash['type'] === 'success'
                        ? 'bg-green-50 text-green-800 border border-green-200'
                        : 'bg-red-50 text-red-800 border border-red-200' ?>">
            <?= $flash['type'] === 'success' ? '✅' : '⚠️' ?>
            <?= htmlspecialchars($flash['message']) ?>
        </div>
        <?php endif; ?>

        <!-- ── CARTES DE STATISTIQUES ───────────────────── -->
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-4 mb-8">
            <?php
            $stat_cards = [
                ['label' => 'Total',           'key' => 'tous',          'icon' => '📋', 'color' => 'bg-marine/8 border-marine/15  text-marine'],
                ['label' => 'En attente',       'key' => 'en_attente',    'icon' => '⏳', 'color' => 'bg-amber-50 border-amber-200 text-amber-800'],
                ['label' => 'En traitement',    'key' => 'en_traitement', 'icon' => '🔄', 'color' => 'bg-blue-50 border-blue-200   text-blue-800'],
                ['label' => 'Approuvées',       'key' => 'approuvee',     'icon' => '✅', 'color' => 'bg-green-50 border-green-200 text-green-800'],
                ['label' => 'Rejetées',         'key' => 'rejetee',       'icon' => '❌', 'color' => 'bg-red-50 border-red-200     text-red-800'],
            ];
            foreach ($stat_cards as $sc):
                $n = $stats[$sc['key']] ?? 0;
            ?>
            <a href="<?= qs_with(['statut' => $sc['key'], 'page' => 1]) ?>"
               class="stat-card border rounded-2xl p-4 flex flex-col gap-1 <?= $sc['color'] ?>
                      <?= $filtre_statut === $sc['key'] ? 'ring-2 ring-marine/30' : '' ?>">
                <span class="text-2xl"><?= $sc['icon'] ?></span>
                <span class="text-2xl font-bold leading-none"><?= number_format($n) ?></span>
                <span class="text-xs font-medium opacity-80"><?= $sc['label'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- ── BARRE FILTRES + RECHERCHE ────────────────── -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-4 p-4">
            <form method="GET" action="admin_dashboard.php"
                  class="flex flex-col sm:flex-row items-start sm:items-center gap-3 flex-wrap">

                <!-- Onglets statut -->
                <div class="flex flex-wrap gap-1.5">
                    <?php
                    $onglets = [
                        'tous'          => ['Tous',         $stats['tous'] ?? 0],
                        'en_attente'    => ['En attente',   $stats['en_attente'] ?? 0],
                        'en_traitement' => ['En cours',     $stats['en_traitement'] ?? 0],
                        'approuvee'     => ['Approuvées',   $stats['approuvee'] ?? 0],
                        'rejetee'       => ['Rejetées',     $stats['rejetee'] ?? 0],
                    ];
                    foreach ($onglets as $val => [$label, $count]):
                        $is_active = $filtre_statut === $val;
                    ?>
                    <a href="<?= qs_with(['statut' => $val, 'page' => 1]) ?>"
                       class="filtre-tab <?= $is_active ? 'active' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>
                              text-xs font-semibold px-3 py-1.5 rounded-lg flex items-center gap-1.5">
                        <?= htmlspecialchars($label) ?>
                        <span class="<?= $is_active ? 'bg-white/20 text-white' : 'bg-white text-gray-500' ?>
                                     text-[10px] font-bold px-1.5 py-0.5 rounded-full">
                            <?= $count ?>
                        </span>
                    </a>
                    <?php endforeach; ?>
                </div>

                <!-- Recherche -->
                <div class="flex-1 min-w-[200px] relative ml-auto">
                    <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                    </svg>
                    <input type="hidden" name="statut" value="<?= htmlspecialchars($filtre_statut) ?>"/>
                    <input type="text" name="search"
                           value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                           placeholder="Rechercher par numéro, nom…"
                           class="w-full border border-gray-200 rounded-xl pl-10 pr-4 py-2.5 text-sm
                                  focus:outline-none focus:ring-2 focus:ring-marine/20 focus:border-marine/40"/>
                    <?php if (!empty($_GET['search'])): ?>
                    <a href="<?= qs_with(['search' => '', 'page' => 1]) ?>"
                       class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-400">✕</a>
                    <?php endif; ?>
                </div>

            </form>
        </div>

        <!-- ── TABLEAU DES DEMANDES ──────────────────────── -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">

            <!-- En-tête tableau -->
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <p class="font-semibold text-marine text-sm">
                        <?= number_format($total_rows) ?> demande<?= $total_rows > 1 ? 's' : '' ?>
                        <?= !empty($filtre_search) ? " · <span class='text-or'>\"" . htmlspecialchars($filtre_search) . "\"</span>" : '' ?>
                    </p>
                    <p class="text-xs text-gray-400 mt-0.5">
                        Page <?= $page_courante ?> / <?= $total_pages ?>
                    </p>
                </div>
                <a href="demande_extrait.php" target="_blank"
                   class="flex items-center gap-1.5 text-xs font-semibold text-white
                          bg-marine hover:bg-marine-light transition-colors px-3 py-2 rounded-xl">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Nouvelle demande
                </a>
            </div>

            <!-- Wrapper scrollable -->
            <div class="table-wrapper overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100">
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">#</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Numéro suivi</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Demandeur</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Personne concernée</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Naissance</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Copies</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Statut</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                    <?php if (mysqli_num_rows($result_demandes) === 0): ?>
                        <tr>
                            <td colspan="9" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center gap-3 text-gray-400">
                                    <svg class="w-12 h-12 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <p class="font-medium text-sm">Aucune demande trouvée</p>
                                    <p class="text-xs">Essayez un autre filtre ou terme de recherche.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                    <?php
                    $row_num = $offset;
                    while ($row = mysqli_fetch_assoc($result_demandes)):
                        $row_num++;
                        $date_fmt = date('d/m/Y', strtotime($row['created_at']));
                        $naiss_fmt = $row['concerne_date_naissance']
                            ? date('d/m/Y', strtotime($row['concerne_date_naissance'])) : '—';
                    ?>
                    <tr class="tr-row animate-fade-in" id="row-<?= $row['id'] ?>">
                        <!-- # -->
                        <td class="px-4 py-3 text-gray-400 text-xs font-mono"><?= $row_num ?></td>

                        <!-- Numéro suivi -->
                        <td class="px-4 py-3">
                            <span class="font-mono text-xs font-bold text-marine bg-marine-50
                                         px-2 py-1 rounded-lg tracking-wide">
                                <?= htmlspecialchars($row['numero_suivi']) ?>
                            </span>
                        </td>

                        <!-- Demandeur -->
                        <td class="px-4 py-3">
                            <p class="font-semibold text-encre text-sm leading-tight">
                                <?= htmlspecialchars(strtoupper($row['demandeur_nom'])) ?>
                                <?= htmlspecialchars($row['demandeur_prenom']) ?>
                            </p>
                            <p class="text-gray-400 text-xs mt-0.5">
                                <?= htmlspecialchars($row['demandeur_telephone']) ?>
                            </p>
                        </td>

                        <!-- Personne concernée -->
                        <td class="px-4 py-3">
                            <p class="text-encre/80 text-sm leading-tight">
                                <?= htmlspecialchars(strtoupper($row['concerne_nom'])) ?>
                                <?= htmlspecialchars($row['concerne_prenom']) ?>
                            </p>
                            <p class="text-gray-400 text-xs mt-0.5">
                                <?= htmlspecialchars($row['concerne_lieu_naissance']) ?>
                            </p>
                        </td>

                        <!-- Date naissance concerné -->
                        <td class="px-4 py-3 text-gray-600 text-xs font-mono whitespace-nowrap">
                            <?= $naiss_fmt ?>
                        </td>

                        <!-- Copies -->
                        <td class="px-4 py-3 text-center">
                            <span class="text-xs font-bold text-marine bg-marine-50 px-2.5 py-1 rounded-full">
                                ×<?= (int)$row['nombre_copies'] ?>
                            </span>
                        </td>

                        <!-- Statut -->
                        <td class="px-4 py-3 whitespace-nowrap">
                            <?= badge_statut($row['statut']) ?>
                        </td>

                        <!-- Date création -->
                        <td class="px-4 py-3 text-gray-400 text-xs whitespace-nowrap">
                            <?= $date_fmt ?>
                        </td>

                        <!-- Actions -->
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-1.5">

                                <!-- Générer PDF -->
                                <?php if ($row['statut'] === 'approuvee'): ?>
                                <a href="generer_pdf.php?id=<?= $row['id'] ?>"
                                   target="_blank"
                                   title="Générer le PDF"
                                   class="w-8 h-8 flex items-center justify-center rounded-lg
                                          bg-red-50 text-red-600 hover:bg-red-100 transition-colors
                                          border border-red-100">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0
                                                 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                </a>
                                <?php else: ?>
                                <a href="generer_pdf.php?id=<?= $row['id'] ?>&preview=1"
                                   target="_blank"
                                   title="Aperçu PDF (brouillon)"
                                   class="w-8 h-8 flex items-center justify-center rounded-lg
                                          bg-gray-50 text-gray-400 hover:bg-gray-100 transition-colors
                                          border border-gray-100">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                <?php endif; ?>

                                <!-- Changer statut -->
                                <div class="dropdown relative">
                                    <button type="button"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg
                                                   bg-marine-50 text-marine hover:bg-marine/15 transition-colors
                                                   border border-marine/10">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                    </button>
                                    <div class="dropdown-menu absolute right-0 top-9 z-20 bg-white border
                                                border-gray-200 rounded-xl shadow-xl py-1 min-w-[160px]">
                                        <p class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider
                                                   text-gray-400">Changer le statut</p>
                                        <?php
                                        $statuts = [
                                            'en_attente'    => ['⏳', 'En attente'],
                                            'en_traitement' => ['🔄', 'En traitement'],
                                            'approuvee'     => ['✅', 'Approuver'],
                                            'rejetee'       => ['❌', 'Rejeter'],
                                            'retiree'       => ['📦', 'Marquer retirée'],
                                        ];
                                        foreach ($statuts as $st => [$ico, $lbl]):
                                            $is_current = $row['statut'] === $st;
                                        ?>
                                        <form method="POST" action="admin_dashboard.php" class="block">
                                            <input type="hidden" name="action" value="changer_statut"/>
                                            <input type="hidden" name="id"     value="<?= $row['id'] ?>"/>
                                            <input type="hidden" name="statut" value="<?= $st ?>"/>
                                            <button type="submit"
                                                    class="w-full text-left px-3 py-2 text-xs hover:bg-gray-50
                                                           flex items-center gap-2 transition-colors
                                                           <?= $is_current ? 'font-bold text-marine' : 'text-gray-700' ?>">
                                                <?= $ico ?> <?= htmlspecialchars($lbl) ?>
                                                <?= $is_current ? '<span class="ml-auto text-[10px] text-marine">✓</span>' : '' ?>
                                            </button>
                                        </form>
                                        <?php endforeach; ?>
                                        <hr class="my-1 border-gray-100"/>
                                        <button type="button"
                                                onclick="confirmDelete(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['numero_suivi'])) ?>')"
                                                class="w-full text-left px-3 py-2 text-xs text-red-500
                                                       hover:bg-red-50 flex items-center gap-2 transition-colors">
                                            🗑 Supprimer
                                        </button>
                                    </div>
                                </div>

                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- ── PAGINATION ──────────────────────────── -->
            <?php if ($total_pages > 1): ?>
            <div class="px-5 py-4 border-t border-gray-100 flex items-center justify-between">
                <p class="text-xs text-gray-400">
                    <?= number_format(($page_courante - 1) * $par_page + 1) ?>–<?= number_format(min($page_courante * $par_page, $total_rows)) ?>
                    sur <?= number_format($total_rows) ?> demandes
                </p>
                <div class="flex gap-1">
                    <!-- Précédent -->
                    <?php if ($page_courante > 1): ?>
                    <a href="<?= qs_with(['page' => $page_courante - 1]) ?>"
                       class="px-3 py-1.5 text-xs border border-gray-200 rounded-lg text-gray-600
                              hover:bg-marine hover:text-white hover:border-marine transition-colors">←</a>
                    <?php endif; ?>

                    <!-- Pages -->
                    <?php
                    $start = max(1, $page_courante - 2);
                    $end   = min($total_pages, $page_courante + 2);
                    for ($p = $start; $p <= $end; $p++):
                    ?>
                    <a href="<?= qs_with(['page' => $p]) ?>"
                       class="px-3 py-1.5 text-xs border rounded-lg transition-colors
                              <?= $p === $page_courante
                                  ? 'bg-marine text-white border-marine font-bold'
                                  : 'border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
                        <?= $p ?>
                    </a>
                    <?php endfor; ?>

                    <!-- Suivant -->
                    <?php if ($page_courante < $total_pages): ?>
                    <a href="<?= qs_with(['page' => $page_courante + 1]) ?>"
                       class="px-3 py-1.5 text-xs border border-gray-200 rounded-lg text-gray-600
                              hover:bg-marine hover:text-white hover:border-marine transition-colors">→</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

        </div><!-- /card tableau -->
    </main>
</div>

<!-- ════════════════════════════════════════════════════════ -->
<!--                MODAL CONFIRMATION SUPPRESSION           -->
<!-- ════════════════════════════════════════════════════════ -->
<div id="modal-backdrop"
     class="fixed inset-0 bg-black/50 z-50 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-6 animate-slide-in">
        <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-4">
            <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5
                         4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
        </div>
        <h3 class="font-display text-lg text-center text-encre mb-1">Supprimer la demande</h3>
        <p class="text-center text-sm text-gray-500 mb-6" id="modal-text">
            Voulez-vous vraiment supprimer cette demande ?
        </p>
        <form method="POST" action="admin_dashboard.php" id="delete-form">
            <input type="hidden" name="action" value="supprimer"/>
            <input type="hidden" name="id"     id="delete-id" value=""/>
            <div class="flex gap-3">
                <button type="button" onclick="closeModal()"
                        class="flex-1 border border-gray-200 text-gray-600 text-sm font-medium
                               py-2.5 rounded-xl hover:bg-gray-50 transition-colors">
                    Annuler
                </button>
                <button type="submit"
                        class="flex-1 bg-red-500 hover:bg-red-600 text-white text-sm font-semibold
                               py-2.5 rounded-xl transition-colors">
                    Supprimer
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // ── Dropdown toggle au clic (mobile-friendly)
    document.querySelectorAll('.dropdown button').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const dd = this.closest('.dropdown');
            document.querySelectorAll('.dropdown.open').forEach(function(other) {
                if (other !== dd) other.classList.remove('open');
            });
            dd.classList.toggle('open');
        });
    });
    document.addEventListener('click', function() {
        document.querySelectorAll('.dropdown.open').forEach(function(dd) {
            dd.classList.remove('open');
        });
    });

    // ── Confirmation suppression
    function confirmDelete(id, numero) {
        document.getElementById('delete-id').value = id;
        document.getElementById('modal-text').textContent =
            'Voulez-vous vraiment supprimer la demande ' + numero + ' ? Cette action est irréversible.';
        document.getElementById('modal-backdrop').classList.add('open');
    }
    function closeModal() {
        document.getElementById('modal-backdrop').classList.remove('open');
    }
    document.getElementById('modal-backdrop').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });

    // ── Auto-refresh toutes les 60 secondes (seulement si pas de recherche active)
    <?php if (empty($_GET['search'])): ?>
    setTimeout(function() { location.reload(); }, 60000);
    <?php endif; ?>
</script>

</body>
</html>
