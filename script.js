// ==========================================
// ZAMRI STUDIO - MAIN JAVASCRIPT
// ==========================================


// ==========================================
// 1. MOBILE NAVIGATION
// ==========================================

const menuToggle = document.getElementById("menu-toggle");
const navMenu = document.getElementById("nav-menu");
const navLinks = document.querySelectorAll(".nav-link");

if (menuToggle && navMenu) {
    menuToggle.addEventListener("click", () => {
        navMenu.classList.toggle("show");

        const icon = menuToggle.querySelector("i");

        if (icon) {
            icon.classList.toggle("fa-bars");
            icon.classList.toggle("fa-xmark");
        }
    });

    navLinks.forEach(link => {
        link.addEventListener("click", () => {
            navMenu.classList.remove("show");

            const icon = menuToggle.querySelector("i");

            if (icon) {
                icon.classList.remove("fa-xmark");
                icon.classList.add("fa-bars");
            }
        });
    });
}


// ==========================================
// 2. NAVBAR SCROLL EFFECT
// ==========================================

const header = document.getElementById("header");

if (header) {
    window.addEventListener("scroll", () => {
        header.classList.toggle("scrolled", window.scrollY > 50);
    });
}


// ==========================================
// 3. PORTFOLIO FILTER
// ==========================================

const filterButtons = document.querySelectorAll(".filter-btn");
const portfolioItems = document.querySelectorAll(".portfolio-item");

filterButtons.forEach(button => {
    button.addEventListener("click", () => {

        // Active button
        filterButtons.forEach(btn => {
            btn.classList.remove("active");
        });

        button.classList.add("active");

        const filterValue = button.dataset.filter;

        // Filter gallery
        portfolioItems.forEach(item => {
            const category = item.dataset.category;

            const isMatch =
                filterValue === "all" ||
                filterValue === category;

            item.style.display = isMatch ? "" : "none";
        });
    });
});


// ==========================================
// 4. LIGHTBOX GALLERY FOTO & VIDEO
// ==========================================

const lightbox = document.getElementById("lightbox");
const lightboxImg = document.getElementById("lightbox-img");

const closeLightbox = document.querySelector(".lightbox-close");
const nextButton = document.querySelector(".lightbox-next");
const prevButton = document.querySelector(".lightbox-prev");

let currentGallery = [];
let currentIndex = 0;

// Buat elemen video untuk lightbox
let lightboxVideo = null;

if (lightbox && lightboxImg) {
    lightboxVideo = document.createElement("video");

    lightboxVideo.id = "lightbox-video";
    lightboxVideo.controls = true;
    lightboxVideo.playsInline = true;
    lightboxVideo.style.display = "none";
    lightboxVideo.style.maxWidth = "90%";
    lightboxVideo.style.maxHeight = "85vh";

    lightboxImg.insertAdjacentElement("afterend", lightboxVideo);
}


// ==========================================
// 5. GET VISIBLE GALLERY ITEMS
// ==========================================

function updateVisibleGallery() {
    currentGallery = Array.from(portfolioItems).filter(item => {
        return window.getComputedStyle(item).display !== "none";
    });
}


// ==========================================
// 6. OPEN LIGHTBOX
// ==========================================

function openLightbox(index) {

    if (!lightbox || currentGallery.length === 0) {
        return;
    }

    if (index < 0 || index >= currentGallery.length) {
        return;
    }

    currentIndex = index;

    const item = currentGallery[currentIndex];

    const image = item.querySelector("img");
    const video = item.querySelector("video");

    // Jika item berupa video
    if (video) {

        const videoSource = video.querySelector("source");

        const videoUrl =
            item.dataset.mediaSrc ||
            (videoSource ? videoSource.src : video.src);

        lightboxImg.style.display = "none";

        if (lightboxVideo) {
            lightboxVideo.style.display = "block";
            lightboxVideo.src = videoUrl;
            lightboxVideo.load();

            lightboxVideo.play().catch(() => {
                // Video dapat diputar manual melalui kontrol.
            });
        }

    }

    // Jika item berupa foto
    else if (image) {

        if (lightboxVideo) {
            lightboxVideo.pause();
            lightboxVideo.removeAttribute("src");
            lightboxVideo.load();
            lightboxVideo.style.display = "none";
        }

        lightboxImg.src = image.src;
        lightboxImg.alt = image.alt || "Portfolio Zamri Studio";
        lightboxImg.style.display = "block";
    }

    else {
        return;
    }

    lightbox.classList.add("show");
    document.body.style.overflow = "hidden";
}


