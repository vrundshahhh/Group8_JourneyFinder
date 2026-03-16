<?php
// attractions.php
require 'db.php';
require 'header.php';
?>

<style>
    .hero-booking { min-height: 100vh; position: relative; display: flex; align-items: center; justify-content: center; background: linear-gradient(to bottom, rgba(0,0,0,0.6), rgba(0,0,0,0.2)), url('https://images.unsplash.com/photo-1534430480872-3498386e7856?q=80&w=2070') center/cover; background-attachment: fixed; padding-top: 120px; padding-bottom: 60px; }
    .hero-content { width: 100%; max-width: 1400px; padding: 0 5vw; z-index: 10; }
    .hero-content h1 { font-family: var(--font-display); font-size: 5.5rem; color: #fff; margin-bottom: 10px; line-height: 1.1; }
    .hero-content p { font-size: 1.2rem; color: #ddd; margin-bottom: 40px; text-transform: uppercase; letter-spacing: 2px; }
    
    .module-nav { display: flex; gap: 15px; margin-bottom: 30px; flex-wrap: wrap; }
    .mod-link { padding: 12px 25px; border-radius: 50px; border: 1px solid var(--border-subtle); color: #fff; text-transform: uppercase; font-size: 0.85rem; font-weight: bold; letter-spacing: 1px; display: flex; align-items: center; gap: 8px; transition: 0.3s; background: rgba(0,0,0,0.5); }
    .mod-link.active { background: var(--gold-primary); color: #000; border-color: var(--gold-primary); }
    .mod-link:hover:not(.active) { background: #fff; color: #000; }

    .search-console { background: rgba(10,10,10,0.85); backdrop-filter: blur(25px); border: 1px solid var(--border-subtle); padding: 20px; border-radius: 16px; box-shadow: 0 30px 60px rgba(0,0,0,0.5); }
    
    .sc-grid { display: grid; grid-template-columns: 2fr 1.5fr auto; gap: 10px; transition: 0.4s; }
    .sc-input { background: rgba(255,255,255,0.03); border-radius: 10px; padding: 15px 20px; display: flex; flex-direction: column; justify-content: center; border: 1px solid transparent; transition: 0.3s; }
    .sc-input:hover { background: rgba(255,255,255,0.06); border-color: var(--gold-dim); }
    .sc-input label { font-size: 0.75rem; text-transform: uppercase; color: var(--gold-primary); font-weight: bold; margin-bottom: 5px; letter-spacing: 1px; display: flex; align-items: center; gap: 5px; }
    .sc-input input { background: transparent; border: none; color: #fff; font-size: 1.1rem; outline: none; width: 100%; font-weight: 600; }
    .sc-input input::placeholder { color: var(--text-muted); font-weight: 400; }
    
    .btn-search { background: var(--gold-primary); color: #000; border: none; border-radius: 10px; padding: 0 50px; font-weight: bold; text-transform: uppercase; font-size: 1.1rem; letter-spacing: 1px; cursor: pointer; transition: 0.3s; height: 100%; min-height: 70px; }
    .btn-search:hover { background: #fff; box-shadow: var(--gold-glow); transform: translateY(-2px); }

    /* Editorial Sections */
    .manifesto-sec { padding: 120px 5vw; max-width: 1400px; margin: 0 auto; text-align: center; }
    .manifesto-sec h2 { font-family: var(--font-display); font-size: 3.5rem; margin-bottom: 30px; line-height: 1.1; }
    .manifesto-sec p { font-size: 1.1rem; color: var(--text-muted); line-height: 1.8; max-width: 900px; margin: 0 auto; }

    .page-section { padding: 50px 5vw 120px 5vw; max-width: 1600px; margin: 0 auto; }
    
    .exp-split { display: flex; gap: 80px; align-items: center; margin-bottom: 120px; }
    .exp-split:nth-child(even) { flex-direction: row-reverse; }
    .exp-img { flex: 1; height: 500px; border-radius: 16px; overflow: hidden; position: relative; border: 1px solid var(--border-subtle); }
    .exp-img img { width: 100%; height: 100%; object-fit: cover; transition: 0.8s; }
    .exp-split:hover .exp-img img { transform: scale(1.03); }
    .exp-text { flex: 1; padding: 40px; }
    .exp-text h3 { font-family: var(--font-display); font-size: 3.5rem; margin-bottom: 25px; line-height: 1.1; }
    .exp-text p { color: var(--text-muted); line-height: 1.8; font-size: 1.1rem; margin-bottom: 30px; }
    
    .badge-permit { display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 77, 77, 0.1); border: 1px solid #ff4d4d; color: #ff4d4d; padding: 8px 15px; border-radius: 4px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; margin-bottom: 20px; }
    .btn-gold-hollow { border: 1px solid var(--gold-primary); color: var(--gold-primary); padding: 12px 30px; border-radius: 8px; text-transform: uppercase; font-size: 0.9rem; font-weight: bold; letter-spacing: 1px; transition: 0.3s; display: inline-block; }
    .btn-gold-hollow:hover { background: var(--gold-primary); color: #000; box-shadow: var(--gold-glow); }
</style>

<div class="hero-booking reveal-up">
    <div class="hero-content">
        <div class="module-nav">
            <a href="index.php" class="mod-link"><i class="ri-hotel-bed-fill"></i> Stays</a>
            <a href="flights.php" class="mod-link"><i class="ri-plane-fill"></i> Flights</a>
            <a href="cars.php" class="mod-link"><i class="ri-roadster-fill"></i> Car Rentals</a>
            <a href="taxis.php" class="mod-link"><i class="ri-taxi-fill"></i> Airport Taxis</a>
            <a href="attractions.php" class="mod-link active"><i class="ri-compass-3-fill"></i> Attractions</a>
        </div>

        <h1>Exclusive <i class="text-gold">Experiences</i>.</h1>
        <p>Private Safaris, Himalayan Tours & Royal Heritage.</p>

        <form action="attraction_results.php" method="GET" class="search-console">
            <div class="sc-grid">
                <div class="sc-input">
                    <label><i class="ri-map-pin-line"></i> Destination</label>
                    <input type="text" name="location" placeholder="e.g., Ranthambore, Varanasi" required>
                </div>
                <div class="sc-input">
                    <label><i class="ri-calendar-line"></i> Visit Date</label>
                    <input type="text" name="date" id="attr-date" placeholder="Select Date" required>
                </div>
                <button type="submit" class="btn-search">Explore</button>
            </div>
        </form>
    </div>
</div>

<div class="manifesto-sec reveal-up">
    <h2 class="text-gold">Discover the Hidden Wonders of India.</h2>
    <p>We offer curated travel experiences that go far beyond regular sightseeing. From enjoying a private dinner with a royal family to booking an exclusive zone in a national park, our tours are designed for guests who want to see the best of India in comfort, style, and privacy.</p>
</div>

<div class="page-section">
    <div class="exp-split reveal-up">
        <div class="exp-img">
            <img src="https://images.unsplash.com/photo-1615529182904-14819c35db37?q=80&w=1000" alt="Tiger Safari">
        </div>
        <div class="exp-text">
            <h3>Private Wildlife <i class="text-gold">Safaris.</i></h3>
            <p>Skip the crowded tourist jeeps. Journey Finder helps you book private safari zones in famous parks like Ranthambore and Bandhavgarh. Accompanied by expert nature guides, you get the best chance to see the majestic Bengal Tiger in complete privacy.</p>
            <a href="attraction_results.php?location=safari" class="btn-gold-hollow">View Safari Options</a>
        </div>
    </div>

    <div class="exp-split reveal-up">
        <div class="exp-img">
            <img src="https://images.unsplash.com/photo-1544644181-1484b3fdfc62?q=80&w=1000" alt="Himalayas">
        </div>
        <div class="exp-text">
            <div class="badge-permit"><i class="ri-error-warning-fill"></i> Special Permit Required</div>
            <h3>Himalayan <i class="text-gold">Adventures.</i></h3>
            <p>Explore restricted, breathtaking locations like Nubra Valley and Pangong Lake safely and comfortably. We handle all the necessary government paperwork, including your Inner Line Permits (ILP), so you can enjoy the mountains without any administrative hassle.</p>
            <a href="attraction_results.php?location=himalayas" class="btn-gold-hollow">Explore the Himalayas</a>
        </div>
    </div>
    
    <div class="exp-split reveal-up">
        <div class="exp-img">
            <img src="https://images.unsplash.com/photo-1524492412937-b28074a5d7da?q=80&w=1000" alt="Rajasthan Palace">
        </div>
        <div class="exp-text">
            <h3>Royal Palace <i class="text-gold">Tours.</i></h3>
            <p>Enjoy private dinners at beautiful locations like Lake Pichola, or take a special after-hours tour of the City Palace in Rajasthan. We connect you with rich cultural experiences that highlight the incredible history and royal heritage of India.</p>
            <a href="attraction_results.php?location=rajasthan" class="btn-gold-hollow">View Heritage Tours</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        flatpickr("#attr-date", { mode: "single", minDate: "today", dateFormat: "Y-m-d", theme: "dark" });
    });
</script>

<?php require 'footer.php'; ?>