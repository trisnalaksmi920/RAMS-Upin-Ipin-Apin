// =====================================
// RAMS - GLOBAL JAVASCRIPT
// =====================================

document.addEventListener("DOMContentLoaded", function () {

    const tampilSandi = document.querySelector("[data-show-password]");
    const sandi = document.getElementById("kata_sandi");
    if (tampilSandi && sandi) {
        tampilSandi.addEventListener("change", function () {
            sandi.type = tampilSandi.checked ? "text" : "password";
        });
    }

    // Mengambil tombol menu dan sidebar
    const menuToggle = document.getElementById("ramsSidebarToggle");
    const sidebar = document.querySelector(".rams-sidebar");

    // Membuka dan menutup sidebar
    if (menuToggle && sidebar) {

        menuToggle.addEventListener("click", function () {

            const terbuka = sidebar.classList.toggle("is-open");
            menuToggle.setAttribute("aria-expanded", terbuka);

        });

    }

    const tombolTutup = document.querySelector(".rams-sidebar-close");
    if (tombolTutup && sidebar && menuToggle) {
        tombolTutup.addEventListener("click", function () {
            sidebar.classList.remove("is-open");
            menuToggle.setAttribute("aria-expanded", "false");
            menuToggle.focus();
        });
    }

    // Menutup sidebar setelah menu dipilih
    const menuLinks = document.querySelectorAll(".rams-nav-link");

    menuLinks.forEach(function (link) {

        link.addEventListener("click", function () {

            if (window.innerWidth <= 992 && sidebar) {
                sidebar.classList.remove("is-open");
                if (menuToggle) menuToggle.setAttribute("aria-expanded", "false");
            }

        });

    });

    // Menutup sidebar menggunakan tombol Escape
    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape" && sidebar) {
            sidebar.classList.remove("is-open");
            if (menuToggle) menuToggle.setAttribute("aria-expanded", "false");
        }

    });

});
