<?php
// taxis.php
require 'db.php';
require 'header.php';
?>

<style>
    .hero-booking { min-height: 100vh; position: relative; display: flex; align-items: center; justify-content: center; background: linear-gradient(to bottom, rgba(0,0,0,0.7), rgba(0,0,0,0.3)), url('https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?q=80&w=2070') center/cover; background-attachment: fixed; padding-top: 120px; padding-bottom: 60px; }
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

    .sc-grid { display: grid; grid-template-columns: 1.5fr 1.5fr 1fr 1fr auto; gap: 10px; transition: 0.4s; }
    .sc-input { background: rgba(255,255,255,0.03); border-radius: 10px; padding: 15px 20px; display: flex; flex-direction: column; justify-content: center; border: 1px solid transparent; transition: 0.3s; }
    .sc-input:hover { background: rgba(255,255,255,0.06); border-color: var(--gold-dim); }
    .sc-input label { font-size: 0.75rem; text-transform: uppercase; color: var(--gold-primary); font-weight: bold; margin-bottom: 5px; letter-spacing: 1px; display: flex; align-items: center; gap: 5px; }
    .sc-input input { background: transparent; border: none; color: #fff; font-size: 1.1rem; outline: none; width: 100%; font-weight: 600; }
    .sc-input input::placeholder { color: var(--text-muted); font-weight: 400; }
    
    .btn-search { background: var(--gold-primary); color: #000; border: none; border-radius: 10px; padding: 0 40px; font-weight: bold; text-transform: uppercase; font-size: 1.1rem; letter-spacing: 1px; cursor: pointer; transition: 0.3s; height: 100%; min-height: 70px; }
    .btn-search:hover { background: #fff; box-shadow: var(--gold-glow); transform: translateY(-2px); }

    .hidden-field { display: none; }
    .hidden-field.active { display: flex; animation: fadeUp 0.3s ease forwards; }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

    /* Editorial Sections */
    .manifesto-sec { padding: 120px 5vw; max-width: 1400px; margin: 0 auto; text-align: center; }
    .manifesto-sec h2 { font-family: var(--font-display); font-size: 3.5rem; margin-bottom: 30px; line-height: 1.1; }
    .manifesto-sec p { font-size: 1.1rem; color: var(--text-muted); line-height: 1.8; max-width: 900px; margin: 0 auto; }

    .split-sec { display: flex; align-items: center; gap: 80px; padding: 100px 5vw; background: var(--bg-surface); }
    .split-sec:nth-child(even) { flex-direction: row-reverse; background: var(--bg-base); }
    .split-img { flex: 1; height: 500px; border-radius: 16px; object-fit: cover; }
    .split-text { flex: 1; padding: 40px; }
    .split-text h2 { font-family: var(--font-display); font-size: 3.5rem; margin-bottom: 30px; line-height: 1; }
    .split-text p { font-size: 1.1rem; color: var(--text-muted); line-height: 1.8; margin-bottom: 20px; }
</style>

<div class="hero-booking reveal-up">
    <div class="hero-content">
        <div class="module-nav">
            <a href="index.php" class="mod-link"><i class="ri-hotel-bed-fill"></i> Stays</a>
            <a href="flights.php" class="mod-link"><i class="ri-plane-fill"></i> Flights</a>
            <a href="cars.php" class="mod-link"><i class="ri-roadster-fill"></i> Car Rentals</a>
            <a href="taxis.php" class="mod-link active"><i class="ri-taxi-fill"></i> Airport Taxis</a>
            <a href="attractions.php" class="mod-link"><i class="ri-compass-3-fill"></i> Attractions</a>
        </div>

        <h1>Premium Airport <i class="text-gold">Transfers</i>.</h1>
        <p>Smooth and comfortable rides from the airport to your hotel.</p>

        <form action="#" method="GET" class="search-console">
            <div class="trip-types">
                <label><input type="radio" name="taxi_type" value="one_way" checked> One-way</label>
                <label><input type="radio" name="taxi_type" value="return"> Return</label>
            </div>

            <div class="sc-grid" id="taxi-grid">
                <div class="sc-input">
                    <label><i class="ri-map-pin-line"></i> Pick-up Point</label>
                    <input type="text" name="pickup" placeholder="Airport or Hotel" required>
                </div>
                <div class="sc-input">
                    <label><i class="ri-map-pin-user-line"></i> Destination</label>
                    <input type="text" name="destination" placeholder="Hotel or Address" required>
                </div>
                <div class="sc-input">
                    <label><i class="ri-calendar-event-line"></i> Pick-up Time</label>
                    <input type="text" name="pickup_datetime" class="datetime-picker" placeholder="Select Date" required>
                </div>
                <div class="sc-input hidden-field" id="return-block">
                    <label><i class="ri-calendar-check-line"></i> Return Time</label>
                    <input type="text" id="return-input" name="return_datetime" class="datetime-picker" placeholder="Select Date">
                </div>
                <div class="sc-input">
                    <label><i class="ri-group-line"></i> Passengers</label>
                    <input type="number" name="passengers" value="2" min="1" max="15" required>
                </div>

                <button type="submit" class="btn-search">Book Now</button>
            </div>
        </form>
    </div>
</div>

<div class="manifesto-sec reveal-up">
    <h2 class="text-gold">A Relaxing Start to Your Journey.</h2>
    <p>After a long flight, the last thing you want is the hassle of finding transport. Our premium airport transfer service ensures a high-end car is waiting for you the moment you step out. We make moving through India's busy airports and city streets completely stress-free.</p>
</div>

<div class="split-sec reveal-up">
    <img src="https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?q=80&w=1000" class="split-img" alt="Luxury Car Interior">
    <div class="split-text">
        <h2 class="text-gold">Quiet & Comfortable Cabins.</h2>
        <p>Step away from the noise of the city. Our premium fleet, including the Mercedes V-Class and luxury sedans, provides a clean, cool, and quiet space for you to relax.</p>
        <p>Whether you want to catch up on emails, make an important phone call, or just rest before reaching your hotel, our cars offer the perfect environment.</p>
    </div>
</div>

<div class="split-sec reveal-up">
    <img src="https://images.unsplash.com/photo-1511216113906-8f57bb83b73f?q=80&w=1000" class="split-img" alt="Meet and Greet">
    <div class="split-text">
        <h2 class="text-gold">Meet & Greet Service.</h2>
        <p>Our professional chauffeurs will be waiting for you right at the arrivals gate with a personalized name board. They will assist you with your luggage and guide you directly to your waiting car.</p>
        <p>No waiting in taxi lines, no language barriers, and no hidden fees. Just a polite, helpful driver ready to take you to your destination.</p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        flatpickr(".datetime-picker", { enableTime: true, dateFormat: "Y-m-d H:i", theme: "dark", minDate: "today" });

        const radioOneWay = document.querySelector('input[value="one_way"]');
        const radioReturn = document.querySelector('input[value="return"]');
        const returnBlock = document.getElementById('return-block');
        const returnInput = document.getElementById('return-input');
        const grid = document.getElementById('taxi-grid');

        function toggleReturn() {
            if (radioReturn.checked) {
                returnBlock.classList.add('active');
                returnInput.setAttribute('required', 'required');
                grid.style.gridTemplateColumns = '1.5fr 1.5fr 1fr 1fr 0.8fr auto'; 
            } else {
                returnBlock.classList.remove('active');
                returnInput.removeAttribute('required');
                grid.style.gridTemplateColumns = '1.5fr 1.5fr 1fr 0.8fr auto'; 
            }
        }

        radioOneWay.addEventListener('change', toggleReturn);
        radioReturn.addEventListener('change', toggleReturn);
        toggleReturn();
    });
</script>

<?php require 'footer.php'; ?>