import "https://esm.run/@material/web/switch/switch.js";
import "https://esm.run/@material/web/textfield/outlined-text-field.js";
import "https://esm.run/@material/web/icon/icon.js";
import "https://esm.run/@material/web/iconbutton/icon-button.js";


function () {
    var slider = document.getElementById('font-size-slider');
    var root = document.documentElement;
    var KEY = 'reader-font-size';

    // Recharge la taille mémorisée
    var saved = null;
    try { saved = localStorage.getItem(KEY); } catch (e) {}
    if (saved) {
        slider.value = saved;
    }
    root.style.setProperty('--reader-font-size', slider.value + 'rem');

    // Met à jour en direct pendant qu'on déplace le curseur
    slider.addEventListener('input', function () {
        root.style.setProperty('--reader-font-size', slider.value + 'rem');
        try { localStorage.setItem(KEY, slider.value); } catch (e) {}
    });
})();
