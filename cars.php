<?php
// cars.php
require 'db.php';
require 'header.php';
?>

<style>
    .hero-booking { min-height: 100vh; position: relative; display: flex; align-items: center; justify-content: center; background: linear-gradient(to bottom, rgba(0,0,0,0.7), rgba(0,0,0,0.3)), url('https://images.unsplash.com/photo-1617788138017-80ad40651399?q=80&w=2070') center/cover; background-attachment: fixed; padding-top: 120px; padding-bottom: 60px; }
    .hero-content { width: 100%; max-width: 1400px; padding: 0 5vw; z-index: 10; }
    .hero-content h1 { font-family: var(--font-display); font-size: 5.5rem; color: #fff; margin-bottom: 10px; line-height: 1.1; }
    .hero-content p { font-size: 1.2rem; color: #ddd; margin-bottom: 40px; text-transform: uppercase; letter-spacing: 2px; }
    
    .module-nav { display: flex; gap: 15px; margin-bottom: 30px; flex-wrap: wrap; }
    .mod-link { padding: 12px 25px; border-radius: 50px; border: 1px solid var(--border-subtle); color: #fff; text-transform: uppercase; font-size: 0.85rem; font-weight: bold; letter-spacing: 1px; display: flex; align-items: center; gap: 8px; transition: 0.3s; background: rgba(0,0,0,0.5); }
    .mod-link.active { background: var(--gold-primary); color: #000; border-color: var(--gold-primary); }
    .mod-link:hover:not(.active) { background: #fff; color: #000; }

    .search-console { background: rgba(10,10,10,0.85); backdrop-filter: blur(25px); border: 1px solid var(--border-subtle); padding: 25px; border-radius: 16px; box-shadow: 0 30px 60px rgba(0,0,0,0.5); }
    .sc-grid { display: grid; grid-template-columns: repeat(4, 1fr) auto; gap: 10px; transition: 0.4s; }
    
    .sc-input { background: rgba(255,255,255,0.03); border-radius: 10px; padding: 15px 20px; display: flex; flex-direction: column; justify-content: center; border: 1px solid transparent; transition: 0.3s; }
    .sc-input:hover { background: rgba(255,255,255,0.06); border-color: var(--gold-dim); }
    .sc-input label { font-size: 0.75rem; text-transform: uppercase; color: var(--gold-primary); font-weight: bold; margin-bottom: 5px; letter-spacing: 1px; display: flex; align-items: center; gap: 5px; }
    .sc-input input { background: transparent; border: none; color: #fff; font-size: 1.1rem; outline: none; width: 100%; font-weight: 600; }
    .sc-input input::placeholder { color: var(--text-muted); font-weight: 400; }
    
    .btn-search { background: var(--gold-primary); color: #000; border: none; border-radius: 10px; padding: 0 40px; font-weight: bold; text-transform: uppercase; font-size: 1.1rem; letter-spacing: 1px; cursor: pointer; transition: 0.3s; height: 100%; min-height: 70px; }
    .btn-search:hover { background: #fff; box-shadow: var(--gold-glow); transform: translateY(-2px); }

    .console-options { display: flex; gap: 30px; margin-top: 20px; padding-top: 15px; border-top: 1px solid var(--border-subtle); flex-wrap: wrap; }
    .checkbox-item { display: flex; align-items: center; gap: 10px; color: var(--text-light); font-size: 0.9rem; font-weight: bold; text-transform: uppercase; cursor: pointer; letter-spacing: 1px; }
    .checkbox-item input { accent-color: var(--gold-primary); width: 18px; height: 18px; }
    
    .hidden-field { display: none; }
    .hidden-field.active { display: flex; animation: fadeUp 0.3s ease forwards; }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

    /* Editorial Sections */
    .manifesto-sec { padding: 120px 5vw; max-width: 1400px; margin: 0 auto; text-align: center; }
    .manifesto-sec h2 { font-family: var(--font-display); font-size: 3.5rem; margin-bottom: 30px; line-height: 1.1; }
    .manifesto-sec p { font-size: 1.1rem; color: var(--text-muted); line-height: 1.8; max-width: 900px; margin: 0 auto; }

    .collection-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 40px; padding: 0 5vw 120px 5vw; max-width: 1600px; margin: 0 auto; }
    .col-card { position: relative; height: 500px; border-radius: 16px; overflow: hidden; border: 1px solid var(--border-subtle); transition: 0.5s; cursor: pointer; }
    .col-card:hover { border-color: var(--gold-primary); transform: translateY(-10px); box-shadow: 0 15px 30px rgba(0,0,0,0.8); }
    .col-img { width: 100%; height: 100%; object-fit: cover; transition: 0.8s; }
    .col-card:hover .col-img { transform: scale(1.05); }
    .col-content { position: absolute; bottom: 0; left: 0; width: 100%; padding: 40px 30px; background: linear-gradient(to top, rgba(0,0,0,0.95), transparent); }
    .col-content h3 { font-family: var(--font-display); font-size: 2.2rem; margin-bottom: 10px; color: #fff; line-height: 1; }
    .col-content p { color: var(--gold-primary); text-transform: uppercase; font-size: 0.85rem; letter-spacing: 2px; font-weight: bold; margin-bottom: 15px; }
    .col-content .desc { color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; }

    .split-sec { display: flex; align-items: center; gap: 80px; padding: 120px 5vw; background: var(--bg-surface); }
    .split-img { flex: 1; height: 500px; border-radius: 16px; object-fit: cover; }
    .split-text { flex: 1; }
    .split-text h2 { font-family: var(--font-display); font-size: 3.5rem; margin-bottom: 30px; line-height: 1; }
    .split-text p { font-size: 1.1rem; color: var(--text-muted); line-height: 1.8; margin-bottom: 20px; }
</style>

<div class="hero-booking reveal-up">
    <div class="hero-content">
        <div class="module-nav">
            <a href="index.php" class="mod-link"><i class="ri-hotel-bed-fill"></i> Stays</a>
            <a href="flights.php" class="mod-link"><i class="ri-plane-fill"></i> Flights</a>
            <a href="cars.php" class="mod-link active"><i class="ri-roadster-fill"></i> Car Rentals</a>
            <a href="taxis.php" class="mod-link"><i class="ri-taxi-fill"></i> Airport Taxis</a>
            <a href="attractions.php" class="mod-link"><i class="ri-compass-3-fill"></i> Attractions</a>
        </div>

        <h1>Luxury Car <i class="text-gold">Rentals</i>.</h1>
        <p>Premium SUVs, Vintage Classics & Top-Tier Chauffeur Services.</p>

        <form action="car_results.php" method="GET" class="search-console">
            <div class="sc-grid" id="car-search-grid">
                <div class="sc-input">
                    <label><i class="ri-map-pin-line"></i> Pick-up Location</label>
                    <input type="text" name="pickup_loc" placeholder="e.g., Mumbai, Jaipur" required>
                </div>
                
                <div class="sc-input hidden-field" id="dropoff-block">
                    <label><i class="ri-map-pin-user-line"></i> Drop-off Location</label>
                    <input type="text" name="dropoff_loc" placeholder="City or Airport">
                </div>

                <div class="sc-input">
                    <label><i class="ri-calendar-event-line"></i> Pick-up Time</label>
                    <input type="text" name="pickup_datetime" class="datetime-picker" placeholder="Select Date & Time" required>
                </div>
                <div class="sc-input">
                    <label><i class="ri-calendar-check-line"></i> Drop-off Time</label>
                    <input type="text" name="dropoff_datetime" class="datetime-picker" placeholder="Select Date & Time" required>
                </div>
                <div class="sc-input hidden-field" id="age-block">
                    <label><i class="ri-user-settings-line"></i> Driver Age</label>
                    <input type="number" name="driver_age" placeholder="Enter age" min="18" max="99">
                </div>

                <button type="submit" class="btn-search">View Fleet</button>
            </div>

            <div class="console-options">
                <label class="checkbox-item"><input type="checkbox" id="diff-dropoff-cb"> Drop off at different location</label>
                <label class="checkbox-item"><input type="checkbox" id="age-cb" checked> Driver aged 30 - 65?</label>
            </div>
        </form>
    </div>
</div>

<div class="manifesto-sec reveal-up">
    <h2 class="text-gold">Travel in Ultimate Comfort.</h2>
    <p>We provide the finest selection of luxury vehicles across India. Whether you are navigating the busy streets of Delhi or cruising toward a heritage palace in Rajasthan, our cars ensure your journey is safe, smooth, and incredibly comfortable. Choose to drive yourself or book one of our professional chauffeurs.</p>
</div>

<div class="collection-grid">
    <div class="col-card reveal-up">
        <img src="https://images.unsplash.com/photo-1603584173870-7f23fdae1b7a?q=80&w=1000" class="col-img" alt="Luxury SUV">
        <div class="col-content">
            <h3>Premium <i class="text-gold">SUVs</i></h3>
            <p>Mercedes & Range Rover</p>
            <div class="desc">Enjoy top-tier comfort and modern safety features. Perfect for business meetings in the city or comfortable long drives with family and friends.</div>
        </div>
    </div>
    <div class="col-card reveal-up delay-1">
        <img src="https://images.unsplash.com/photo-1566275529824-cca6d008f3da?q=80&w=1000" class="col-img" alt="Vintage Car">
        <div class="col-content">
            <h3>Vintage <i class="text-gold">Classics</i></h3>
            <p>Rolls Royce & Vintage Beauties</p>
            <div class="desc">Make a grand entrance. Our carefully maintained vintage cars are the perfect choice for royal weddings, special events, and grand hotel arrivals.</div>
        </div>
    </div>
    <div class="col-card reveal-up delay-2">
        <img src="https://images.unsplash.com/photo-1558981403-c5f9899a28bc?q=80&w=1000" class="col-img" alt="Mountain Vehicles">
        <div class="col-content">
            <h3>Mountain <i class="text-gold">Explorers</i></h3>
            <p>Tough 4x4s & Premium Bikes</p>
            <div class="desc">Planning a trip to Ladakh or Spiti Valley? Rent our strong, hill-ready SUVs or premium adventure motorcycles designed for rough, beautiful terrains.</div>
        </div>
    </div>
</div>

<div class="split-sec" style="flex-direction: row-reverse;">
    <img src="https://images.unsplash.com/photo-1449965408869-eaa3f722e40d?q=80&w=1000" class="split-img reveal-up" alt="Professional Chauffeur">
    <div class="split-text reveal-up delay-1">
        <h2 class="text-gold">Professional Chauffeurs.</h2>
        <p>Our drivers are highly trained, polite, and know the local roads perfectly. They prioritize your safety and are trained to provide a smooth, stress-free ride.</p>
        <p>Whether you need quiet time to work in the back seat or a friendly guide who knows the best routes, our chauffeurs adapt to exactly what you need.</p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        flatpickr(".datetime-picker", { enableTime: true, dateFormat: "Y-m-d H:i", theme: "dark", minDate: "today" });

        const dropoffCb = document.getElementById('diff-dropoff-cb');
        const dropoffBlock = document.getElementById('dropoff-block');
        const ageCb = document.getElementById('age-cb');
        const ageBlock = document.getElementById('age-block');
        const grid = document.getElementById('car-search-grid');

        function updateGrid() {
            let cols = 4;
            if (dropoffCb.checked) cols++;
            if (!ageCb.checked) cols++;
            grid.style.gridTemplateColumns = `repeat(${cols}, 1fr) auto`;
        }

        dropoffCb.addEventListener('change', function() {
            dropoffBlock.classList.toggle('active', this.checked); updateGrid();
        });

        ageCb.addEventListener('change', function() {
            ageBlock.classList.toggle('active', !this.checked); updateGrid();
        });
    });
</script>

<?php require 'footer.php'; ?>