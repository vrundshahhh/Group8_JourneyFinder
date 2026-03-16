<?php
// flights.php
require 'db.php';
require 'header.php';
?>

<style>
    .hero-booking { min-height: 100vh; position: relative; display: flex; align-items: center; justify-content: center; background: linear-gradient(to bottom, rgba(0,0,0,0.7), rgba(0,0,0,0.3)), url('https://images.unsplash.com/photo-1540339832862-474599807371?q=80&w=2074') center/cover; background-attachment: fixed; padding-top: 120px; padding-bottom: 60px; }
    .hero-content { width: 100%; max-width: 1400px; padding: 0 5vw; z-index: 10; }
    .hero-content h1 { font-family: var(--font-display); font-size: 5.5rem; color: #fff; margin-bottom: 10px; line-height: 1.1; }
    .hero-content p { font-size: 1.2rem; color: #ddd; margin-bottom: 40px; text-transform: uppercase; letter-spacing: 2px; }
    
    .module-nav { display: flex; gap: 15px; margin-bottom: 30px; flex-wrap: wrap; }
    .mod-link { padding: 12px 25px; border-radius: 50px; border: 1px solid var(--border-subtle); color: #fff; text-transform: uppercase; font-size: 0.85rem; font-weight: bold; letter-spacing: 1px; display: flex; align-items: center; gap: 8px; transition: 0.3s; background: rgba(0,0,0,0.5); }
    .mod-link.active { background: var(--gold-primary); color: #000; border-color: var(--gold-primary); }
    .mod-link:hover:not(.active) { background: #fff; color: #000; }

    .search-console { background: rgba(10,10,10,0.85); backdrop-filter: blur(25px); border: 1px solid var(--border-subtle); padding: 25px; border-radius: 16px; box-shadow: 0 30px 60px rgba(0,0,0,0.5); }
    .trip-types { display: flex; gap: 20px; margin-bottom: 20px; border-bottom: 1px solid var(--border-subtle); padding-bottom: 15px; }
    .trip-types label { color: var(--text-light); font-size: 0.9rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; display: flex; align-items: center; gap: 8px; cursor: pointer; }
    .trip-types input { accent-color: var(--gold-primary); transform: scale(1.2); }
    
    .sc-grid { display: grid; grid-template-columns: 1fr 1fr 1.5fr 1fr auto; gap: 10px; transition: 0.4s; }
    .sc-input { background: rgba(255,255,255,0.03); border-radius: 10px; padding: 15px 20px; display: flex; flex-direction: column; justify-content: center; border: 1px solid transparent; transition: 0.3s; position: relative; }
    .sc-input:hover { background: rgba(255,255,255,0.06); border-color: var(--gold-dim); }
    .sc-input label { font-size: 0.75rem; text-transform: uppercase; color: var(--gold-primary); font-weight: bold; margin-bottom: 5px; letter-spacing: 1px; display: flex; align-items: center; gap: 5px; }
    .sc-input input, .sc-input select { background: transparent; border: none; color: #fff; font-size: 1.1rem; outline: none; width: 100%; font-weight: 600; appearance: none; }
    .sc-input input::placeholder { color: var(--text-muted); font-weight: 400; }
    
    .btn-search { background: var(--gold-primary); color: #000; border: none; border-radius: 10px; padding: 0 40px; font-weight: bold; text-transform: uppercase; font-size: 1.1rem; letter-spacing: 1px; cursor: pointer; transition: 0.3s; height: 100%; min-height: 70px; }
    .btn-search:hover { background: #fff; box-shadow: var(--gold-glow); transform: translateY(-2px); }

    .multi-city-container { margin-top: 10px; display: none; }
    .btn-add-leg { background: transparent; border: 1px dashed var(--gold-primary); color: var(--gold-primary); padding: 10px 20px; border-radius: 8px; margin-top: 10px; cursor: pointer; text-transform: uppercase; font-size: 0.8rem; font-weight: bold; letter-spacing: 1px; transition: 0.3s; }
    .btn-add-leg:hover { background: rgba(212,175,55,0.1); }

    /* Editorial CSS */
    .manifesto-sec { padding: 120px 5vw; max-width: 1400px; margin: 0 auto; text-align: center; }
    .manifesto-sec h2 { font-family: var(--font-display); font-size: 3.5rem; margin-bottom: 30px; line-height: 1.1; }
    .manifesto-sec p { font-size: 1.1rem; color: var(--text-muted); line-height: 1.8; max-width: 900px; margin: 0 auto; }
    
    .fleet-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 40px; padding: 0 5vw 120px 5vw; max-width: 1600px; margin: 0 auto; }
    .fleet-card { background: transparent; }
    .fleet-card img { width: 100%; height: 400px; object-fit: cover; border-radius: 16px; margin-bottom: 25px; transition: 0.6s; }
    .fleet-card:hover img { transform: translateY(-10px); box-shadow: 0 15px 30px rgba(0,0,0,0.5); }
    .fleet-card h3 { font-family: var(--font-display); font-size: 2.2rem; margin-bottom: 15px; color: #fff; }
    .fleet-card p { color: var(--text-muted); line-height: 1.7; font-size: 0.95rem; }

    .split-sec { display: flex; align-items: center; gap: 80px; padding: 120px 5vw; background: var(--bg-surface); }
    .split-img { flex: 1; height: 500px; border-radius: 16px; object-fit: cover; }
    .split-text { flex: 1; }
    .split-text h2 { font-family: var(--font-display); font-size: 3.5rem; margin-bottom: 30px; line-height: 1.1; }
    .split-text p { font-size: 1.1rem; color: var(--text-muted); line-height: 1.8; margin-bottom: 20px; }
</style>

<div class="hero-booking reveal-up">
    <div class="hero-content">
        <div class="module-nav">
            <a href="index.php" class="mod-link"><i class="ri-hotel-bed-fill"></i> Stays</a>
            <a href="flights.php" class="mod-link active"><i class="ri-plane-fill"></i> Flights</a>
            <a href="cars.php" class="mod-link"><i class="ri-roadster-fill"></i> Car Rentals</a>
            <a href="taxis.php" class="mod-link"><i class="ri-taxi-fill"></i> Airport Taxis</a>
            <a href="attractions.php" class="mod-link"><i class="ri-compass-3-fill"></i> Attractions</a>
        </div>

        <h1>Private Jets & <i class="text-gold">Charters</i>.</h1>
        <p>Book secure, comfortable private flights across India.</p>

        <form action="flight_results.php" method="GET" class="search-console">
            <div class="trip-types">
                <label><input type="radio" name="trip_type" value="round_trip" checked> Round Trip</label>
                <label><input type="radio" name="trip_type" value="one_way"> One Way</label>
                <label><input type="radio" name="trip_type" value="multi_city"> Multi-City</label>
            </div>

            <div class="sc-grid" id="flight-grid">
                <div class="sc-input">
                    <label><i class="ri-flight-takeoff-line"></i> Leaving From</label>
                    <input type="text" name="origin[]" placeholder="City or Airport" required>
                </div>
                <div class="sc-input">
                    <label><i class="ri-flight-land-line"></i> Going To</label>
                    <input type="text" name="destination[]" placeholder="City or Airport" required>
                </div>
                <div class="sc-input">
                    <label><i class="ri-calendar-line"></i> Travel Dates</label>
                    <input type="text" id="flight-dates" name="dates[]" placeholder="Departure - Return" required>
                </div>
                <div class="sc-input">
                    <label><i class="ri-user-star-line"></i> Cabin & Guests</label>
                    <input type="text" value="1 Adult, First Class" readonly style="cursor:pointer;">
                </div>
                <button type="submit" class="btn-search">Search</button>
            </div>

            <div class="multi-city-container" id="multi-city-wrapper">
                <button type="button" class="btn-add-leg" id="add-leg-btn">+ Add Flight Leg</button>
            </div>
        </form>
    </div>
</div>

<div class="manifesto-sec reveal-up">
    <h2 class="text-gold">Redefining Luxury Travel.</h2>
    <p>Journey Finder offers a seamless flying experience across India. Skip the crowded airport terminals and long security lines. We provide direct access to private terminals, ensuring your journey is completely private, fast, and exceptionally comfortable from takeoff to landing.</p>
</div>

<div class="fleet-grid">
    <div class="fleet-card reveal-up">
        <img src="https://images.unsplash.com/photo-1596328325603-909249e75529?q=80&w=1000" alt="Light Jet">
        <h3>Light & Mid-Size <i class="text-gold">Jets</i></h3>
        <p>Perfect for quick business trips or weekend getaways. Fly effortlessly between major cities like Mumbai, Delhi, and Bangalore with ultimate privacy and speed.</p>
    </div>
    <div class="fleet-card reveal-up delay-1">
        <img src="https://images.unsplash.com/photo-1540962351504-03099e0a754b?q=80&w=1000" alt="Heavy Jet">
        <h3>Premium Long-Haul <i class="text-gold">Cabins</i></h3>
        <p>For longer journeys or larger groups, our heavy jets offer spacious cabins, fully flat beds, and personalized in-flight dining prepared by top chefs.</p>
    </div>
    <div class="fleet-card reveal-up delay-2">
        <img src="https://images.unsplash.com/photo-1516086884144-83b32066f103?q=80&w=1000" alt="Helicopter">
        <h3>Private <i class="text-gold">Helicopters</i></h3>
        <p>Avoid the traffic completely. We offer direct helicopter transfers to remote mountain lodges in the Himalayas or private helipads at luxury heritage hotels in Rajasthan.</p>
    </div>
</div>

<div class="split-sec">
    <img src="https://images.unsplash.com/photo-1605330365851-4e4ff4507d39?q=80&w=1000" class="split-img reveal-up" alt="VIP Airport Service">
    <div class="split-text reveal-up delay-1">
        <h2 class="text-gold">VIP Airport Assistance.</h2>
        <p>True luxury starts before you even board the plane. Our ground staff handles everything—from your luggage to your boarding process. We ensure your car drives right up to the aircraft steps whenever permitted.</p>
        <p>No waiting, no crowds. Just a smooth, hassle-free transition from your home directly into the sky.</p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const fp = flatpickr("#flight-dates", { mode: "range", minDate: "today", dateFormat: "Y-m-d", theme: "dark" });
        const tripRadios = document.querySelectorAll('input[name="trip_type"]');
        const flightDates = document.getElementById('flight-dates');
        const multiCityWrapper = document.getElementById('multi-city-wrapper');
        
        tripRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.added-leg').forEach(el => el.remove());
                if (this.value === 'round_trip') {
                    fp.set('mode', 'range'); flightDates.placeholder = "Departure - Return"; multiCityWrapper.style.display = 'none';
                } else if (this.value === 'one_way') {
                    fp.set('mode', 'single'); flightDates.placeholder = "Departure Date"; multiCityWrapper.style.display = 'none';
                } else if (this.value === 'multi_city') {
                    fp.set('mode', 'single'); flightDates.placeholder = "Flight 1 Date"; multiCityWrapper.style.display = 'block';
                }
            });
        });

        document.getElementById('add-leg-btn').addEventListener('click', function() {
            const newLeg = document.createElement('div');
            newLeg.className = 'sc-grid added-leg';
            newLeg.style.marginTop = '10px';
            newLeg.innerHTML = `
                <div class="sc-input"><label><i class="ri-flight-takeoff-line"></i> Leaving From</label><input type="text" name="origin[]" placeholder="City or Airport"></div>
                <div class="sc-input"><label><i class="ri-flight-land-line"></i> Going To</label><input type="text" name="destination[]" placeholder="City or Airport"></div>
                <div class="sc-input"><label><i class="ri-calendar-line"></i> Travel Date</label><input type="text" class="mc-date" name="dates[]" placeholder="Departure Date"></div>
                <div style="grid-column: span 2; display: flex; align-items: center; justify-content: center;">
                    <button type="button" class="btn-remove-leg" style="background:none; border:none; color:#ff4d4d; font-size:1.5rem; cursor:pointer;"><i class="ri-close-circle-fill"></i></button>
                </div>
            `;
            this.before(newLeg);
            flatpickr(newLeg.querySelector('.mc-date'), { mode: "single", minDate: "today", theme: "dark" });
            newLeg.querySelector('.btn-remove-leg').addEventListener('click', () => newLeg.remove());
        });
    });
</script>

<?php require 'footer.php'; ?>