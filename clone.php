<?php
// SESSION & LOGIC
session_start();
if (isset($_GET['logout'])) { session_destroy(); header("Location: flights.php"); exit; }
$is_logged_in = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'];
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Traveler';
$user_avatar = isset($_SESSION['user_avatar']) ? $_SESSION['user_avatar'] : 'https://ui-avatars.com/api/?name=User&background=d4af37&color=000';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journey Finder | Luxury Flights</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/dark.css">

    <style>
        /* --- DESIGN SYSTEM --- */
        :root {
            --bg-body: #050505;
            --bg-surface: #0f0f0f;
            --bg-glass: rgba(20, 20, 20, 0.7);
            --border-glass: rgba(255, 255, 255, 0.08);
            --accent: #d4af37;
            --accent-glow: rgba(212, 175, 55, 0.3);
            --text-main: #ffffff;
            --text-muted: #888888;
            --font-serif: 'Cormorant Garamond', serif;
            --font-sans: 'Montserrat', sans-serif;
            --radius-sm: 4px;
            --radius-lg: 16px;
        }

        /* --- RESET --- */
        * { margin: 0; padding: 0; box-sizing: border-box; outline: none; }
        body { background-color: var(--bg-body); color: var(--text-main); font-family: var(--font-sans); width: 100vw; overflow-x: hidden; }
        a { text-decoration: none; color: inherit; transition: 0.3s; cursor: pointer; }
        button { font-family: var(--font-sans); cursor: pointer; border: none; background: none; }
        ul { list-style: none; }

        /* --- NAVIGATION (Sticky Glass) --- */
        .nav-wrapper {
            position: fixed; top: 0; width: 100%; z-index: 1000;
            background: rgba(5, 5, 5, 0.85); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border-glass);
            padding: 0 4rem; height: 80px; display: flex; align-items: center; justify-content: space-between;
        }
        .nav-brand { font-family: var(--font-serif); font-size: 2rem; font-weight: 700; color: #fff; letter-spacing: 1px; }
        
        .nav-menu { display: flex; gap: 2.5rem; height: 100%; }
        .nav-link { 
            display: flex; align-items: center; gap: 8px; height: 100%; font-size: 0.85rem; font-weight: 500; text-transform: uppercase; letter-spacing: 1px;
            color: var(--text-muted); position: relative;
        }
        .nav-link:hover, .nav-link.active { color: var(--accent); }
        .nav-link.active::after { content:''; position: absolute; bottom: 0; left: 0; width: 100%; height: 2px; background: var(--accent); }

        .nav-actions { display: flex; align-items: center; gap: 1.5rem; }
        .action-icon { color: #fff; font-size: 1.2rem; transition: 0.3s; opacity: 0.7; }
        .action-icon:hover { opacity: 1; color: var(--accent); }
        .btn-outline { border: 1px solid var(--border-glass); padding: 8px 24px; border-radius: 50px; font-size: 0.8rem; color: #fff; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s; }
        .btn-outline:hover { border-color: var(--accent); color: var(--accent); background: rgba(212, 175, 55, 0.05); }

        /* --- HERO SECTION (Cinematic) --- */
        .hero {
            position: relative; height: 85vh; width: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center;
            background: radial-gradient(circle at center, rgba(0,0,0,0.2) 0%, #050505 100%), url('https://images.unsplash.com/photo-1436491865332-7a61a109cc05?q=80&w=2074&auto=format&fit=crop');
            background-size: cover; background-position: center;
        }
        .hero-content { text-align: center; position: relative; z-index: 2; transform: translateY(-40px); }
        .hero-title { font-family: var(--font-serif); font-size: 5rem; line-height: 1; margin-bottom: 1rem; text-shadow: 0 10px 30px rgba(0,0,0,0.8); }
        .hero-title span { color: var(--accent); font-style: italic; }
        .hero-sub { font-size: 1.1rem; letter-spacing: 2px; text-transform: uppercase; opacity: 0.8; }

        /* --- FLOATING SEARCH CONSOLE (Structural Change) --- */
        .console-wrapper {
            position: absolute; bottom: -60px; left: 50%; transform: translateX(-50%); width: 90%; max-width: 1300px; z-index: 10;
        }
        .search-console {
            background: var(--bg-glass); backdrop-filter: blur(25px); border: 1px solid var(--border-glass);
            border-radius: var(--radius-lg); padding: 25px; box-shadow: 0 30px 60px rgba(0,0,0,0.8);
        }
        
        .sc-header { display: flex; justify-content: space-between; margin-bottom: 20px; padding: 0 10px; }
        .sc-options { display: flex; gap: 25px; }
        .radio-item { display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 0.9rem; color: #ccc; transition: 0.3s; }
        .radio-item:hover { color: var(--accent); }
        .radio-item input { accent-color: var(--accent); transform: scale(1.2); }

        .sc-grid { display: grid; grid-template-columns: 2.5fr 2.5fr 2fr 2fr auto; gap: 10px; background: rgba(0,0,0,0.3); padding: 5px; border-radius: 12px; border: 1px solid var(--border-glass); }
        
        .input-block {
            position: relative; background: rgba(255,255,255,0.03); border-radius: 8px; height: 70px; padding: 0 20px;
            display: flex; flex-direction: column; justify-content: center; transition: 0.3s; cursor: pointer;
        }
        .input-block:hover { background: rgba(255,255,255,0.08); }
        .input-block.active { border: 1px solid var(--accent); background: rgba(0,0,0,0.8); }
        
        .lbl { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 5px; display: flex; align-items: center; gap: 5px; }
        .val { font-size: 1rem; color: #fff; font-weight: 600; border: none; background: transparent; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        .btn-search {
            background: var(--accent); color: #050505; border-radius: 8px; font-weight: 700; font-size: 1.2rem;
            padding: 0 40px; transition: 0.3s; height: 100%; display: flex; align-items: center; justify-content: center;
        }
        .btn-search:hover { background: #fff; box-shadow: 0 0 20px var(--accent-glow); }

        .swap-btn {
            position: absolute; right: -19px; top: 50%; transform: translateY(-50%); z-index: 5;
            width: 28px; height: 28px; background: var(--bg-body); border: 1px solid var(--border-glass); border-radius: 50%;
            display: flex; align-items: center; justify-content: center; color: var(--accent); transition: 0.3s;
        }
        .swap-btn:hover { transform: translateY(-50%) rotate(180deg); border-color: var(--accent); }

        /* --- MAIN LAYOUT --- */
        .layout { max-width: 1400px; margin: 0 auto; padding: 8rem 4rem 4rem 4rem; }
        
        .section-header { margin-bottom: 3rem; display: flex; align-items: flex-end; justify-content: space-between; border-bottom: 1px solid var(--border-glass); padding-bottom: 20px; }
        .title-group h2 { font-family: var(--font-serif); font-size: 3rem; line-height: 1; margin-bottom: 10px; }
        .title-group p { color: var(--text-muted); font-size: 1rem; }
        
        /* Explore Grid (Masonry Feel) */
        .explore-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 25px; margin-bottom: 6rem; }
        .ex-card {
            height: 350px; border-radius: var(--radius-lg); overflow: hidden; position: relative; cursor: pointer; group;
            border: 1px solid transparent; transition: all 0.4s ease;
        }
        .ex-card:hover { transform: translateY(-10px); border-color: var(--accent); box-shadow: 0 20px 40px rgba(0,0,0,0.5); }
        .ex-img { width: 100%; height: 100%; object-fit: cover; transition: 0.6s; filter: grayscale(30%); }
        .ex-card:hover .ex-img { transform: scale(1.1); filter: grayscale(0%); }
        .ex-content {
            position: absolute; bottom: 0; left: 0; width: 100%; padding: 30px;
            background: linear-gradient(to top, #000 0%, transparent 100%);
        }
        .ex-title { font-size: 1.5rem; font-family: var(--font-serif); display: flex; align-items: center; gap: 10px; margin-bottom: 5px; }
        .ex-flag { width: 24px; height: 24px; border-radius: 50%; object-fit: cover; border: 1px solid #fff; }
        .ex-sub { font-size: 0.85rem; color: var(--accent); text-transform: uppercase; letter-spacing: 2px; opacity: 0; transform: translateY(10px); transition: 0.3s; }
        .ex-card:hover .ex-sub { opacity: 1; transform: translateY(0); }

        .ex-card.feature { background: linear-gradient(135deg, #1a1a1a 0%, #0a0a0a 100%); border: 1px solid var(--border-glass); display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 20px; }
        .globe-icon { font-size: 4rem; color: var(--accent); margin-bottom: 20px; opacity: 0.8; }

        /* Banner (Sign In) */
        .promo-banner {
            background: linear-gradient(90deg, #101010 0%, #1a1a1a 100%); border: 1px solid var(--border-glass);
            border-radius: 20px; padding: 4rem; display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 6rem; position: relative; overflow: hidden;
        }
        .promo-banner::before { content:''; position: absolute; top:0; left:0; width: 4px; height: 100%; background: var(--accent); }
        .pb-text h3 { font-family: var(--font-serif); font-size: 2.5rem; margin-bottom: 10px; }
        .pb-text p { color: var(--text-muted); font-size: 1.1rem; margin-bottom: 30px; max-width: 500px; }
        .pb-actions button { padding: 12px 30px; font-weight: 600; border-radius: 4px; transition: 0.3s; }
        .btn-gold { background: var(--accent); color: #000; margin-right: 15px; }
        .btn-gold:hover { background: #fff; }
        .btn-glass { border: 1px solid #fff; color: #fff; }
        .btn-glass:hover { background: #fff; color: #000; }
        .pb-icon { font-size: 8rem; color: var(--accent); opacity: 0.1; position: absolute; right: 50px; bottom: -20px; transform: rotate(-10deg); }

        /* USP Grid */
        .usp-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 40px; margin-bottom: 6rem; padding: 30px; background: rgba(255,255,255,0.02); border-radius: 12px; }
        .usp-col { display: flex; gap: 20px; }
        .usp-ico { font-size: 2.5rem; color: var(--accent); background: rgba(212, 175, 55, 0.1); width: 70px; height: 70px; display: flex; align-items: center; justify-content: center; border-radius: 50%; flex-shrink: 0; }
        .usp-det h4 { font-size: 1.1rem; margin-bottom: 5px; font-weight: 600; }
        .usp-det p { font-size: 0.9rem; color: var(--text-muted); line-height: 1.6; }

        /* Top Flights List */
        .list-tabs { display: flex; gap: 10px; margin-bottom: 30px; border-bottom: 1px solid var(--border-glass); padding-bottom: 15px; }
        .lt-item { padding: 8px 20px; border-radius: 50px; font-size: 0.9rem; color: var(--text-muted); cursor: pointer; transition: 0.3s; }
        .lt-item:hover { color: #fff; }
        .lt-item.active { background: var(--accent); color: #000; font-weight: 600; }

        .flight-list-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; }
        .fl-item {
            background: #121212; padding: 15px; border-radius: 12px; display: flex; align-items: center; gap: 15px;
            border: 1px solid transparent; transition: 0.3s; cursor: pointer;
        }
        .fl-item:hover { border-color: var(--accent); background: #1a1a1a; }
        .fl-img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; }
        .fl-info h5 { font-size: 0.95rem; color: #fff; }
        .fl-info span { font-size: 0.8rem; color: var(--text-muted); }

        /* FAQ */
        .faq-wrapper { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .faq-card { background: #121212; border: 1px solid var(--border-glass); border-radius: 8px; overflow: hidden; }
        .faq-head { padding: 20px; display: flex; justify-content: space-between; align-items: center; cursor: pointer; transition: 0.3s; }
        .faq-head:hover { background: #1a1a1a; color: var(--accent); }
        .faq-content { max-height: 0; overflow: hidden; transition: 0.3s; padding: 0 20px; color: var(--text-muted); font-size: 0.9rem; line-height: 1.6; }
        .faq-card.active .faq-content { padding-bottom: 20px; max-height: 200px; }

        /* FOOTER */
        footer { background: #000; border-top: 1px solid var(--border-glass); padding: 5rem 4rem; margin-top: 5rem; }
        .ft-cols { max-width: 1400px; margin: 0 auto; display: grid; grid-template-columns: repeat(5, 1fr); gap: 2rem; }
        .ft-head { font-family: var(--font-serif); font-size: 1.2rem; color: #fff; margin-bottom: 1.5rem; }
        .ft-link { display: block; color: var(--text-muted); margin-bottom: 12px; font-size: 0.9rem; transition: 0.3s; }
        .ft-link:hover { color: var(--accent); padding-left: 5px; }

        @media(max-width: 1024px) {
            .nav-menu { display: none; }
            .hero-title { font-size: 3.5rem; }
            .sc-grid { grid-template-columns: 1fr; }
            .explore-cards, .flight-list-grid { grid-template-columns: 1fr 1fr; }
            .usp-row, .faq-wrapper { grid-template-columns: 1fr; }
            .ft-cols { grid-template-columns: 1fr 1fr; }
            .console-wrapper { position: relative; bottom: auto; margin-top: -50px; }
            .swap-btn { display: none; }
        }
    </style>
</head>
<body>

    <nav class="nav-wrapper">
        <div class="nav-brand">Journey Finder.</div>
        <ul class="nav-menu">
            <li class="nav-link"><i class="ri-hotel-bed-line"></i> Stays</li>
            <li class="nav-link active"><i class="ri-plane-line"></i> Flights</li>
            <li class="nav-link"><i class="ri-roadster-line"></i> Car Rental</li>
            <li class="nav-link"><i class="ri-compass-3-line"></i> Attractions</li>
        </ul>
        <div class="nav-actions">
            <button class="action-icon">INR</button>
            <button class="action-icon"><img src="https://flagcdn.com/w20/in.png" style="width:20px; border-radius:2px;"></button>
            <button class="action-icon"><i class="ri-question-line"></i></button>
            <?php if(!$is_logged_in): ?>
                <button class="btn-outline" style="border-color:#fff;">Sign In</button>
                <button class="btn-outline" style="background:#fff; color:#000; border-color:#fff;">Register</button>
            <?php else: ?>
                <div style="display:flex; align-items:center; gap:10px;">
                    <img src="<?php echo $user_avatar; ?>" style="width:35px; height:35px; border-radius:50%; border:2px solid var(--accent);">
                </div>
            <?php endif; ?>
        </div>
    </nav>

    <header class="hero">
        <div class="hero-content">
            <h1 class="hero-title">Discover the <span>Uncharted</span></h1>
            <p class="hero-sub">Luxury travel, curated for the discerning few.</p>
        </div>

        <div class="console-wrapper">
            <div class="search-console">
                <div class="sc-header">
                    <div class="sc-options">
                        <label class="radio-item"><input type="radio" name="trip" checked> Round-trip</label>
                        <label class="radio-item"><input type="radio" name="trip"> One-way</label>
                        <label class="radio-item"><input type="radio" name="trip"> Multi-city</label>
                    </div>
                    <div class="sc-options">
                        <select style="background:transparent; color:#ccc; border:none; font-family:inherit; cursor:pointer;"><option>Economy</option><option>First Class</option></select>
                        <label class="radio-item"><input type="checkbox"> Direct flights</label>
                    </div>
                </div>

                <form class="sc-grid">
                    <div class="input-block active">
                        <span class="lbl"><i class="ri-flight-takeoff-line"></i> From</span>
                        <input type="text" class="val" value="AMD Sardar Vallabhbhai" readonly>
                        <div class="swap-btn"><i class="ri-arrow-left-right-line"></i></div>
                    </div>
                    <div class="input-block">
                        <span class="lbl"><i class="ri-flight-land-line"></i> To</span>
                        <input type="text" class="val" placeholder="Where to?">
                    </div>
                    <div class="input-block">
                        <span class="lbl"><i class="ri-calendar-line"></i> Dates</span>
                        <input type="text" class="val" id="date-picker" placeholder="Depart - Return">
                    </div>
                    <div class="input-block">
                        <span class="lbl"><i class="ri-user-line"></i> Guests</span>
                        <input type="text" class="val" value="1 Adult, Economy">
                    </div>
                    <button type="submit" class="btn-search">Explore</button>
                </form>
            </div>
        </div>
    </header>

    <div class="layout">
        
        <div class="section-header">
            <div class="title-group">
                <h2>Explore by Country</h2>
                <p>Trending destinations just a flight away.</p>
            </div>
            <a href="#" style="color:var(--accent); text-transform:uppercase; letter-spacing:1px; font-size:0.8rem;">View All <i class="ri-arrow-right-line"></i></a>
        </div>
        
        <div class="explore-cards">
            <div class="ex-card">
                <img src="https://images.unsplash.com/photo-1524492412937-b28074a5d7da?q=80&w=1000" class="ex-img">
                <div class="ex-content">
                    <div class="ex-title"><img src="https://flagcdn.com/w20/in.png" class="ex-flag"> India</div>
                    <div class="ex-sub">Heritage & Culture</div>
                </div>
            </div>
            <div class="ex-card">
                <img src="https://images.unsplash.com/photo-1506973035872-a4ec16b8e8d9?q=80&w=1000" class="ex-img">
                <div class="ex-content">
                    <div class="ex-title"><img src="https://flagcdn.com/w20/au.png" class="ex-flag"> Australia</div>
                    <div class="ex-sub">Outback & Ocean</div>
                </div>
            </div>
            <div class="ex-card">
                <img src="https://images.unsplash.com/photo-1512453979798-5ea904f448fc?q=80&w=1000" class="ex-img">
                <div class="ex-content">
                    <div class="ex-title"><img src="https://flagcdn.com/w20/ae.png" class="ex-flag"> UAE</div>
                    <div class="ex-sub">Luxury & Dunes</div>
                </div>
            </div>
            <div class="ex-card feature">
                <i class="ri-earth-line globe-icon"></i>
                <div class="ex-title" style="justify-content:center;">Anywhere</div>
                <p style="color:var(--text-muted); font-size:0.9rem;">Let us inspire your next journey.</p>
            </div>
        </div>

        <div class="section-header"><div class="title-group"><h2>Your Account</h2></div></div>
        <div class="promo-banner">
            <div class="pb-text">
                <h3>Unlock Exclusive Rates</h3>
                <p>Sign in to access Member Prices, manage your trips, and enjoy a seamless booking experience.</p>
                <div class="pb-actions">
                    <button class="btn-gold">Sign In</button>
                    <button class="btn-glass">Create Account</button>
                </div>
            </div>
            <i class="ri-vip-diamond-line pb-icon"></i>
        </div>

        <div class="usp-row">
            <div class="usp-col">
                <div class="usp-ico"><i class="ri-search-2-line"></i></div>
                <div class="usp-det"><h4>Curated Selection</h4><p>We filter the noise to bring you only the finest flights and carriers.</p></div>
            </div>
            <div class="usp-col">
                <div class="usp-ico"><i class="ri-shield-check-line"></i></div>
                <div class="usp-det"><h4>Transparent Pricing</h4><p>What you see is what you pay. No hidden fees, ever.</p></div>
            </div>
            <div class="usp-col">
                <div class="usp-ico"><i class="ri-calendar-check-line"></i></div>
                <div class="usp-det"><h4>Premium Flexibility</h4><p>Change your plans with ease using our flexible ticket options.</p></div>
            </div>
        </div>

        <div class="section-header">
            <div class="title-group">
                <h2>Departing from India</h2>
                <p>Top routes selected for you.</p>
            </div>
        </div>
        
        <div class="list-tabs">
            <div class="lt-item active">Popular Routes</div>
            <div class="lt-item">Cities</div>
            <div class="lt-item">Countries</div>
            <div class="lt-item">Regions</div>
        </div>

        <div class="flight-list-grid">
            <div class="fl-item">
                <img src="https://images.unsplash.com/photo-1513635269975-59663e0ac1ad?q=80&w=200" class="fl-img">
                <div class="fl-info"><h5>Ahmedabad <i class="ri-arrow-right-line"></i> London</h5><span>Direct • 9h 30m</span></div>
            </div>
            <div class="fl-item">
                <img src="https://images.unsplash.com/photo-1512453979798-5ea904f448fc?q=80&w=200" class="fl-img">
                <div class="fl-info"><h5>Ahmedabad <i class="ri-arrow-right-line"></i> Dubai</h5><span>Direct • 3h 15m</span></div>
            </div>
            <div class="fl-item">
                <img src="https://images.unsplash.com/photo-1542401886-65d6c61db217?q=80&w=200" class="fl-img">
                <div class="fl-info"><h5>Ahmedabad <i class="ri-arrow-right-line"></i> Bangkok</h5><span>1 Stop • 6h 45m</span></div>
            </div>
            <div class="fl-item">
                <img src="https://images.unsplash.com/photo-1502602898657-3e91760cbb34?q=80&w=200" class="fl-img">
                <div class="fl-info"><h5>Ahmedabad <i class="ri-arrow-right-line"></i> Paris</h5><span>1 Stop • 11h 20m</span></div>
            </div>
            <div class="fl-item">
                <img src="https://images.unsplash.com/photo-1534351590666-13e3e96b5017?q=80&w=200" class="fl-img">
                <div class="fl-info"><h5>Ahmedabad <i class="ri-arrow-right-line"></i> Amsterdam</h5><span>1 Stop • 12h 00m</span></div>
            </div>
            <div class="fl-item">
                <img src="https://images.unsplash.com/photo-1496442226666-8d4a0e62e6e9?q=80&w=200" class="fl-img">
                <div class="fl-info"><h5>Ahmedabad <i class="ri-arrow-right-line"></i> New York</h5><span>1 Stop • 18h 40m</span></div>
            </div>
        </div>

        <div class="section-header" style="margin-top:6rem;"><div class="title-group"><h2>Frequently Asked Questions</h2></div></div>
        <div class="faq-wrapper">
            <div>
                <div class="faq-card" onclick="this.classList.toggle('active')">
                    <div class="faq-head">How do I find the best fares? <i class="ri-add-line"></i></div>
                    <div class="faq-content">Our algorithms scan thousands of routes to ensure you get the best price. Use the flexible date search for more options.</div>
                </div>
                <div class="faq-card" onclick="this.classList.toggle('active')" style="margin-top:15px;">
                    <div class="faq-head">Are taxes included in the price? <i class="ri-add-line"></i></div>
                    <div class="faq-content">Yes, Journey Finder prides itself on transparent pricing. The price you see includes all taxes and fees.</div>
                </div>
            </div>
            <div>
                <div class="faq-card" onclick="this.classList.toggle('active')">
                    <div class="faq-head">Can I cancel my booking? <i class="ri-add-line"></i></div>
                    <div class="faq-content">Cancellation policies vary by airline, but we offer a filter for fully refundable tickets to give you peace of mind.</div>
                </div>
                <div class="faq-card" onclick="this.classList.toggle('active')" style="margin-top:15px;">
                    <div class="faq-head">Do you offer 24/7 support? <i class="ri-add-line"></i></div>
                    <div class="faq-content">Absolutely. Our concierge team is available round the clock to assist with any changes to your itinerary.</div>
                </div>
            </div>
        </div>

    </div>

    <footer>
        <div class="ft-cols">
            <div>
                <div class="ft-head">Support</div>
                <a href="#" class="ft-link">Manage Booking</a>
                <a href="#" class="ft-link">Concierge</a>
                <a href="#" class="ft-link">Safety</a>
            </div>
            <div>
                <div class="ft-head">Discover</div>
                <a href="#" class="ft-link">Loyalty Program</a>
                <a href="#" class="ft-link">Private Jets</a>
                <a href="#" class="ft-link">Destinations</a>
            </div>
            <div>
                <div class="ft-head">Legal</div>
                <a href="#" class="ft-link">Privacy Policy</a>
                <a href="#" class="ft-link">Terms of Service</a>
            </div>
            <div>
                <div class="ft-head">Partners</div>
                <a href="#" class="ft-link">Affiliate Program</a>
                <a href="#" class="ft-link">Airline Portal</a>
            </div>
            <div>
                <div class="ft-head">Journey Finder</div>
                <p style="color:#666; font-size:0.85rem; line-height:1.6;">Curating the world's most exquisite travel experiences for the modern explorer.</p>
                <div style="margin-top:15px; display:flex; gap:10px; color:var(--accent);">
                    <i class="ri-instagram-line"></i> <i class="ri-twitter-x-line"></i> <i class="ri-linkedin-fill"></i>
                </div>
            </div>
        </div>
        <div style="text-align:center; margin-top:4rem; color:#444; font-size:0.8rem; padding-top:2rem; border-top:1px solid #111;">
            &copy; <?php echo date('Y'); ?> Journey Finder Inc. All rights reserved.
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        flatpickr("#date-picker", {
            mode: "range",
            minDate: "today",
            dateFormat: "Y-m-d",
            theme: "dark",
            altInput: true,
            altFormat: "D, M j"
        });
    </script>
</body>
</html>