// ==========================================
// 7. CLICK PORTFOLIO ITEM
// ==========================================

portfolioItems.forEach(item => {

    item.style.cursor = "pointer";

    item.addEventListener("click", event => {

        // Hindari klik tombol/link di dalam kartu
        if (event.target.closest("a, button")) {
            return;
        }

        updateVisibleGallery();

        const index = currentGallery.indexOf(item);

        if (index !== -1) {
            openLightbox(index);
        }
    });

});


// ==========================================
// 8. NEXT GALLERY ITEM
// ==========================================

if (nextButton) {
    nextButton.addEventListener("click", event => {
        event.stopPropagation();

        updateVisibleGallery();

        if (currentGallery.length === 0) return;

        const nextIndex =
            (currentIndex + 1) % currentGallery.length;

        openLightbox(nextIndex);
    });
}


// ==========================================
// 9. PREVIOUS GALLERY ITEM
// ==========================================

if (prevButton) {
    prevButton.addEventListener("click", event => {
        event.stopPropagation();

        updateVisibleGallery();

        if (currentGallery.length === 0) return;

        const prevIndex =
            (currentIndex - 1 + currentGallery.length) %
            currentGallery.length;

        openLightbox(prevIndex);
    });
}


// ==========================================
// 10. CLOSE LIGHTBOX
// ==========================================

function closeLightboxFunction() {

    if (!lightbox) return;

    lightbox.classList.remove("show");

    document.body.style.overflow = "";

    if (lightboxVideo) {
        lightboxVideo.pause();
        lightboxVideo.removeAttribute("src");
        lightboxVideo.load();
        lightboxVideo.style.display = "none";
    }

    if (lightboxImg) {
        lightboxImg.style.display = "block";
        lightboxImg.removeAttribute("src");
    }
}

if (closeLightbox) {
    closeLightbox.addEventListener(
        "click",
        closeLightboxFunction
    );
}


// Klik area luar konten untuk menutup lightbox
if (lightbox) {
    lightbox.addEventListener("click", event => {
        if (event.target === lightbox) {
            closeLightboxFunction();
        }
    });
}


// ==========================================
// 11. KEYBOARD NAVIGATION
// ==========================================

document.addEventListener("keydown", event => {

    if (!lightbox || !lightbox.classList.contains("show")) {
        return;
    }

    if (event.key === "Escape") {
        closeLightboxFunction();
    }

    if (event.key === "ArrowRight" && nextButton) {
        nextButton.click();
    }

    if (event.key === "ArrowLeft" && prevButton) {
        prevButton.click();
    }
});


// ==========================================
// 12. VIDEO SHOWREEL
// ==========================================

const playReel = document.getElementById("play-reel");
const videoModal = document.getElementById("video-modal");
const showreelVideo = document.getElementById("showreel-video");
const videoClose = document.querySelector(".video-close");

if (playReel && videoModal && showreelVideo) {

    playReel.addEventListener("click", () => {

        videoModal.classList.add("show");
        document.body.style.overflow = "hidden";

        showreelVideo.play().catch(() => {
            alert("Silakan periksa file video showreel Anda.");
        });
    });
}

function closeVideo() {

    if (!videoModal || !showreelVideo) return;

    showreelVideo.pause();
    showreelVideo.currentTime = 0;

    videoModal.classList.remove("show");
    document.body.style.overflow = "";
}

if (videoClose) {
    videoClose.addEventListener("click", closeVideo);
}

if (videoModal) {
    videoModal.addEventListener("click", event => {
        if (event.target === videoModal) {
            closeVideo();
        }
    });
}


// ==========================================
// 13. FOOTER CURRENT YEAR
// ==========================================

const yearElement = document.getElementById("year");

if (yearElement) {
    yearElement.textContent = new Date().getFullYear();
}


// ==========================================
// 14. ACTIVE NAVIGATION ON SCROLL
// ==========================================

const sections = document.querySelectorAll("section[id]");

if (sections.length > 0) {

    window.addEventListener("scroll", () => {

        let current = "";

        sections.forEach(section => {

            const sectionTop = section.offsetTop - 150;
            const sectionHeight = section.offsetHeight;

            if (
                window.scrollY >= sectionTop &&
                window.scrollY < sectionTop + sectionHeight
            ) {
                current = section.id;
            }
        });

        navLinks.forEach(link => {

            link.classList.remove("active");

            if (link.getAttribute("href") === "#" + current) {
                link.classList.add("active");
            }
        });
    });
}
