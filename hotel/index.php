<?php require_once 'includes/db.php'; ?>
<?php require_once 'includes/header.php'; ?>

<!-- ── HERO ── -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="hero-pattern"></div>
    <div class="hero-content">
        <p class="hero-eyebrow">Tunis, Tunisie — Depuis 1920</p>
        <h1 class="hero-title">Le Grand<br><em>Palais</em></h1>
        <p class="hero-subtitle">L'ART DU LUXE ET DE L'HOSPITALITÉ</p>
        <div class="hero-cta">
            <a href="reservation.php" class="btn-primary">Réserver une chambre</a>
            <a href="chambres.php"    class="btn-secondary">Découvrir nos suites</a>
        </div>
    </div>
    <div class="hero-scroll">
        <div class="scroll-line"></div>
        <span>Défiler</span>
    </div>
</section>

<!-- ── GALERIE ── -->
<section class="section" style="padding-bottom:0;">
    <div class="section-header">
        <p class="section-eyebrow">L'Hôtel en Images</p>
        <h2 class="section-title">Un Cadre <em>Exceptionnel</em></h2>
    </div>
    <div style="display:grid; grid-template-columns: 2fr 1fr 1fr; grid-template-rows: 280px 280px; gap:4px;">
        <div style="grid-row:1/3; overflow:hidden;">
            <img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?w=900&auto=format&fit=crop&q=80"
                 alt="Hall" style="width:100%;height:100%;object-fit:cover;transition:transform 0.6s ease;"
                 onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
        </div>
        <div style="overflow:hidden;">
            <img src="https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=600&auto=format&fit=crop&q=80"
                 alt="Piscine" style="width:100%;height:100%;object-fit:cover;transition:transform 0.6s ease;"
                 onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
        </div>
        <div style="overflow:hidden;">
            <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600&auto=format&fit=crop&q=80"
                 alt="Restaurant" style="width:100%;height:100%;object-fit:cover;transition:transform 0.6s ease;"
                 onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
        </div>
        <div style="overflow:hidden;">
            <img src="https://images.unsplash.com/photo-1540555700478-4be289fbecef?w=600&auto=format&fit=crop&q=80"
                 alt="Spa" style="width:100%;height:100%;object-fit:cover;transition:transform 0.6s ease;"
                 onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
        </div>
        <div style="overflow:hidden;">
            <img src="https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?w=600&auto=format&fit=crop&q=80"
                 alt="Extérieur" style="width:100%;height:100%;object-fit:cover;transition:transform 0.6s ease;"
                 onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
        </div>
    </div>
</section>

<!-- ── NOS ATOUTS ── -->
<section class="section">
    <div class="section-header">
        <p class="section-eyebrow">Notre Engagement</p>
        <h2 class="section-title">Une Expérience <em>Inégalée</em></h2>
        <p class="section-desc">Chaque détail est pensé pour sublimer votre séjour au Grand Palais.</p>
    </div>
    <div class="features-grid">
        <div class="feature-item">
            <span class="feature-icon">🏛️</span>
            <h3 class="feature-title">Architecture Historique</h3>
            <p class="feature-desc">Un palais centenaire restauré, classé monument du patrimoine tunisien.</p>
        </div>
        <div class="feature-item">
            <span class="feature-icon">🍾</span>
            <h3 class="feature-title">Gastronomie Étoilée</h3>
            <p class="feature-desc">Trois restaurants dont un étoilé au Guide Michelin Méditerranée.</p>
        </div>
        <div class="feature-item">
            <span class="feature-icon">💆</span>
            <h3 class="feature-title">Spa & Bien-être</h3>
            <p class="feature-desc">2 000 m² dédiés à votre relaxation avec hammam royal et soins exclusifs.</p>
        </div>
        <div class="feature-item">
            <span class="feature-icon">🎩</span>
            <h3 class="feature-title">Butler Service</h3>
            <p class="feature-desc">Un majordome personnel disponible 24h/24 pour chaque suite.</p>
        </div>
    </div>
</section>

<!-- ── CHAMBRES EN VEDETTE ── -->
<section class="section" style="padding-top:0">
    <div class="section-header">
        <p class="section-eyebrow">Nos Hébergements</p>
        <h2 class="section-title">Chambres & <em>Suites</em></h2>
    </div>
    <div class="rooms-grid">
        <?php
        $stmt = $pdo->query("SELECT * FROM chambres WHERE disponible = 1 LIMIT 3");
        $rooms = $stmt->fetchAll();
        $photos = [
            'chambre1.jpg' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=800&auto=format&fit=crop&q=80',
            'chambre2.jpg' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=800&auto=format&fit=crop&q=80',
            'chambre3.jpg' => 'https://images.unsplash.com/photo-1618773928121-c32242e63f39?w=800&auto=format&fit=crop&q=80',
            'chambre4.jpg' => 'https://images.unsplash.com/photo-1602002418082-a4443e081dd1?w=800&auto=format&fit=crop&q=80',
            'chambre5.jpg' => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800&auto=format&fit=crop&q=80',
            'chambre6.jpg' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=800&auto=format&fit=crop&q=80',
        ];
        foreach ($rooms as $room):
            $photo = $photos[$room['image']] ?? $photos['chambre1.jpg'];
        ?>
        <div class="room-card">
            <div class="room-img-wrap">
                <img class="room-img" src="<?= $photo ?>" alt="<?= htmlspecialchars($room['nom']) ?>" loading="lazy">
            </div>
            <div class="room-body">
                <p class="room-type"><?= ucfirst(htmlspecialchars($room['type'])) ?></p>
                <h3 class="room-name"><?= htmlspecialchars($room['nom']) ?></h3>
                <p class="room-desc"><?= htmlspecialchars(substr($room['description'], 0, 120)) ?>...</p>
                <div class="room-footer">
                    <div class="room-price">
                        <?= number_format($room['prix'], 0, ',', ' ') ?>
                        <span>TND / nuit</span>
                    </div>
                    <div class="room-capacity">👤 <?= $room['capacite'] ?> pers.</div>
                </div>
                <a href="reservation.php?chambre=<?= $room['id'] ?>" class="btn-room">Réserver cette chambre</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div style="text-align:center; margin-top:48px;">
        <a href="chambres.php" class="btn-secondary" style="padding:16px 48px; display:inline-block;">
            Voir toutes nos chambres
        </a>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
