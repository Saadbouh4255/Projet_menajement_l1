<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2>Gradia</h2>
        <button class="sidebar-toggle" onclick="toggleSidebar()">&times;</button>
    </div>
    <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>/pages/dashboard.php" class="sidebar-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <span class="icon">📊</span> Dashboard
        </a>

        <?php if (getRole() === 'admin'): ?>
        <div class="nav-section">Administration</div>
        <a href="<?= BASE_URL ?>/pages/admin/utilisateurs.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'utilisateurs.php') ? 'active' : '' ?>">
            <span class="icon">👥</span> Utilisateurs
        </a>
        <a href="<?= BASE_URL ?>/pages/admin/etudiants.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'etudiants.php') ? 'active' : '' ?>">
            <span class="icon">🎓</span> Étudiants
        </a>
        <a href="<?= BASE_URL ?>/pages/admin/enseignants.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'enseignants.php') ? 'active' : '' ?>">
            <span class="icon">👨‍🏫</span> Enseignants
        </a>
        <a href="<?= BASE_URL ?>/pages/admin/projets.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'projets.php') ? 'active' : '' ?>">
            <span class="icon">📁</span> Projets
        </a>
        <a href="<?= BASE_URL ?>/pages/admin/groupes.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'groupes.php') ? 'active' : '' ?>">
            <span class="icon">👥</span> Groupes
        </a>
        <a href="<?= BASE_URL ?>/pages/admin/criteres.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'criteres.php') ? 'active' : '' ?>">
            <span class="icon">📋</span> Critères
        </a>
        <a href="<?= BASE_URL ?>/pages/admin/evaluations.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'evaluations.php') ? 'active' : '' ?>">
            <span class="icon">⭐</span> Évaluations
        </a>
        <?php endif; ?>

        <?php if (getRole() === 'enseignant'): ?>
        <div class="nav-section">Évaluations</div>
        <a href="<?= BASE_URL ?>/pages/enseignant/projets_assignes.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'projets_assignes.php') ? 'active' : '' ?>">
            <span class="icon">📋</span> Projets assignés
        </a>
        <a href="<?= BASE_URL ?>/pages/enseignant/mes_evaluations.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'mes_evaluations.php') ? 'active' : '' ?>">
            <span class="icon">⭐</span> Mes évaluations
        </a>
        <?php endif; ?>

        <?php if (getRole() === 'etudiant'): ?>
        <div class="nav-section">Mon espace</div>
        <a href="<?= BASE_URL ?>/pages/etudiant/mon_projet.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'mon_projet.php') ? 'active' : '' ?>">
            <span class="icon">📁</span> Mes Projets
        </a>
        <a href="<?= BASE_URL ?>/pages/etudiant/mes_evaluations.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'mes_evaluations.php') ? 'active' : '' ?>">
            <span class="icon">⭐</span> Mes Évaluations
        </a>
        <a href="<?= BASE_URL ?>/pages/etudiant/mon_groupe.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'mon_groupe.php') ? 'active' : '' ?>">
            <span class="icon">👥</span> Mes Groupes
        </a>
        <?php endif; ?>

        <div class="nav-section">Général</div>
        <a href="<?= BASE_URL ?>/pages/profil.php" class="sidebar-link <?= strpos($_SERVER['PHP_SELF'], 'profil.php') ? 'active' : '' ?>">
            <span class="icon">👤</span> Profil
        </a>
        <a href="<?= BASE_URL ?>/pages/logout.php" class="sidebar-link">
            <span class="icon">🚪</span> Déconnexion
        </a>
    </nav>
</aside>
