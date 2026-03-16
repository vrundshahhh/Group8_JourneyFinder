<?php
// START SESSION
session_start();

// LOGOUT LOGIC
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: lastminute.php");
    exit;
}

// USER DATA
$is_logged_in = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'];
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Traveler';
$user_avatar = isset($_SESSION['user_avatar']) ? $_SESSION['user_avatar'] : 'https://ui-avatars.com/api/?name=User&background=d4af37&color=000';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journey Finder | Flash Sales & Last Minute Deals</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/dark.css">

    <style>
        /* --- THEME CONFIG --- */
        :root {
            --bg-body: #050505;
            --bg-surface: #101010;
            --bg-card: #181818;
            --accent: #d4af37;        /* Gold */
            --accent-hot: #e53935;    /* Urgency Red (adapted to theme) */
            --text-main: #ffffff;
            --text-muted: #999;
            --border: rgba(255, 255, 255, 0.1);
            --font-serif: 'Cormorant Garamond', serif;
            --font-sans: 'Montserrat', sans-serif;
            --radius: 6px;
        }

        /* --- RESET --- */
        * { margin: 0; padding: 0; box-sizing: border-box; outline: none; }
        body { background-color: var(--bg-body); color: var(--text-main); font-family: var(--font-sans); width: 100vw; overflow-x: hidden; }
        a { text-decoration: none; color: inherit; transition: 0.2s; cursor: pointer; }
        button { font-family: var(--font-sans); cursor: pointer; border: none; background: none; }
        ul { list-style: none; }

        /* --- NAV (Compact "Lastminute" Style) --- */
        .lm-nav {
            background: #000; border-bottom: 1px solid var(--border); height: 60px;
            display: flex; align-items: center; justify-content: space-between; padding: 0 2rem;
            position: fixed; top: 0; width: 100%; z-index: 1000;
        }
        .lm-logo { font-family: var(--font-sans); font-weight: 800; font-size: 1.4rem; letter-spacing: -0.5px; color: #fff; }
        .lm-logo span { color: var(--accent); }
        
        .lm-menu { display: flex; gap: 20px; height: 100%; }
        .lm-link { 
            display: flex; align-items: center; gap: 6px; height: 100%; font-size: 0.85rem; font-weight: 600; 
            color: #ccc; text-transform: uppercase; border-bottom: 3px solid transparent; 
        }
        .lm-link:hover, .lm-link.active { color: #fff; border-bottom-color: var(--accent); }
        .lm-link i { color: var(--accent); }

        .lm-user { display: flex; align-items: center; gap: 15px; }
        .lm-login { font-size: 0.85rem; font-weight: 600; color: var(--accent); }

        /* --- HERO & SEARCH (The "Pink Box" reimagined as Gold) --- */
        .hero {
            margin-top: 60px; background: url('https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=2073&auto=format&fit=crop');
            background-size: cover; background-position: center; min-height: 500px;
            display: flex; justify-content: center; align-items: center; padding: 2rem; position: relative;
        }
        .hero::before { content:''; position: absolute; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.5); }

        .search-widget {
            position: relative; z-index: 2; background: var(--bg-surface); border: 1px solid var(--accent);
            border-radius: var(--radius); width: 100%; max-width: 1100px; overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.8);
        }

        .sw-tabs { display: flex; background: #000; border-bottom: 1px solid var(--border); }
        .sw-tab { 
            flex: 1; padding: 15px; text-align: center; font-size: 0.9rem; font-weight: 700; color: #888; 
            cursor: pointer; transition: 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .sw-tab:hover { background: #111; color: #fff; }
        .sw-tab.active { background: var(--bg-surface); color: var(--accent); border-top: 3px solid var(--accent); }

        .sw-body { padding: 25px; }
        .sw-message { color: var(--accent); font-size: 0.85rem; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; gap: 5px; }
        
        .sw-grid { display: grid; grid-template-columns: 1.5fr 1.5fr 1fr 1fr auto; gap: 10px; }
        
        .inp-box {
            background: #222; border: 1px solid #333; border-radius: 4px; padding: 8px 12px;
            display: flex; flex-direction: column; justify-content: center; cursor: pointer; transition: 0.2s;
        }
        .inp-box:hover { border-color: #555; }
        .inp-label { font-size: 0.7rem; color: #888; margin-bottom: 2px; }
        .inp-val { font-size: 0.95rem; font-weight: 600; color: #fff; background: transparent; border: none; width: 100%; }

        .btn-find {
            background: var(--accent); color: #000; font-weight: 800; font-size: 1.1rem; border-radius: 4px;
            padding: 0 30px; text-transform: uppercase; letter-spacing: 1px; transition: 0.2s;
        }
        .btn-find:hover { background: #fff; }

        /* --- FLASH SALES (The "Ends In" Cards) --- */
        .section { max-width: 1200px; margin: 0 auto; padding: 4rem 2rem; }
        .sec-head { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; }
        .sec-title { font-family: var(--font-serif); font-size: 2.5rem; line-height: 1; }
        .sec-sub { color: var(--text-muted); font-size: 0.9rem; margin-top: 5px; }

        .flash-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        
        .flash-card {
            background: var(--bg-card); border-radius: 8px; overflow: hidden; position: relative;
            cursor: pointer; transition: 0.3s; border: 1px solid #222;
        }
        .flash-card:hover { transform: translateY(-5px); border-color: var(--accent); }
        
        .fc-img-wrap { position: relative; height: 200px; }
        .fc-img { width: 100%; height: 100%; object-fit: cover; }
        
        /* The Timer Badge */
        .fc-timer {
            position: absolute; bottom: 10px; left: 10px; background: rgba(0,0,0,0.9); border: 1px solid var(--accent);
            color: var(--accent); padding: 5px 10px; border-radius: 4px; font-size: 0.8rem; font-weight: 700;
            display: flex; align-items: center; gap: 5px;
        }

        .fc-body { padding: 20px; }
        .fc-type { font-size: 0.7rem; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; }
        .fc-title { font-size: 1.2rem; font-weight: 700; margin-bottom: 5px; }
        .fc-details { font-size: 0.85rem; color: #aaa; margin-bottom: 15px; }
        
        .fc-price-row { display: flex; justify-content: space-between; align-items: flex-end; border-top: 1px solid #333; padding-top: 15px; }
        .fc-old { font-size: 0.9rem; text-decoration: line-through; color: #666; }
        .fc-new { font-size: 1.4rem; color: var(--accent); font-weight: 700; }
        .fc-pp { font-size: 0.8rem; color: #888; }

        /* --- TOP SECRET HOTELS --- */
        .secret-banner {
            background: repeating-linear-gradient(45deg, #111, #111 10px, #1a1a1a 10px, #1a1a1a 20px);
            border: 1px solid #333; padding: 3rem; border-radius: 12px; display: flex; align-items: center; gap: 40px; margin-bottom: 4rem;
        }
        .sb-icon { font-size: 4rem; color: var(--accent); opacity: 0.8; }
        .sb-content h3 { font-family: var(--font-serif); font-size: 2rem; margin-bottom: 10px; }
        .sb-content p { color: #aaa; margin-bottom: 20px; max-width: 600px; }
        .btn-outline { border: 1px solid var(--accent); color: var(--accent); padding: 10px 25px; font-weight: 600; border-radius: 4px; transition: 0.3s; }
        .btn-outline:hover { background: var(--accent); color: #000; }

        /* --- FOOTER --- */
        footer { background: #000; border-top: 1px solid #222; padding: 4rem 2rem; margin-top: 4rem; }
        .ft-grid { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(4, 1fr); gap: 2rem; }
        .ft-head { color: #fff; font-size: 0.9rem; font-weight: 700; margin-bottom: 1.5rem; }
        .ft-link { display: block; color: #666; font-size: 0.85rem; margin-bottom: 10px; transition: 0.2s; }
        .ft-link:hover { color: var(--accent); }

        @media (max-width: 900px) {
            .sw-grid { grid-template-columns: 1fr; }
            .flash-grid { grid-template-columns: 1fr; }
            .secret-banner { flex-direction: column; text-align: center; }
            .lm-menu { display: none; }
        }
    </style>
</head>
<body>

    <nav class="lm-nav">
        <div class="lm-logo">Journey<span>Finder</span></div>
        <ul class="lm-menu">
            <li class="lm-link active"><i class="ri-suitcase-2-line"></i> Flight + Hotel</li>
            <li class="lm-link"><i class="ri-plane-line"></i> Flights</li>
            <li class="lm-link"><i class="ri-hotel-bed-line"></i> Hotels</li>
            <li class="lm-link"><i class="ri-car-line"></i> Car Rental</li>
            <li class="lm-link"><i class="ri-flashlight-line"></i> Flash Sales</li>
        </ul>
        <div class="lm-user">
            <?php if ($is_logged_in): ?>
                <div style="display:flex; align-items:center; gap:10px;">
                    <img src="<?php echo $user_avatar; ?>" style="width:30px; height:30px; border-radius:50%; border:1px solid var(--accent);">
                </div>
            <?php else: ?>
                <a href="#" class="lm-login">Sign In / Join</a>
            <?php endif; ?>
        </div>
    </nav>

    <header class="hero">
        <div class="search-widget">
            <div class="sw-tabs">
                <div class="sw-tab active"><i class="ri-suitcase-2-fill"></i> Flight + Hotel</div>
                <div class="sw-tab"><i class="ri-plane-fill"></i> Flights</div>
                <div class="sw-tab"><i class="ri-hotel-fill"></i> Hotels</div>
                <div class="sw-tab"><i class="ri-home-8-fill"></i> Villas</div>
            </div>
            
            <div class="sw-body">
                <div class="sw-message"><i class="ri-price-tag-3-fill"></i> Save up to 40% when you book Flight + Hotel together</div>
                <form action="search_dynamic.php" class="sw-grid">
                    <div class="inp-box">
                        <span class="inp-label">Departure</span>
                        <input type="text" class="inp-val" value="London (LHR)" placeholder="City or Airport">
                    </div>
                    <div class="inp-box">
                        <span class="inp-label">Destination</span>
                        <input type="text" class="inp-val" placeholder="Where to?">
                    </div>
                    <div class="inp-box">
                        <span class="inp-label">Dates</span>
                        <input type="text" class="inp-val" id="dates" placeholder="Depart - Return">
                    </div>
                    <div class="inp-box">
                        <span class="inp-label">Passengers</span>
                        <input type="text" class="inp-val" value="2 Adults, 1 Room">
                    </div>
                    <button type="submit" class="btn-find">Find</button>
                </form>
            </div>
        </div>
    </header>

    <div class="section">
        <div class="sec-head">
            <div>
                <h2 class="sec-title">Flash Sales</h2>
                <p class="sec-sub">Exclusive limited-time offers. Gone in a flash.</p>
            </div>
            <div style="color:var(--accent); font-weight:700; font-family:monospace; font-size:1.2rem;">
                Next drop in: <span id="master-timer">04:22:15</span>
            </div>
        </div>

        <div class="flash-grid">
            <div class="flash-card">
                <div class="fc-img-wrap">
                    <img src="https://images.unsplash.com/photo-1512453979798-5ea904f448fc?q=80&w=1000" class="fc-img">
                    <div class="fc-timer"><i class="ri-timer-flash-line"></i> Ends in 12h 45m</div>
                </div>
                <div class="fc-body">
                    <div class="fc-type">Flight + Hotel • 5 Nights</div>
                    <div class="fc-title">Dubai Luxury Escape</div>
                    <div class="fc-details">Includes 5-star Palm Jumeirah stay + Direct Flights</div>
                    <div class="fc-price-row">
                        <div><span class="fc-old">₹ 1,20,000</span></div>
                        <div style="text-align:right;">
                            <div class="fc-new">₹ 85,999</div>
                            <div class="fc-pp">per person</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flash-card">
                <div class="fc-img-wrap">
                    <img src="https://images.unsplash.com/photo-1537996194471-e657df975ab4?q=80&w=1000" class="fc-img">
                    <div class="fc-timer"><i class="ri-timer-flash-line"></i> Ends in 06h 20m</div>
                </div>
                <div class="fc-body">
                    <div class="fc-type">Flight + Hotel • 7 Nights</div>
                    <div class="fc-title">Bali Beach Retreat</div>
                    <div class="fc-details">Seminyak Private Villa + Breakfast included</div>
                    <div class="fc-price-row">
                        <div><span class="fc-old">₹ 95,000</span></div>
                        <div style="text-align:right;">
                            <div class="fc-new">₹ 68,500</div>
                            <div class="fc-pp">per person</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flash-card">
                <div class="fc-img-wrap">
                    <img src="https://images.unsplash.com/photo-1499793983690-e29da59ef1c2?q=80&w=1000" class="fc-img">
                    <div class="fc-timer"><i class="ri-timer-flash-line"></i> Ends in 02h 10m</div>
                    <div style="position:absolute; top:10px; right:10px; background:#e53935; color:#fff; font-size:0.7rem; padding:2px 8px; border-radius:4px; font-weight:700;">Only 3 Left</div>
                </div>
                <div class="fc-body">
                    <div class="fc-type">City Break • 3 Nights</div>
                    <div class="fc-title">Paris Romantic Weekend</div>
                    <div class="fc-details">Boutique Hotel near Eiffel Tower + Flights</div>
                    <div class="fc-price-row">
                        <div><span class="fc-old">₹ 65,000</span></div>
                        <div style="text-align:right;">
                            <div class="fc-new">₹ 42,900</div>
                            <div class="fc-pp">per person</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="secret-banner">
            <i class="ri-spy-line sb-icon"></i>
            <div class="sb-content">
                <h3>Journey Finder Confidential</h3>
                <p>Book 4 & 5-star hotels for up to 50% less. The catch? You won't know the hotel name until you book. It's our little secret.</p>
                <button class="btn-outline">Reveal Secret Deals</button>
            </div>
        </div>
    </div>

    <footer>
        <div class="ft-grid">
            <div>
                <div class="ft-head">Support</div>
                <a href="#" class="ft-link">Need help?</a>
                <a href="#" class="ft-link">My Bookings</a>
                <a href="#" class="ft-link">Check-in</a>
            </div>
            <div>
                <div class="ft-head">Our Products</div>
                <a href="#" class="ft-link">Flight + Hotel</a>
                <a href="#" class="ft-link">Cheap Flights</a>
                <a href="#" class="ft-link">Hotels</a>
                <a href="#" class="ft-link">Gift Cards</a>
            </div>
            <div>
                <div class="ft-head">About Us</div>
                <a href="#" class="ft-link">Company Info</a>
                <a href="#" class="ft-link">Careers</a>
                <a href="#" class="ft-link">Sustainability</a>
            </div>
            <div>
                <div class="ft-head">Legal</div>
                <a href="#" class="ft-link">T&Cs</a>
                <a href="#" class="ft-link">Privacy</a>
                <a href="#" class="ft-link">Cookies</a>
            </div>
        </div>
        <div style="text-align:center; padding-top:2rem; margin-top:2rem; border-top:1px solid #222; color:#555; font-size:0.8rem;">
            &copy; <?php echo date('Y'); ?> Journey Finder Inc. (Lastminute.com Partner Network)
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        flatpickr("#dates", {
            mode: "range",
            minDate: "today",
            dateFormat: "Y-m-d",
            theme: "dark",
            altInput: true,
            altFormat: "D, M j"
        });

        // Tab Switching Logic
        const tabs = document.querySelectorAll('.sw-tab');
        tabs.forEach(t => {
            t.addEventListener('click', () => {
                document.querySelector('.sw-tab.active').classList.remove('active');
                t.classList.add('active');
                // In a real app, this would switch the form inputs
            });
        });

        // Mock Timer
        setInterval(() => {
            // Logic to decrement timer would go here
        }, 1000);
    </script>
</body>
</html>