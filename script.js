
// =============================
// MOBILE NAVIGATION
// =============================

const menuToggle = document.getElementById("menu-toggle");
const navMenu = document.getElementById("nav-menu");
const navLinks = document.querySelectorAll(".nav-link");

menuToggle.addEventListener("click", () => {
    navMenu.classList.toggle("show");

    const icon = menuToggle.querySelector("i");

    icon.classList.toggle("fa-bars");
    icon.classList.toggle("fa-xmark");
});

// Close menu after clicking link

navLinks.forEach(link => {
    link.addEventListener("click", () => {
        navMenu.classList.remove("show");

        menuToggle.querySelector("i").classList.remove("fa-xmark");
        menuToggle.querySelector("i").classList.add("fa-bars");
    });
});


// =============================
// NAVBAR SCROLL EFFECT
// =============================

const header = document.getElementById("header");

window.addEventListener("scroll", () => {
    header.classList.toggle("scrolled", window.scrollY > 50);
});


// =============================
// PORTFOLIO FILTER
// =============================

const filterButtons = document.querySelectorAll(".filter-btn");
const portfolioItems = document.querySelectorAll(".portfolio-item");

filterButtons.forEach(button => {

    button.addEventListener("click", () => {

        filterButtons.forEach(btn => {
            btn.classList.remove("active");
        });

        button.classList.add("active");

        const filterValue = button.getAttribute("data-filter");

        portfolioItems.forEach(item => {

            const category = item.getAttribute("data-category");

            if (filterValue === "all" || filterValue === category) {
                item.style.display = "block";
            } else {
                item.style.display = "none";
            }

        });

    });

});


// =============================
// LIGHTBOX GALLERY
// =============================

const lightbox = document.getElementById("lightbox");
const lightboxImg = document.getElementById("lightbox-img");

const closeLightbox = document.querySelector(".lightbox-close");
const nextButton = document.querySelector(".lightbox-next");
const prevButton = document.querySelector(".lightbox-prev");

let currentImages = [];
let currentIndex = 0;

// Get visible images

function updateVisibleImages() {

    currentImages = Array.from(portfolioItems)
        .filter(item => item.style.display !== "none")
        .map(item => item.querySelector("img"));

}

// Open image

function openLightbox(index) {

    currentIndex = index;

    lightboxImg.src = currentImages[currentIndex].src;
    lightboxImg.alt = currentImages[currentIndex].alt;

    lightbox.classList.add("show");
    document.body.style.overflow = "hidden";

}

// Click portfolio item

portfolioItems.forEach(item => {

    item.addEventListener("click", () => {

        updateVisibleImages();

        const clickedImage = item.querySelector("img");

        currentIndex = currentImages.indexOf(clickedImage);

        openLightbox(currentIndex);

    });

});

// Next image

nextButton.addEventListener("click", () => {

    currentIndex = (currentIndex + 1) % currentImages.length;

    openLightbox(currentIndex);

});

// Previous image

prevButton.addEventListener("click", () => {

    currentIndex = (currentIndex - 1 + currentImages.length)
        % currentImages.length;

    openLightbox(currentIndex);

});

// Close lightbox

function closeLightboxFunction() {

    lightbox.classList.remove("show");
    document.body.style.overflow = "";

}

closeLightbox.addEventListener("click", closeLightboxFunction);

// Click outside image

lightbox.addEventListener("click", (event) => {

    if (event.target === lightbox) {
        closeLightboxFunction();
    }

});

// Keyboard navigation

document.addEventListener("keydown", (event) => {

    if (!lightbox.classList.contains("show")) return;

    if (event.key === "Escape") {
        closeLightboxFunction();
    }

    if (event.key === "ArrowRight") {
        nextButton.click();
    }

    if (event.key === "ArrowLeft") {
        prevButton.click();
    }

});


// =============================
// VIDEO SHOWREEL
// =============================

const playReel = document.getElementById("play-reel");
const videoModal = document.getElementById("video-modal");
const video = document.getElementById("showreel-video");
const videoClose = document.querySelector(".video-close");

playReel.addEventListener("click", () => {

    videoModal.classList.add("show");
    document.body.style.overflow = "hidden";

    video.play().catch(() => {
        alert("Silakan tambahkan file video showreel terlebih dahulu.");
    });

});

videoClose.addEventListener("click", closeVideo);

videoModal.addEventListener("click", (event) => {

    if (event.target === videoModal) {
        closeVideo();
    }

});

function closeVideo() {

    video.pause();
    video.currentTime = 0;

    videoModal.classList.remove("show");
    document.body.style.overflow = "";

}


// =============================
// FOOTER CURRENT YEAR
// =============================

document.getElementById("year").textContent =
    new Date().getFullYear();


// =============================
// ACTIVE NAVIGATION ON SCROLL
// =============================

const sections = document.querySelectorAll("section[id]");

window.addEventListener("scroll", () => {

    let current = "";

    sections.forEach(section => {

        const sectionTop = section.offsetTop - 150;
        const sectionHeight = section.offsetHeight;

        if (
            window.scrollY >= sectionTop &&
            window.scrollY < sectionTop + sectionHeight
        ) {
            current = section.getAttribute("id");
        }

    });

    navLinks.forEach(link => {

        link.classList.remove("active");

        if (link.getAttribute("href") === "#" + current) {
            link.classList.add("active");
        }

    });

});
