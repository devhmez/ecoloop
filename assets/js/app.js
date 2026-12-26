document.addEventListener('DOMContentLoaded', function () {
    var burger = document.querySelector('.burger');
    var menu = document.getElementById('main-nav');
    if (burger && menu) {
        burger.addEventListener('click', function () {
            var open = menu.classList.toggle('open');
            burger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    document.querySelectorAll('.flash:not(.error):not(.warn)').forEach(function (message) {
        setTimeout(function () {
            message.style.transition = 'opacity .4s';
            message.style.opacity = '0';
            setTimeout(function () { message.style.display = 'none'; }, 400);
        }, 6000);
    });
});
