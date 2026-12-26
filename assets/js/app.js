// EcoLoop : petits comportements d'interface (menu mobile, messages)
document.addEventListener('DOMContentLoaded', function () {
    // Menu du téléphone : le bouton ☰ ouvre et ferme la navigation
    var burger = document.querySelector('.burger');
    var menu = document.getElementById('main-nav');
    if (burger && menu) {
        burger.addEventListener('click', function () {
            var open = menu.classList.toggle('open');
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Les messages de succès disparaissent seuls après 6 secondes (les erreurs restent)
    document.querySelectorAll('.flash:not(.error):not(.warn)').forEach(function (message) {
        setTimeout(function () {
            message.style.transition = 'opacity .4s';
            message.style.opacity = '0';
            setTimeout(function () { message.style.display = 'none'; }, 400);
        }, 6000);
    });
});
