<?php require_once 'includes/db.php'; ?>
<?php require_once 'includes/header.php'; ?>

<div style="height:80px;"></div>

<section class="section">
    <div class="section-header">
        <p class="section-eyebrow">Hébergements</p>
        <h1 class="section-title">Nos Chambres & <em>Suites</em></h1>
        <p class="section-desc">Du raffinement discret à l'opulence absolue, choisissez votre écrin de luxe.</p>
        <div class="ornament">✦ COLLECTION PRESTIGE ✦</div>
    </div>

    <!-- Filtres -->
    <div style="display:flex; gap:12px; flex-wrap:wrap; justify-content:center; margin-bottom:48px;" id="filters">
        <button class="filter-btn active" data-type="all"   onclick="filterRooms('all')">Toutes</button>
        <button class="filter-btn"        data-type="simple"    onclick="filterRooms('simple')">Chambre</button>
        <button class="filter-btn"        data-type="double"    onclick="filterRooms('double')">Suite Double</button>
        <button class="filter-btn"        data-type="suite"     onclick="filterRooms('suite')">Suite</button>
        <button class="filter-btn"        data-type="penthouse" onclick="filterRooms('penthouse')">Penthouse</button>
    </div>

    <style>
        .filter-btn {
            padding: 10px 24px;
            background: transparent;
            border: 1px solid rgba(201,168,76,0.3);
            color: var(--text-muted);
            font-family: var(--font-sans);
            font-size: 11px;
            letter-spacing: 3px;
            text-transform: uppercase;
            cursor: pointer;
            transition: var(--transition);
        }
        .filter-btn:hover, .filter-btn.active {
            background: var(--gold);
            color: var(--black);
            border-color: var(--gold);
        }
    </style>

    <div class="rooms-grid" id="rooms-grid">
        <?php
        $stmt  = $pdo->query("SELECT * FROM chambres WHERE disponible = 1 ORDER BY prix ASC");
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
        <div class="room-card" data-type="<?= $room['type'] ?>">
            <div class="room-img-wrap">
                <img class="room-img" src="<?= $photo ?>" alt="<?= htmlspecialchars($room['nom']) ?>" loading="lazy">
            </div>
            <div class="room-body">
                <p class="room-type"><?= ucfirst(htmlspecialchars($room['type'])) ?></p>
                <h3 class="room-name"><?= htmlspecialchars($room['nom']) ?></h3>
                <p class="room-desc"><?= htmlspecialchars($room['description']) ?></p>
                <div class="room-footer">
                    <div class="room-price">
                        <?= number_format($room['prix'], 0, ',', ' ') ?>
                        <span>TND / nuit</span>
                    </div>
                    <div class="room-capacity">👤 <?= $room['capacite'] ?> pers. max</div>
                </div>
                <a href="reservation.php?chambre=<?= $room['id'] ?>" class="btn-room">Réserver cette chambre</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<script>
function filterRooms(type) {
    document.querySelectorAll('.filter-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.type === type);
    });
    document.querySelectorAll('.room-card').forEach(card => {
        const show = type === 'all' || card.dataset.type === type;
        card.style.display = show ? '' : 'none';
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
