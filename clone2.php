<?php
session_start();
$_SESSION['user_name'] = 'Alex';
$user_name = $_SESSION['user_name'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ATLAS | Curated Stays</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;400;500;700&family=Playfair+Display:ital,wght@0,400;0,600;1,400&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <style>
        /* --- DESIGN SYSTEM: "ORGANIC LUXURY" --- */
        :root {
            /* Palette: Warm & Earthy */
            --bg-body: #F9F8F6; /* Soft Off-White */
            --bg-surface: #FFFFFF;
            --text-main: #1C1C1C; /* Soft Charcoal, not harsh black */
            --text-muted: #6E6E6E;
            
            --accent: #9A8C73; /* Taupe/Sand */
            --accent-dark: #5C5242;
            
            --border-light: #E5E5E5;
            
            --font-head: 'Playfair Display', serif;
            --font-body: 'DM Sans', sans-serif;
            
            --container: 1200px;
        }

        /* RESET */
        * { margin: 0; padding: 0; box-sizing: border-box; outline: none; }
        body { background-color: var(--bg-body); color: var(--text-main); font-family: var(--font-body); -webkit-font-smoothing: antialiased; }
        a { text-decoration: none; color: inherit; transition: 0.3s; }
        button { border: none; background: none; cursor: pointer; font-family: var(--font-body); }
        img { display: block; width: 100%; height: auto; }

        /* --- 1. NAVIGATION (Classic Top Bar) --- */
        nav {
            padding: 1.5rem 0;
            background: var(--bg-body);
            position: sticky; top: 0; z-index: 100;
        }
        .nav-inner {
            max-width: var(--container); margin: 0 auto; padding: 0 2rem;
            display: flex; justify-content: space-between; align-items: center;
        }
        
        .logo { font-family: var(--font-head); font-size: 1.8rem; font-weight: 600; letter-spacing: -0.5px; }
        
        .nav-links { display: flex; gap: 2rem; }
        .nav-link { font-size: 0.95rem; font-weight: 500; color: var(--text-muted); }
        .nav-link:hover, .nav-link.active { color: var(--text-main); }
        
        .nav-actions { display: flex; align-items: center; gap: 1.5rem; }
        .btn-account { font-weight: 700; border-bottom: 1px solid var(--text-main); padding-bottom: 2px; }

        /* --- 2. HERO SECTION --- */
        .hero {
            max-width: var(--container); margin: 0 auto; padding: 2rem;
            position: relative;
        }
        .hero-img {
            width: 100%; height: 500px; object-fit: cover; border-radius: 4px;
            filter: brightness(0.9);
        }
        
        /* The "Overlapping" Search Bar */
        .search-wrapper {
            max-width: 900px; margin: -50px auto 4rem auto; position: relative; z-index: 10;
            padding: 0 1rem;
        }
        .search-bar {
            background: var(--bg-surface); padding: 10px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.06);
            display: grid; grid-template-columns: 2fr 1fr 1fr auto;
            border-radius: 4px;
        }
        
        .sb-field {
            padding: 15px 25px; border-right: 1px solid var(--border-light);
            position: relative; transition: 0.2s;
        }
        .sb-field:last-of-type { border-right: none; }
        .sb-field:hover { background: #fafafa; }
        
        .sb-label { display: block; font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; font-weight: 700; }
        .sb-input { 
            width: 100%; border: none; font-size: 1.1rem; font-family: var(--font-head); 
            color: var(--text-main); background: transparent; 
        }
        .sb-input::placeholder { color: #aaa; }

        .btn-search {
            background: var(--text-main); color: #fff; padding: 0 40px; font-weight: 500;
            font-size: 1rem; transition: 0.3s;
        }
        .btn-search:hover { background: var(--accent-dark); }

        /* --- 3. SECTIONS --- */
        .section { max-width: var(--container); margin: 0 auto 6rem auto; padding: 0 2rem; }
        
        .section-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; }
        .sh-text h2 { font-family: var(--font-head); font-size: 2.5rem; margin-bottom: 0.5rem; font-weight: 400; }
        .sh-text p { color: var(--text-muted); font-size: 1.1rem; }
        
        .btn-link { 
            font-family: var(--font-body); font-weight: 700; border-bottom: 1px solid var(--border-light); 
            padding-bottom: 5px; font-size: 0.9rem; 
        }
        .btn-link:hover { border-color: var(--text-main); }

        /* GRID LAYOUT */
        .property-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 40px;
        }

        .prop-card { cursor: pointer; group; }
        .pc-img-wrap { 
            overflow: hidden; margin-bottom: 1.5rem; position: relative; 
            aspect-ratio: 4/3; /* Classic editorial ratio */
        }
        .pc-img { 
            transition: transform 0.6s cubic-bezier(0.2, 1, 0.3, 1); width: 100%; height: 100%; object-fit: cover; 
        }
        .prop-card:hover .pc-img { transform: scale(1.05); }

        .pc-details { display: flex; justify-content: space-between; align-items: flex-start; }
        
        .pc-title { font-family: var(--font-head); font-size: 1.4rem; font-weight: 400; margin-bottom: 5px; line-height: 1.2; }
        .pc-loc { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 10px; }
        .pc-tags { display: flex; gap: 8px; flex-wrap: wrap; }
        .pc-tag { font-size: 0.75rem; border: 1px solid var(--border-light); padding: 4px 8px; color: var(--text-muted); }

        .pc-price { text-align: right; }
        .pc-amt { font-size: 1.3rem; font-weight: 500; display: block; }
        .pc-unit { font-size: 0.8rem; color: var(--text-muted); }

        /* FEATURED / WIDE CARD */
        .featured-card {
            display: grid; grid-template-columns: 1.5fr 1fr; gap: 0;
            background: var(--bg-surface); margin-bottom: 4rem;
        }
        .fc-img { height: 100%; min-height: 400px; object-fit: cover; }
        .fc-content { padding: 4rem; display: flex; flex-direction: column; justify-content: center; }
        .fc-badge { text-transform: uppercase; letter-spacing: 2px; font-size: 0.8rem; color: var(--accent); margin-bottom: 1rem; font-weight: 700; }
        .fc-title { font-family: var(--font-head); font-size: 3rem; line-height: 1.1; margin-bottom: 1.5rem; }
        .fc-desc { color: var(--text-muted); line-height: 1.6; margin-bottom: 2rem; }
        .btn-outline { 
            border: 1px solid var(--text-main); padding: 12px 30px; display: inline-block; 
            width: fit-content; transition: 0.3s; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 1px;
        }
        .btn-outline:hover { background: var(--text-main); color: #fff; }

        /* FOOTER */
        footer { border-top: 1px solid var(--border-light); padding: 4rem 2rem; margin-top: 4rem; }
        .f-inner { max-width: var(--container); margin: 0 auto; display: flex; justify-content: space-between; }
        .f-col h4 { font-family: var(--font-head); font-size: 1.2rem; margin-bottom: 1.5rem; }
        .f-links a { display: block; color: var(--text-muted); margin-bottom: 10px; font-size: 0.9rem; }
        .f-links a:hover { color: var(--text-main); }

        /* RESPONSIVE */
        @media(max-width: 900px) {
            .search-bar { grid-template-columns: 1fr; gap: 0; }
            .sb-field { border-right: none; border-bottom: 1px solid var(--border-light); }
            .hero-img { height: 300px; }
            .featured-card { grid-template-columns: 1fr; }
            .fc-content { padding: 2rem; }
            .f-inner { flex-direction: column; gap: 3rem; }
        }
    </style>
</head>
<body>

    <nav>
        <div class="nav-inner">
            <a href="#" class="logo">ATLAS.</a>
            
            <div class="nav-links">
                <a href="#" class="nav-link active">Stays</a>
                <a href="#" class="nav-link">Destinations</a>
                <a href="#" class="nav-link">The Journal</a>
                <a href="#" class="nav-link">Curated</a>
            </div>

            <div class="nav-actions">
                <button><i class="ri-search-line"></i></button>
                <button class="btn-account">Sign In</button>
            </div>
        </div>
    </nav>

    <header class="hero">
        <img src="https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?q=80&w=2000" class="hero-img" alt="Luxury Hotel">
    </header>

    <div class="search-wrapper">
        <form class="search-bar" onsubmit="event.preventDefault();">
            <div class="sb-field">
                <label class="sb-label">Destination</label>
                <input type="text" class="sb-input" placeholder="Where are you going?">
            </div>
            <div class="sb-field">
                <label class="sb-label">Check In</label>
                <input type="text" class="sb-input date-picker" placeholder="Add Date">
            </div>
            <div class="sb-field">
                <label class="sb-label">Check Out</label>
                <input type="text" class="sb-input date-picker" placeholder="Add Date">
            </div>
            <button class="btn-search">Search</button>
        </form>
    </div>

    <section class="section">
        <div class="featured-card">
            <img src="https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=1200" class="fc-img">
            <div class="fc-content">
                <span class="fc-badge">Editor's Pick</span>
                <h2 class="fc-title">The Alpine <br>Collection</h2>
                <p class="fc-desc">Discover our hand-picked selection of ski chalets and mountain retreats in the Swiss Alps, designed for the modern minimalist.</p>
                <a href="#" class="btn-outline">Explore Collection</a>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="section-header">
            <div class="sh-text">
                <h2>Trending Stays</h2>
                <p>Most sought-after properties this month.</p>
            </div>
            <a href="#" class="btn-link">View All Stays</a>
        </div>

        <div class="property-grid">
            
            <div class="prop-card">
                <div class="pc-img-wrap"><img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=800" class="pc-img"></div>
                <div class="pc-details">
                    <div>
                        <h3 class="pc-title">Villa Lario</h3>
                        <div class="pc-loc">Lake Como, Italy</div>
                        <div class="pc-tags"><span class="pc-tag">Lake View</span><span class="pc-tag">Historic</span></div>
                    </div>
                    <div class="pc-price">
                        <span class="pc-amt">$850</span>
                        <span class="pc-unit">per night</span>
                    </div>
                </div>
            </div>

            <div class="prop-card">
                <div class="pc-img-wrap"><img src="https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800" class="pc-img"></div>
                <div class="pc-details">
                    <div>
                        <h3 class="pc-title">The Aman Tokyo</h3>
                        <div class="pc-loc">Tokyo, Japan</div>
                        <div class="pc-tags"><span class="pc-tag">Urban</span><span class="pc-tag">Spa</span></div>
                    </div>
                    <div class="pc-price">
                        <span class="pc-amt">$1,200</span>
                        <span class="pc-unit">per night</span>
                    </div>
                </div>
            </div>

            <div class="prop-card">
                <div class="pc-img-wrap"><img src="https://images.unsplash.com/photo-1499793983690-e29da59ef1c2?q=80&w=800" class="pc-img"></div>
                <div class="pc-details">
                    <div>
                        <h3 class="pc-title">Amangiri</h3>
                        <div class="pc-loc">Utah, USA</div>
                        <div class="pc-tags"><span class="pc-tag">Desert</span><span class="pc-tag">Architecture</span></div>
                    </div>
                    <div class="pc-price">
                        <span class="pc-amt">$2,400</span>
                        <span class="pc-unit">per night</span>
                    </div>
                </div>
            </div>

            <div class="prop-card">
                <div class="pc-img-wrap"><img src="https://images.unsplash.com/photo-1564013799919-ab600027ffc6?q=80&w=800" class="pc-img"></div>
                <div class="pc-details">
                    <div>
                        <h3 class="pc-title">Six Senses</h3>
                        <div class="pc-loc">Douro Valley, Portugal</div>
                        <div class="pc-tags"><span class="pc-tag">Vineyard</span><span class="pc-tag">Wellness</span></div>
                    </div>
                    <div class="pc-price">
                        <span class="pc-amt">$920</span>
                        <span class="pc-unit">per night</span>
                    </div>
                </div>
            </div>
            
        </div>
    </section>

    <footer>
        <div class="f-inner">
            <div class="f-col">
                <h4>ATLAS.</h4>
                <p style="color:var(--text-muted); max-width:300px;">A curation of the world's most exceptional hotels, villas, and retreats.</p>
            </div>
            <div class="f-col f-links">
                <h4>Company</h4>
                <a href="#">About Atlas</a>
                <a href="#">Careers</a>
                <a href="#">Press</a>
            </div>
            <div class="f-col f-links">
                <h4>Support</h4>
                <a href="#">Contact Us</a>
                <a href="#">FAQ</a>
                <a href="#">Terms & Conditions</a>
            </div>
            <div class="f-col f-links">
                <h4>Social</h4>
                <a href="#">Instagram</a>
                <a href="#">Twitter</a>
                <a href="#">Pinterest</a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        flatpickr(".date-picker", {
            dateFormat: "d M",
            minDate: "today"
        });
    </script>
</body>
</html>