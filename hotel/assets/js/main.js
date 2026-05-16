// ============================================
//  HÔTEL LE GRAND PALAIS — Main JS
// ============================================

// Navbar scroll effect
window.addEventListener('scroll', () => {
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        navbar.classList.toggle('scrolled', window.scrollY > 50);
    }
});

// Mobile menu toggle
function toggleMenu() {
    const navLinks = document.querySelector('.nav-links');
    navLinks.classList.toggle('open');
}
document.querySelectorAll('.nav-links a').forEach(link => {
    link.addEventListener('click', () => {
        document.querySelector('.nav-links').classList.remove('open');
    });
});

// Fade-in on scroll
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
        if (entry.isIntersecting) {
            setTimeout(() => {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }, i * 100);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });

document.querySelectorAll('.room-card, .feature-item, .stat-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(24px)';
    el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(el);
});

// Date validation reservation form
const arrivalInput  = document.getElementById('date_arrivee');
const departInput   = document.getElementById('date_depart');

if (arrivalInput && departInput) {
    const today = new Date().toISOString().split('T')[0];
    arrivalInput.min = today;
    departInput.min  = today;

    arrivalInput.addEventListener('change', () => {
        departInput.min = arrivalInput.value;
        if (departInput.value && departInput.value <= arrivalInput.value) {
            departInput.value = '';
        }
    });
}

// Prix dynamique
function updatePrice() {
    const select   = document.getElementById('chambre_id');
    const arrival  = document.getElementById('date_arrivee');
    const depart   = document.getElementById('date_depart');
    const priceBox = document.getElementById('price-preview');

    if (!select || !arrival || !depart || !priceBox) return;

    const option = select.options[select.selectedIndex];
    const prix   = parseFloat(option.dataset.prix || 0);

    if (prix && arrival.value && depart.value) {
        const d1    = new Date(arrival.value);
        const d2    = new Date(depart.value);
        const nuits = Math.ceil((d2 - d1) / (1000 * 60 * 60 * 24));

        if (nuits > 0) {
            priceBox.innerHTML = `
                <div style="color:var(--gold); font-size:11px; letter-spacing:3px; text-transform:uppercase; margin-bottom:8px;">Estimation</div>
                <div style="font-family:var(--font-serif); font-size:36px; color:var(--cream-light);">
                    ${(prix * nuits).toLocaleString('fr-FR')} <small style="font-family:var(--font-sans); font-size:14px; color:var(--text-muted);">TND</small>
                </div>
                <div style="font-size:12px; color:var(--text-muted); margin-top:4px;">${nuits} nuit${nuits > 1 ? 's' : ''} × ${prix.toLocaleString('fr-FR')} TND</div>
            `;
            priceBox.style.display = 'block';
        }
    }
}

document.getElementById('chambre_id')   ?.addEventListener('change', updatePrice);
document.getElementById('date_arrivee') ?.addEventListener('change', updatePrice);
document.getElementById('date_depart')  ?.addEventListener('change', updatePrice);
