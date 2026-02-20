<?php
session_start();
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - HustleHood</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;900&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #e74c3c;
            --accent: #f39c12;
            --success: #27ae60;
        }
        
        body {
            font-family: 'Roboto', sans-serif;
            overflow-x: hidden;
        }
        
        .navbar-brand {
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
            font-size: 1.8rem;
            color: var(--primary) !important;
        }
        
        .navbar-brand span {
            color: var(--secondary);
        }
        
        .hero-section {
            background: linear-gradient(rgba(44, 62, 80, 0.9), rgba(44, 62, 80, 0.9)), url('https://images.unsplash.com/photo-1441986300917-64674bd600d8?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            height: 60vh;
            color: white;
            display: flex;
            align-items: center;
            position: relative;
        }
        
        .hero-content {
            z-index: 2;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 900;
            text-transform: uppercase;
            margin-bottom: 1.5rem;
            line-height: 1.1;
        }
        
        .section-title {
            font-size: 2.5rem;
            margin-bottom: 3rem;
            text-align: center;
            position: relative;
            padding-bottom: 15px;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background-color: var(--secondary);
        }
        
        .section-title.text-start:after {
            left: 0;
            transform: none;
        }
        
        .about-content {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #555;
        }
        
        .value-card {
            text-align: center;
            padding: 2rem 1rem;
            border-radius: 10px;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-top: 4px solid var(--secondary);
        }
        
        .value-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .value-icon {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            color: var(--secondary);
        }
        
        .team-member {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .team-img {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 1.5rem;
            border: 5px solid var(--primary);
        }
        
        .stats-section {
            background: linear-gradient(135deg, var(--primary) 0%, #34495e 100%);
            color: white;
            padding: 80px 0;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 900;
            color: var(--accent);
            margin-bottom: 0.5rem;
        }
        
        .btn-hustle {
            background-color: var(--secondary);
            color: white;
            padding: 12px 30px;
            border-radius: 5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn-hustle:hover {
            background-color: var(--accent);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        /* Journey Section Styles */
        .journey-section {
            background: white;
            padding: 80px 0;
        }
        
        .journey-title {
            font-size: 3rem;
            font-weight: 900;
            text-align: center;
            margin-bottom: 1rem;
            color: var(--primary);
        }
        
        .journey-subtitle {
            text-align: center;
            font-size: 1.2rem;
            color: #6c757d;
            margin-bottom: 4rem;
        }
        
        .timeline {
            position: relative;
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 0;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 4px;
            height: 100%;
            background: linear-gradient(to bottom, var(--secondary), var(--accent));
            border-radius: 2px;
        }
        
        .timeline-item {
            padding: 2rem 0;
            position: relative;
            width: 50%;
        }
        
        .timeline-item:nth-child(odd) {
            left: 0;
            padding-right: 4rem;
        }
        
        .timeline-item:nth-child(even) {
            left: 50%;
            padding-left: 4rem;
        }
        
        .timeline-content {
            background: white;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            position: relative;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 4px solid var(--secondary);
        }
        
        .timeline-content:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
        }
        
        .timeline-content::before {
            content: '';
            position: absolute;
            top: 50%;
            width: 20px;
            height: 20px;
            background: var(--secondary);
            border: 4px solid white;
            border-radius: 50%;
            box-shadow: 0 0 0 3px var(--secondary);
        }
        
        .timeline-item:nth-child(odd) .timeline-content::before {
            right: -52px;
            transform: translateY(-50%);
        }
        
        .timeline-item:nth-child(even) .timeline-content::before {
            left: -52px;
            transform: translateY(-50%);
        }
        
        .timeline-year {
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: 700;
            font-size: 1.1rem;
            display: inline-block;
            margin-bottom: 1rem;
        }
        
        .timeline-content h4 {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 1rem;
            font-size: 1.4rem;
        }
        
        .timeline-content p {
            color: #6c757d;
            line-height: 1.6;
            margin: 0;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .journey-title {
                font-size: 2.5rem;
            }
            
            .timeline::before {
                left: 30px;
            }
            
            .timeline-item {
                width: 100%;
                padding-left: 70px;
                padding-right: 0;
            }
            
            .timeline-item:nth-child(even) {
                left: 0;
                padding-left: 70px;
            }
            
            .timeline-content::before {
                left: -42px !important;
                right: auto !important;
            }
        }
        
        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .timeline-item {
            animation: fadeInUp 0.6s ease forwards;
        }
        
        .timeline-item:nth-child(1) { animation-delay: 0.1s; }
        .timeline-item:nth-child(2) { animation-delay: 0.3s; }
        .timeline-item:nth-child(3) { animation-delay: 0.5s; }
        .timeline-item:nth-child(4) { animation-delay: 0.7s; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">Hustle<span>Hood</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Products
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                            <li><a class="dropdown-item" href="products.php?category=Hoodies">Hoodies</a></li>
                            <li><a class="dropdown-item" href="products.php?category=Sweatshirts">Sweatshirts</a></li>
                            <li><a class="dropdown-item" href="products.php?category=T-Shirts">T-Shirts</a></li>
                            <li><a class="dropdown-item" href="products.php?category=Panjabi">Panjabi</a></li>
                            <li><a class="dropdown-item" href="products.php?category=Pants">Pants</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="products.php">All Products</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="carts/cart.php">
                                Cart <span class="badge bg-secondary"><?php echo getCartCount(); ?></span>
                        </a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user me-1"></i> 
                            <?php 
                            $user = getCurrentUser();
                            echo htmlspecialchars($user['username']); 
                            if (isAdmin()) {
                                echo ' <span class="badge bg-danger">Admin</span>';
                            }
                            ?>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="userDropdown">
                            <?php if (isAdmin()): ?>
                            <li><a class="dropdown-item" href="admin.php"><i class="fas fa-cog me-2"></i>Admin Dashboard</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-circle me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo isAdmin() ? 'orders.php' : 'user_orders.php'; ?>">
                                <i class="fas fa-shopping-bag me-2"></i>
                                      <?php echo isAdmin() ? 'Order Management' : 'My Orders'; ?>
                               </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <li class="nav-item ms-lg-3">
                        <button class="btn btn-outline-dark me-2" data-bs-toggle="modal" data-bs-target="#authModal">Login</button>
                    </li>
                    <li class="nav-item">
                        <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#authModal">Register</button>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <div class="hero-content">
                        <h1 class="hero-title">Our Story</h1>
                        <p class="lead mb-4">Born from the streets, built for the grind. Discover the journey behind HustleHood.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Story Section -->
    <section class="py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <img src="https://images.unsplash.com/photo-1560472354-b33ff0c44a43?ixlib=rb-4.0.3&auto=format&fit=crop&w=1350&q=80" class="img-fluid rounded shadow" alt="Our Story">
                </div>
                <div class="col-lg-6">
                    <h2 class="section-title text-start">Who We Are</h2>
                    <div class="about-content">
                        <p>HustleHood was founded in 2025 with a simple mission: to create premium streetwear that reflects the ambition and determination of today's hustlers. We believe that what you wear should empower you to conquer your goals.</p>
                        <p>Our journey began in a small garage with nothing but a sewing machine and a big dream. Today, we've grown into a community of like-minded individuals who value quality, authenticity, and the relentless pursuit of excellence.</p>
                        <p>Every piece in our collection is designed with attention to detail, quality materials, and the urban lifestyle in mind. From the boardroom to the streets, HustleHood has you covered.</p>
                    </div>
                    <a href="products.php" class="btn btn-hustle mt-4">Explore Our Collection</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-number">200+</div>
                    <p>Happy Customers</p>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-number">100+</div>
                    <p>Products</p>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-number">20+</div>
                    <p>Cities Nationwide</p>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-number">2025</div>
                    <p>Established</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Values -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">Our Values</h2>
            <div class="row">
                <div class="col-lg-4">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-medal"></i>
                        </div>
                        <h4>Quality First</h4>
                        <p>We never compromise on quality. Every stitch, every fabric, every detail is carefully selected to ensure premium craftsmanship.</p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-recycle"></i>
                        </div>
                        <h4>Sustainability</h4>
                        <p>We're committed to ethical production and sustainable practices. Our packaging is 100% recyclable and we use eco-friendly materials.</p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4>Community</h4>
                        <p>HustleHood is more than a brand - it's a community. We support local artists and collaborate with urban creators worldwide.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Journey -->
    <section class="journey-section">
        <div class="container">
            <h2 class="journey-title">Our Journey</h2>
            <p class="journey-subtitle">From humble beginnings to becoming a streetwear sensation</p>
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-content">
                        <div class="timeline-year">2025</div>
                        <h4>The Beginning</h4>
                        <p>HustleHood was born with a vision to redefine streetwear. Our first collection featured unique designs that quickly gained attention in the fashion community.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-content">
                        <div class="timeline-year">Future</div>
                        <h4>Rapid Growth</h4>
                        <p>We will expand our product line and built a strong online presence.Our initial target is to grow our community to 5,000+ members and for that we started getting featured in fashion blogs and magazines.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-content">
                        <div class="timeline-year">Future</div>
                        <h4>Going Global</h4>
                        <p>We will launch international shipping globally.Collaborate with emerging artists and designers to create limited edition collections.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-content">
                        <div class="timeline-year">Future</div>
                        <h4>Innovation & Sustainability</h4>
                        <p>Planning to launch eco-friendly collections, open flagship stores, and integrate technology into our apparel. Continuing to push boundaries in streetwear fashion while maintaining our core values.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Team Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">Meet The Team</h2>
            <div class="row">
                <div class="">
                    <div class="team-member">
                        <img src="images/profile.jpg" class="team-img" alt="Founder">
                        <h4>H.M SHIHAB</h4>
                        <p class="text-muted">Founder & CEO</p>
                        <p>Passionate about urban culture and sustainable fashion.</p>
                        <pre>
"I started HustleHood from my university dorm room with just $100 
and a burning passion to create clothing that tells a story. 
As a student,I saw an opportunity between urban culture and mainstream fashion."
                        </pre>
                    </div>
                </div>
                <!-- <div class="col-lg-4">
                    <div class="team-member">
                        <img src="https://images.unsplash.com/photo-1494790108755-2616b612b786?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" class="team-img" alt="Designer">
                        <h4>Sarah Chen</h4>
                        <p class="text-muted">Head Designer</p>
                        <p>Creative force behind our collections. Graduate of Parsons School of Design with a love for urban aesthetics.</p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="team-member">
                        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" class="team-img" alt="Marketing">
                        <h4>Marcus Rodriguez</h4>
                        <p class="text-muted">Marketing Director</p>
                        <p>Builds our community and tells the HustleHood story. Expert in digital marketing and brand strategy.</p>
                    </div>
                </div> -->
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5" style="background: #198754; color: white;">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <h2 class="mb-4">Join the HustleHood Community</h2>
                    <p class="lead mb-4">Be part of our growing family. Get exclusive access to new collections, special discounts, and community events.</p>
                    <a href="products.php" class="btn btn-light btn-lg">Shop Now</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center">
                    <p class="mb-0">&copy; 2025 HustleHood. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function switchToRegister() {
            const registerTab = new bootstrap.Tab(document.getElementById('register-tab'));
            registerTab.show();
        }
        
        function switchToLogin() {
            const loginTab = new bootstrap.Tab(document.getElementById('login-tab'));
            loginTab.show();
        }
    </script>
</body>
</html>