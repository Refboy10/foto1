
<?php
require_once __DIR__ . '/config/database.php';

/*
|--------------------------------------------------------------------------
| AMBIL DATA GALERI DARI DATABASE
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT *
    FROM gallery
    WHERE is_published = 1
    ORDER BY created_at DESC
");

$galleryItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| FUNGSI KEAMANAN OUTPUT
|--------------------------------------------------------------------------
*/

function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/*
|--------------------------------------------------------------------------
| URL FILE GALERI
|--------------------------------------------------------------------------
*/

function galleryUrl($filename) {
    return 'storage/gallery/' . rawurlencode($filename);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="ZAMRI STUDIO - Photography and Videography Portfolio">

    <title>ZAMRI STUDIO | Photography &amp; Videography</title>

    <!-- GOOGLE FONTS -->

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- FONT AWESOME -->

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- CSS UTAMA -->

    <link rel="stylesheet" href="style.css">

    <!-- CSS TAMBAHAN GALERI -->

    <style>

        .portfolio-item {
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .portfolio-media {
            display: block;
            width: 100%;
            height: 100%;
            min-height: 260px;
            object-fit: cover;
        }

        .portfolio-item video {
            background: #080808;
        }

        .portfolio-empty {
            grid-column: 1 / -1;
            padding: 50px 20px;
            text-align: center;
            color: #a5a5a5;
        }

        .portfolio-empty i {
            font-size: 40px;
            color: #c6a47e;
            margin-bottom: 15px;
        }

        #lightbox video {
            max-width: 90vw;
            max-height: 85vh;
            background: #000;
        }

    </style>

</head>

<body>

<!-- ==================================================
     NAVBAR
================================================== -->

<header class="header" id="header">

    <nav class="navbar container">

        <a href="#home" class="logo">
            ZAMRI<span>STUDIO.</span>
        </a>

        <ul class="nav-menu" id="nav-menu">

            <li><a href="#home" class="nav-link active">Home</a></li>

            <li><a href="#about" class="nav-link">About</a></li>

            <li><a href="#portfolio" class="nav-link">Portfolio</a></li>

            <li><a href="#services" class="nav-link">Services</a></li>

            <li><a href="#contact" class="nav-link">Contact</a></li>

        </ul>

        <a href="#contact" class="nav-button">
            Let's Talk
            <i class="fas fa-arrow-up-right-from-square"></i>
        </a>

        <div class="menu-toggle" id="menu-toggle">
            <i class="fas fa-bars"></i>
        </div>

    </nav>

</header>


<!-- ==================================================
     HERO SECTION
================================================== -->

<section class="hero" id="home">

    <div class="hero-overlay"></div>

    <div class="hero-content container">

        <p class="hero-subtitle">
            <span></span> PHOTOGRAPHY &amp; VIDEOGRAPHY
        </p>

        <h1>
            Capturing<br>
            Moments,<br>
            <span>Creating Stories.</span>
        </h1>

        <p class="hero-description">
            We capture the beauty of every moment and turn it
            into timeless visual stories that last forever.
        </p>

        <div class="hero-buttons">

            <a href="#portfolio" class="btn-primary">
                Explore My Work
                <i class="fas fa-arrow-right"></i>
            </a>

            <a href="#about" class="btn-outline">
                Discover More
            </a>

        </div>

    </div>

    <div class="hero-bottom container">

        <span>BASED IN INDONESIA</span>

        <span>EST. 2024</span>

        <div class="scroll-indicator">

            <span>SCROLL TO EXPLORE</span>

            <i class="fas fa-arrow-down"></i>

        </div>

    </div>

</section>


<!-- ==================================================
     CLIENT LOGOS
================================================== -->

<section class="clients" aria-label="Client logos">

    <div class="container clients-heading">

        <p class="section-label">TRUSTED BY</p>

    </div>

    <div class="clients-marquee">

        <div class="clients-track">

            <div class="clients-group">

                <span class="client-logo">#</span>
                <span class="client-logo">#</span>
                <span class="client-logo">#</span>
                <span class="client-logo">#</span>
                <span class="client-logo">#</span>

            </div>

            <div class="clients-group" aria-hidden="true">

                <span class="client-logo">#</span>
                <span class="client-logo">#</span>
                <span class="client-logo">#</span>
                <span class="client-logo">#</span>
                <span class="client-logo">#</span>

            </div>

        </div>

    </div>

</section>


<!-- ==================================================
     ABOUT SECTION
================================================== -->

<section class="about section-padding" id="about">

    <div class="container about-grid">

        <div class="about-image">

            <img
                src="https://images.unsplash.com/photo-1452587925148-ce544e77e70d?w=900"
                alt="Photographer holding camera"
            >

            <div class="experience-box">

                <h2>05+</h2>

                <p>
                    Years of<br>
                    Experience
                </p>

            </div>

        </div>

        <div class="about-content">

            <p class="section-label">ABOUT ME</p>

            <h2>
                Behind Every<br>
                Frame, There's a<br>
                <span>Story to Tell.</span>
            </h2>

            <p>
                Hello! I'm a professional photographer and videographer
                who believes that every moment has its own story.
                Through photography and filmmaking, I transform
                ordinary moments into extraordinary memories.
            </p>

            <p>
                My passion is creating beautiful visuals with
                creativity, emotion, and attention to detail.
            </p>

            <div class="about-stats">

                <div>
                    <h3>150+</h3>
                    <span>Projects Completed</span>
                </div>

                <div>
                    <h3>80+</h3>
                    <span>Happy Clients</span>
                </div>

                <div>
                    <h3>5+</h3>
                    <span>Years Experience</span>
                </div>

            </div>

            <a href="#contact" class="text-link">
                Let's Work Together
                <i class="fas fa-arrow-right"></i>
            </a>

        </div>

    </div>

</section>


<!-- ==================================================
     PORTFOLIO SECTION
================================================== -->

<section class="portfolio section-padding" id="portfolio">

    <div class="container">

        <div class="section-heading">

            <div>

                <p class="section-label">SELECTED WORKS</p>

                <h2>
                    My Creative <span>Portfolio.</span>
                </h2>

            </div>

            <p class="heading-description">
                A collection of moments, emotions, and stories
                captured through my lens.
            </p>

        </div>


        <!-- FILTER KATEGORI -->

        <div class="portfolio-filter">

            <button class="filter-btn active" data-filter="all">
                All Works
            </button>

            <button class="filter-btn" data-filter="photography">
                Photography
            </button>

            <button class="filter-btn" data-filter="videography">
                Videography
            </button>

            <button class="filter-btn" data-filter="wedding">
                Wedding
            </button>

            <button class="filter-btn" data-filter="commercial">
                Commercial
            </button>

        </div>


        <!-- GALERI DINAMIS -->

        <div class="portfolio-grid" id="portfolio-grid">

            <?php if (empty($galleryItems)): ?>

                <div class="portfolio-empty">

                    <i class="far fa-images"></i>

                    <h3>Belum Ada Karya</h3>

                    <p>
                        Silakan tambahkan foto atau video melalui halaman admin.
                    </p>

                </div>

            <?php else: ?>

                <?php foreach ($galleryItems as $item): ?>

                    <?php
                        $mediaUrl = galleryUrl($item['file_name']);
                    ?>

                    <div
                        class="portfolio-item"
                        data-category="<?= h($item['category']) ?>"
                        data-media-type="<?= h($item['media_type']) ?>"
                        data-media-src="<?= h($mediaUrl) ?>"
                        data-title="<?= h($item['title']) ?>"
                    >

                        <?php if ($item['media_type'] === 'video'): ?>

                            <video
                                class="portfolio-media"
                                muted
                                playsinline
                                preload="metadata"
                            >

                                <source
                                    src="<?= h($mediaUrl) ?>"
                                    type="<?= h($item['mime_type']) ?>"
                                >

                                Browser tidak mendukung video.

                            </video>

                        <?php else: ?>

                            <img
                                class="portfolio-media"
                                src="<?= h($mediaUrl) ?>"
                                alt="<?= h($item['title']) ?>"
                                loading="lazy"
                            >

                        <?php endif; ?>


                        <div class="portfolio-info">

                            <span>
                                <?= h(strtoupper($item['category'])) ?>
                            </span>

                            <h3>
                                <?= h($item['title']) ?>
                            </h3>

                            <button class="view-btn" type="button">

                                <i class="fas fa-arrow-up-right-from-square"></i>

                            </button>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- ==================================================
     LIGHTBOX
================================================== -->

<div class="lightbox" id="lightbox">

    <button class="lightbox-close" type="button" aria-label="Close preview">
        <i class="fas fa-times"></i>
    </button>

    <button class="lightbox-prev" type="button" aria-label="Previous media">
        <i class="fas fa-chevron-left"></i>
    </button>

    <img
        src=""
        alt="Portfolio preview"
        id="lightbox-img"
    >

    <button class="lightbox-next" type="button" aria-label="Next media">
        <i class="fas fa-chevron-right"></i>
    </button>

</div>


<!-- ==================================================
     SHOWREEL
================================================== -->

<section class="showreel">

    <div class="showreel-overlay"></div>

    <div class="showreel-content">

        <p class="section-label">WATCH MY SHOWREEL</p>

        <h2>
            Every Frame Tells<br>
            A Different Story.
        </h2>

        <button
            class="play-button"
            id="play-reel"
            type="button"
            aria-label="Play showreel"
        >

            <i class="fas fa-play"></i>

        </button>

        <p>CREATIVE FILM PRODUCTION</p>

    </div>

</section>


<!-- VIDEO MODAL -->

<div class="video-modal" id="video-modal">

    <button class="video-close" type="button">
        <i class="fas fa-times"></i>
    </button>

    <video id="showreel-video" controls playsinline>

        <source src="assets/testing1.mp4" type="video/mp4">

        Browser Anda tidak mendukung video.

    </video>

</div>


<!-- ==================================================
     SERVICES SECTION
================================================== -->

<section class="services section-padding" id="services">

    <div class="container">

        <div class="section-heading">

            <div>

                <p class="section-label">WHAT I DO</p>

                <h2>
                    My Creative <span>Services.</span>
                </h2>

            </div>

        </div>


        <div class="services-grid">

            <div class="service-card">

                <div class="service-icon">
                    <i class="fas fa-camera"></i>
                </div>

                <span>01</span>

                <h3>Photography</h3>

                <p>
                    Professional photography for portraits,
                    events, products, and lifestyle.
                </p>

                <a href="#contact">
                    Get in Touch
                    <i class="fas fa-arrow-right"></i>
                </a>

            </div>


            <div class="service-card">

                <div class="service-icon">
                    <i class="fas fa-video"></i>
                </div>

                <span>02</span>

                <h3>Videography</h3>

                <p>
                    Cinematic video production that brings
                    your ideas and stories to life.
                </p>

                <a href="#contact">
                    Get in Touch
                    <i class="fas fa-arrow-right"></i>
                </a>

            </div>


            <div class="service-card">

                <div class="service-icon">
                    <i class="fas fa-ring"></i>
                </div>

                <span>03</span>

                <h3>Wedding Documentation</h3>

                <p>
                    Capturing beautiful wedding memories
                    with emotional storytelling.
                </p>

                <a href="#contact">
                    Get in Touch
                    <i class="fas fa-arrow-right"></i>
                </a>

            </div>


            <div class="service-card">

                <div class="service-icon">
                    <i class="fas fa-bullhorn"></i>
                </div>

                <span>04</span>

                <h3>Commercial Content</h3>

                <p>
                    Creative visual content for brands,
                    advertisements, and businesses.
                </p>

                <a href="#contact">
                    Get in Touch
                    <i class="fas fa-arrow-right"></i>
                </a>

            </div>

        </div>

    </div>

</section>


<!-- ==================================================
     CONTACT SECTION
================================================== -->

<section class="contact section-padding" id="contact">

    <div class="container contact-container">

        <p class="section-label">
            LET'S CREATE SOMETHING
        </p>

        <h2>
            Have A Story<br>
            To <span>Tell?</span>
        </h2>

        <p>
            Let's collaborate and create something extraordinary.
            Get in touch and tell me about your project.
        </p>

        <a
            href="https://wa.me/6285190996838?text=Halo%2C%20saya%20tertarik%20dengan%20jasa%20fotografi%20dan%20videografi."
            target="_blank"
            rel="noopener noreferrer"
            class="btn-primary"
        >

            Contact Me on WhatsApp
            <i class="fab fa-whatsapp"></i>

        </a>


        <div class="social-links">

            <a
                href="https://www.instagram.com/muchzamri_?jplx=MWM1c3Jta2g0YWRsaQ=="
                target="_blank"
                rel="noopener noreferrer"
            >
                <i class="fab fa-instagram"></i>
            </a>

            <a href="https://youtube.com/" target="_blank" rel="noopener noreferrer">
                <i class="fab fa-youtube"></i>
            </a>

            <a
                href="https://www.tiktok.com/@bvrzam?_r=1&_t=ZS-9CAUq5cvhUU"
                target="_blank"
                rel="noopener noreferrer"
            >
                <i class="fab fa-tiktok"></i>
            </a>

            <a href="mailto:hello@example.com">
                <i class="fas fa-envelope"></i>
            </a>

        </div>

    </div>

</section>


<!-- ==================================================
     FOOTER
================================================== -->

<footer class="footer">

    <div class="container footer-content">

        <a href="#home" class="logo">
            ZAMRI<span>STUDIO.</span>
        </a>

        <p>
            © <span id="year"></span> ZAMRI STUDIO. All Rights Reserved.
        </p>

        <a href="#home" class="back-top">
            BACK TO TOP ↑
        </a>

    </div>

</footer>


<!-- ==================================================
     JAVASCRIPT UTAMA
================================================== -->

<script src="script.js"></script>


<!-- ==================================================
     LIGHTBOX FOTO DAN VIDEO
================================================== -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const lightbox = document.getElementById('lightbox');

    const lightboxImage = document.getElementById('lightbox-img');

    const closeButton = document.querySelector('.lightbox-close');

    const previousButton = document.querySelector('.lightbox-prev');

    const nextButton = document.querySelector('.lightbox-next');

    const portfolioItems = Array.from(
        document.querySelectorAll('.portfolio-item')
    );

    let visibleItems = portfolioItems;

    let currentIndex = 0;

    let lightboxVideo = null;


    /*
    |--------------------------------------------------------------------------
    | HENTIKAN VIDEO LIGHTBOX
    |--------------------------------------------------------------------------
    */

    function stopVideo() {

        if (lightboxVideo) {

            lightboxVideo.pause();

            lightboxVideo.removeAttribute('src');

            lightboxVideo.load();

            lightboxVideo.remove();

            lightboxVideo = null;

        }

    }


    /*
    |--------------------------------------------------------------------------
    | TAMPILKAN FOTO ATAU VIDEO
    |--------------------------------------------------------------------------
    */

    function showMedia(index) {

        if (!visibleItems.length) return;

        currentIndex = (
            index + visibleItems.length
        ) % visibleItems.length;

        const item = visibleItems[currentIndex];

        const mediaType = item.dataset.mediaType;

        const mediaSrc = item.dataset.mediaSrc;

        const title = item.dataset.title || 'Portfolio preview';

        stopVideo();


        if (mediaType === 'video') {

            lightboxImage.style.display = 'none';

            lightboxVideo = document.createElement('video');

            lightboxVideo.src = mediaSrc;

            lightboxVideo.controls = true;

            lightboxVideo.autoplay = true;

            lightboxVideo.playsInline = true;

            lightboxVideo.style.maxWidth = '90vw';

            lightboxVideo.style.maxHeight = '85vh';

            lightboxVideo.style.background = '#000';

            lightboxVideo.setAttribute('aria-label', title);

            lightboxImage.insertAdjacentElement(
                'afterend',
                lightboxVideo
            );

        } else {

            lightboxImage.src = mediaSrc;

            lightboxImage.alt = title;

            lightboxImage.style.display = 'block';

        }


        lightbox.classList.add('show');

        lightbox.setAttribute('aria-hidden', 'false');

        document.body.style.overflow = 'hidden';

    }


    /*
    |--------------------------------------------------------------------------
    | TUTUP LIGHTBOX
    |--------------------------------------------------------------------------
    */

    function closeLightbox() {

        stopVideo();

        lightboxImage.src = '';

        lightboxImage.style.display = 'block';

        lightbox.classList.remove('show');

        lightbox.setAttribute('aria-hidden', 'true');

        document.body.style.overflow = '';

    }


    /*
    |--------------------------------------------------------------------------
    | KLIK KARTU PORTFOLIO
    |--------------------------------------------------------------------------
    */

    portfolioItems.forEach(function (item) {

        item.addEventListener('click', function () {

            visibleItems = portfolioItems.filter(function (portfolioItem) {

                return portfolioItem.style.display !== 'none';

            });

            const index = visibleItems.indexOf(item);

            if (index !== -1) {

                showMedia(index);

            }

        });

    });


    /*
    |--------------------------------------------------------------------------
    | TOMBOL LIGHTBOX
    |--------------------------------------------------------------------------
    */

    closeButton.addEventListener('click', closeLightbox);

    previousButton.addEventListener('click', function () {

        showMedia(currentIndex - 1);

    });

    nextButton.addEventListener('click', function () {

        showMedia(currentIndex + 1);

    });


    /*
    |--------------------------------------------------------------------------
    | KLIK AREA LUAR
    |--------------------------------------------------------------------------
    */

    lightbox.addEventListener('click', function (event) {

        if (event.target === lightbox) {

            closeLightbox();

        }

    });


    /*
    |--------------------------------------------------------------------------
    | KEYBOARD
    |--------------------------------------------------------------------------
    */

    document.addEventListener('keydown', function (event) {

        if (!lightbox.classList.contains('show')) return;

        if (event.key === 'Escape') {

            closeLightbox();

        }

        if (event.key === 'ArrowLeft') {

            showMedia(currentIndex - 1);

        }

        if (event.key === 'ArrowRight') {

            showMedia(currentIndex + 1);

        }

    });


    /*
    |--------------------------------------------------------------------------
    | FILTER KATEGORI
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('.filter-btn').forEach(function (button) {

        button.addEventListener('click', function () {

            const filter = button.dataset.filter;

            visibleItems = portfolioItems.filter(function (item) {

                return (
                    filter === 'all' ||
                    item.dataset.category === filter
                );

            });

        });

    });

});

</script>

</body>
</html>
