// Mobiel navigatiemenu open/dicht
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('navToggle');
    const lijst = document.getElementById('navLijst');

    if (toggle && lijst) {
        toggle.addEventListener('click', function () {
            const open = lijst.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open);
        });
    }

    // Fade-in animatie: elementen krijgen pas de klasse 'zichtbaar' zodra ze
    // in beeld scrollen. IntersectionObserver is efficiënt (geen scroll-events
    // die continu vuren), dus dit beïnvloedt de prestaties niet.
    const faders = document.querySelectorAll('.fade-in');
    if (faders.length && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('zichtbaar');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });

        faders.forEach((el) => observer.observe(el));
    } else {
        // Fallback voor oudere browsers: gewoon meteen tonen
        faders.forEach((el) => el.classList.add('zichtbaar'));
    }

    // Downloadbevestiging op de back-uppagina (backup.php). Deze twee
    // elementen bestaan alleen op die ene pagina — op elke andere pagina
    // zijn toggle/lijst hierboven en downloadKnop/downloadMelding hier
    // gewoon null, en doet dit blokje dankzij de if-check niets.
    const downloadKnop = document.getElementById('downloadKnop');
    const downloadMelding = document.getElementById('downloadMelding');

    if (downloadKnop && downloadMelding) {
        downloadKnop.addEventListener('click', function () {
            // Een bestandsdownload (dankzij Content-Disposition: attachment
            // in backup.php) ververst de pagina niet, dus er is geen "volgende
            // paginaweergave" om een PHP flash message op te tonen zoals bij
            // verwijderen. In plaats daarvan bouwen we de melding hier direct
            // met JavaScript, en zetten die in de lege container. Omdat dit
            // verse HTML-elementen zijn (net aan de pagina toegevoegd), spelen
            // hun CSS-animaties (.spat) vanzelf af, zonder extra trucjes.
            downloadMelding.innerHTML = `
                <div class="melding succes">
                    Back-up gedownload!
                    <span class="spat spat-1"></span>
                    <span class="spat spat-2"></span>
                    <span class="spat spat-3"></span>
                    <span class="spat spat-4"></span>
                    <span class="spat spat-5"></span>
                    <span class="spat spat-6"></span>
                </div>
            `;
        });
    }
});
