<?php
$page_title = 'Home';
$base_path = '';
require_once 'includes/db.php';
require_once 'includes/header.php';

// Set all courses to free by overriding price in the query
$GLOBALS['force_free_courses'] = true;

// Fetch featured courses
$courses_sql = "SELECT c.*, u.name as instructor_name, cat.name as category_name,
    (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count,
    (SELECT AVG(rating) FROM reviews WHERE course_id = c.id) as avg_rating
    FROM courses c
    LEFT JOIN users u ON c.instructor_id = u.id
    LEFT JOIN categories cat ON c.category_id = cat.id
    WHERE c.status = 'published'
    ORDER BY student_count DESC LIMIT 8";
$courses_result = $conn->query($courses_sql);
$courses = $courses_result ? $courses_result->fetch_all(MYSQLI_ASSOC) : [];

// Force all courses to be free for display
foreach ($courses as &$course) {
    $course['price'] = 0;
}

// Fetch categories with course count
$cats_sql = "SELECT cat.*, COUNT(c.id) as course_count FROM categories cat
    LEFT JOIN courses c ON c.category_id = cat.id AND c.status = 'published'
    GROUP BY cat.id ORDER BY course_count DESC LIMIT 6";
$cats_result = $conn->query($cats_sql);
$categories = $cats_result ? $cats_result->fetch_all(MYSQLI_ASSOC) : [];

// Stats
$total_courses = $conn->query("SELECT COUNT(*) FROM courses WHERE status='published'")->fetch_row()[0] ?? 0;
$total_students = $conn->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetch_row()[0] ?? 0;
$total_instructors = $conn->query("SELECT COUNT(*) FROM users WHERE role='instructor' OR role='admin'")->fetch_row()[0] ?? 0;

// Testimonials data
$testimonials = [
    [
        'name' => 'Sarah Johnson',
        'role' => 'Web Developer',
        'avatar' => 'SJ',
        'content' => 'This platform transformed my career. The courses are well-structured and the instructors are incredibly knowledgeable. I landed my dream job within 3 months!',
        'rating' => 5
    ],
    [
        'name' => 'Michael Chen',
        'role' => 'Data Scientist',
        'avatar' => 'MC',
        'content' => 'The data science track is phenomenal. Real-world projects and hands-on exercises made learning engaging and practical. Highly recommended!',
        'rating' => 5
    ],
    [
        'name' => 'Emily Rodriguez',
        'role' => 'UX Designer',
        'avatar' => 'ER',
        'content' => 'As a self-taught designer, these courses helped me fill knowledge gaps and build a professional portfolio. The community support is amazing!',
        'rating' => 5
    ]
];

// Insert 10 new courses if they don't exist
$check_courses = $conn->query("SELECT COUNT(*) as total FROM courses")->fetch_assoc();
if ($check_courses['total'] < 20) { // Only insert if we have less than 20 courses
    // Get instructors
    $instructors = $conn->query("SELECT id FROM users WHERE role IN ('instructor', 'admin') LIMIT 3")->fetch_all(MYSQLI_ASSOC);
    $instructor_ids = !empty($instructors) ? array_column($instructors, 'id') : [1, 2, 3]; // Fallback IDs
    
    // Get categories
    $categories_list = $conn->query("SELECT id FROM categories")->fetch_all(MYSQLI_ASSOC);
    $category_ids = !empty($categories_list) ? array_column($categories_list, 'id') : [1, 2, 3, 4, 5, 6];
    
    // 10 new courses data
    $new_courses = [
        [
            'title' => 'Complete Web Development Bootcamp 2025',
            'slug' => 'complete-web-development-bootcamp-2025',
            'description' => 'Learn HTML, CSS, JavaScript, React, Node.js, MongoDB and become a full-stack developer. Includes 50+ projects and career guidance.',
            'level' => 'beginner',
            'category_id' => 1,
            'duration_hours' => 65.5,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Advanced Python Programming with AI',
            'slug' => 'advanced-python-programming-with-ai',
            'description' => 'Master Python programming and dive into Artificial Intelligence. Learn machine learning, neural networks, and build real-world AI applications.',
            'level' => 'advanced',
            'category_id' => 2,
            'duration_hours' => 48.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'UI/UX Design Masterclass',
            'slug' => 'ui-ux-design-masterclass',
            'description' => 'Learn the complete design process from research to prototyping. Master Figma, Adobe XD, and create stunning user interfaces.',
            'level' => 'intermediate',
            'category_id' => 3,
            'duration_hours' => 32.5,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Digital Marketing Strategy 2025',
            'slug' => 'digital-marketing-strategy-2025',
            'description' => 'Master SEO, Social Media Marketing, Google Ads, and Email Marketing. Learn to create winning marketing strategies.',
            'level' => 'beginner',
            'category_id' => 5,
            'duration_hours' => 28.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Data Science & Machine Learning Bootcamp',
            'slug' => 'data-science-machine-learning-bootcamp',
            'description' => 'Learn Python, Pandas, NumPy, Scikit-learn, TensorFlow. Build real-world ML models and become a data scientist.',
            'level' => 'intermediate',
            'category_id' => 2,
            'duration_hours' => 55.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Professional Photography Masterclass',
            'slug' => 'professional-photography-masterclass',
            'description' => 'Master your camera, composition, lighting, and editing. Learn portrait, landscape, and commercial photography.',
            'level' => 'beginner',
            'category_id' => 6,
            'duration_hours' => 42.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Business Analytics with Excel & SQL',
            'slug' => 'business-analytics-excel-sql',
            'description' => 'Learn data analysis, visualization, and reporting using Excel and SQL. Perfect for aspiring business analysts.',
            'level' => 'beginner',
            'category_id' => 4,
            'duration_hours' => 25.5,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Mobile App Development with React Native',
            'slug' => 'mobile-app-development-react-native',
            'description' => 'Build iOS and Android apps with React Native. Create stunning mobile applications from scratch.',
            'level' => 'intermediate',
            'category_id' => 1,
            'duration_hours' => 38.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Cybersecurity Fundamentals',
            'slug' => 'cybersecurity-fundamentals',
            'description' => 'Learn network security, ethical hacking, cryptography, and security best practices. Start your cybersecurity career.',
            'level' => 'beginner',
            'category_id' => 1,
            'duration_hours' => 30.0,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ],
        [
            'title' => 'Graphic Design with Adobe Creative Suite',
            'slug' => 'graphic-design-adobe-creative-suite',
            'description' => 'Master Photoshop, Illustrator, InDesign. Create logos, branding materials, and professional designs.',
            'level' => 'beginner',
            'category_id' => 3,
            'duration_hours' => 45.5,
            'instructor_id' => $instructor_ids[array_rand($instructor_ids)]
        ]
    ];
    
    // Insert courses
    $insert_stmt = $conn->prepare("INSERT INTO courses (title, slug, description, level, category_id, duration_hours, instructor_id, status, price, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'published', 0, NOW())");
    
    foreach ($new_courses as $course_data) {
        // Check if course already exists
        $check = $conn->prepare("SELECT id FROM courses WHERE slug = ?");
        $check->bind_param("s", $course_data['slug']);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows == 0) {
            $insert_stmt->bind_param(
                "ssssidi",
                $course_data['title'],
                $course_data['slug'],
                $course_data['description'],
                $course_data['level'],
                $course_data['category_id'],
                $course_data['duration_hours'],
                $course_data['instructor_id']
            );
            $insert_stmt->execute();
        }
    }
}

// Refresh courses after potential insert
$courses_result = $conn->query($courses_sql);
$courses = $courses_result ? $courses_result->fetch_all(MYSQLI_ASSOC) : [];

// Force all courses to be free for display (again after refresh)
foreach ($courses as &$course) {
    $course['price'] = 0;
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&display=swap');

:root {
    --home-primary: #4f46e5;
    --home-primary-dark: #4338ca;
    --home-primary-light: #818cf8;
    --home-secondary: #06b6d4;
    --home-accent: #8b5cf6;
    --home-success: #10b981;
    --home-warning: #f59e0b;
    --home-danger: #ef4444;
    --home-dark: #0f172a;
    --home-darker: #020617;
    --home-light: #f8fafc;
    --home-border: #e2e8f0;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: #ffffff;
    color: var(--home-dark);
    line-height: 1.5;
    overflow-x: hidden;
}

/* Hero Section - Modern Gradient with Animation */
.hero-modern {
    position: relative;
    min-height: 90vh;
    display: flex;
    align-items: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #4f46e5 100%);
    overflow: hidden;
    padding: 100px 0;
}

.hero-modern::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
    animation: rotate 60s linear infinite;
}

.hero-modern::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 80px;
    background: linear-gradient(to top, rgba(0,0,0,0.1), transparent);
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Floating Shapes */
.floating-shape {
    position: absolute;
    background: rgba(255,255,255,0.05);
    border-radius: 50%;
    pointer-events: none;
}

.shape-1 {
    width: 300px;
    height: 300px;
    top: -150px;
    left: -150px;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    animation: float 20s ease-in-out infinite;
}

.shape-2 {
    width: 500px;
    height: 500px;
    bottom: -250px;
    right: -250px;
    background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);
    animation: float 25s ease-in-out infinite reverse;
}

.shape-3 {
    width: 200px;
    height: 200px;
    top: 50%;
    right: 20%;
    background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
    animation: float 15s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    33% { transform: translate(30px, -30px) rotate(120deg); }
    66% { transform: translate(-20px, 20px) rotate(240deg); }
}

/* Hero Content */
.hero-content-modern {
    position: relative;
    z-index: 10;
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 60px;
    align-items: center;
}

.hero-badge-modern {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    padding: 8px 18px;
    border-radius: 50px;
    color: white;
    font-size: 0.85rem;
    font-weight: 600;
    margin-bottom: 25px;
    animation: slideUp 0.8s ease;
}

.hero-badge-modern i {
    color: var(--home-warning);
}

.hero-title-modern {
    font-family: 'Syne', sans-serif;
    font-size: 4rem;
    font-weight: 800;
    line-height: 1.1;
    color: white;
    margin-bottom: 20px;
    animation: slideUp 0.9s ease;
}

.hero-title-modern span {
    background: linear-gradient(135deg, #fbbf24, #f59e0b);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    display: inline-block;
}

.hero-description-modern {
    font-size: 1.1rem;
    color: rgba(255,255,255,0.9);
    max-width: 500px;
    margin-bottom: 30px;
    animation: slideUp 1s ease;
}

/* Free Access Banner */
.free-banner-modern {
    background: linear-gradient(135deg, #f59e0b, #ef4444);
    padding: 15px 25px;
    border-radius: 60px;
    display: inline-flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
    box-shadow: 0 20px 40px rgba(239, 68, 68, 0.3);
    position: relative;
    overflow: hidden;
    animation: slideUp 0.7s ease;
}

.free-banner-modern::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    100% { left: 100%; }
}

.free-banner-modern i {
    font-size: 1.5rem;
    color: white;
}

.free-banner-modern span {
    color: white;
    font-weight: 700;
    font-size: 1rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.free-banner-modern strong {
    font-size: 1.2rem;
    margin-left: 5px;
}

/* Hero Buttons */
.hero-buttons-modern {
    display: flex;
    gap: 15px;
    margin-bottom: 35px;
    animation: slideUp 1.1s ease;
}

.btn-hero-primary {
    background: white;
    color: var(--home-primary);
    padding: 14px 32px;
    border-radius: 60px;
    font-weight: 700;
    font-size: 1rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.btn-hero-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
}

.btn-hero-secondary {
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.3);
    color: white;
    padding: 14px 32px;
    border-radius: 60px;
    font-weight: 600;
    font-size: 1rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
}

.btn-hero-secondary:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-3px);
}

/* Search Bar */
.search-container-modern {
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 60px;
    padding: 5px;
    display: flex;
    max-width: 500px;
    margin-bottom: 30px;
    animation: slideUp 1.2s ease;
}

.search-input-modern {
    flex: 1;
    background: transparent;
    border: none;
    padding: 15px 20px;
    color: white;
    font-size: 1rem;
    outline: none;
}

.search-input-modern::placeholder {
    color: rgba(255,255,255,0.6);
}

.search-btn-modern {
    background: var(--home-primary);
    border: none;
    color: white;
    padding: 15px 35px;
    border-radius: 60px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}

.search-btn-modern:hover {
    background: var(--home-primary-dark);
    transform: scale(1.05);
}

/* Hero Stats */
.hero-stats-modern {
    display: flex;
    gap: 40px;
    animation: slideUp 1.3s ease;
}

.stat-item-modern {
    text-align: center;
}

.stat-number-modern {
    font-size: 2.5rem;
    font-weight: 800;
    color: white;
    line-height: 1;
    margin-bottom: 5px;
}

.stat-label-modern {
    font-size: 0.9rem;
    color: rgba(255,255,255,0.8);
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* Hero Image Section */
.hero-image-modern {
    position: relative;
    animation: slideInRight 1s ease;
}

.hero-card-float-modern {
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 40px;
    padding: 35px;
    box-shadow: 0 40px 80px rgba(0,0,0,0.3);
}

.category-grid-modern {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    margin-bottom: 20px;
}

.category-item-modern {
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 20px;
    padding: 20px;
    text-align: center;
    transition: all 0.3s ease;
}

.category-item-modern:hover {
    background: rgba(255,255,255,0.15);
    transform: translateY(-5px);
}

.category-icon-modern {
    font-size: 2.5rem;
    margin-bottom: 10px;
}

.category-name-modern {
    font-weight: 700;
    color: white;
    margin-bottom: 5px;
}

.category-count-modern {
    font-size: 0.75rem;
    color: rgba(255,255,255,0.6);
}

.cert-badge-modern {
    background: rgba(16, 185, 129, 0.15);
    border: 1px solid rgba(16, 185, 129, 0.3);
    border-radius: 15px;
    padding: 15px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.cert-icon-modern {
    font-size: 2rem;
}

.cert-text-modern {
    flex: 1;
}

.cert-text-modern strong {
    display: block;
    color: white;
    font-size: 1rem;
    margin-bottom: 3px;
}

.cert-text-modern span {
    font-size: 0.8rem;
    color: rgba(255,255,255,0.6);
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Section Styles */
.section-modern {
    padding: 100px 0;
}

.section-header-modern {
    text-align: center;
    margin-bottom: 60px;
}

.section-label-modern {
    display: inline-block;
    background: linear-gradient(135deg, var(--home-primary-light), var(--home-primary));
    color: white;
    padding: 6px 16px;
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 15px;
}

.section-header-modern h2 {
    font-family: 'Syne', sans-serif;
    font-size: 2.8rem;
    font-weight: 800;
    color: var(--home-dark);
    margin-bottom: 15px;
}

.section-header-modern p {
    font-size: 1.1rem;
    color: #6b7280;
    max-width: 600px;
    margin: 0 auto;
}

/* Category Cards Modern */
.categories-grid-modern {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

.category-card-modern {
    background: white;
    border-radius: 30px;
    padding: 40px 30px;
    text-align: center;
    text-decoration: none;
    border: 1px solid var(--home-border);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
}

.category-card-modern::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--home-primary), var(--home-accent));
    transform: scaleX(0);
    transition: transform 0.3s ease;
}

.category-card-modern:hover {
    transform: translateY(-10px);
    box-shadow: 0 30px 60px rgba(79, 70, 229, 0.15);
    border-color: var(--home-primary);
}

.category-card-modern:hover::before {
    transform: scaleX(1);
}

.category-icon-modern-large {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--home-primary-light), var(--home-primary));
    border-radius: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 25px;
    color: white;
    font-size: 2.2rem;
    transition: all 0.3s ease;
}

.category-card-modern:hover .category-icon-modern-large {
    transform: scale(1.1) rotate(5deg);
}

.category-card-modern h4 {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--home-dark);
    margin-bottom: 10px;
}

.category-card-modern p {
    color: #6b7280;
    font-size: 0.9rem;
}

/* Course Cards Modern */
.courses-grid-modern {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 25px;
    margin-bottom: 50px;
}

.course-card-modern {
    background: white;
    border-radius: 24px;
    overflow: hidden;
    border: 1px solid var(--home-border);
    transition: all 0.3s ease;
    position: relative;
}

.course-card-modern:hover {
    transform: translateY(-10px);
    box-shadow: 0 30px 60px rgba(79, 70, 229, 0.15);
    border-color: var(--home-primary);
}

.course-thumb-modern {
    position: relative;
    height: 180px;
    overflow: hidden;
}

.course-thumb-modern img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.course-card-modern:hover .course-thumb-modern img {
    transform: scale(1.1);
}

.course-thumb-placeholder-modern {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, var(--home-primary), var(--home-accent));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 3rem;
}

.course-badge-modern {
    position: absolute;
    top: 15px;
    left: 15px;
    padding: 6px 14px;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    background: rgba(255,255,255,0.9);
    backdrop-filter: blur(5px);
    color: var(--home-dark);
    z-index: 2;
}

.course-badge-modern.beginner { background: rgba(16, 185, 129, 0.9); color: white; }
.course-badge-modern.intermediate { background: rgba(245, 158, 11, 0.9); color: white; }
.course-badge-modern.advanced { background: rgba(239, 68, 68, 0.9); color: white; }

.new-badge-modern {
    position: absolute;
    top: 15px;
    right: 15px;
    background: linear-gradient(135deg, #f59e0b, #ef4444);
    color: white;
    padding: 6px 14px;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    z-index: 2;
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.4);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.course-content-modern {
    padding: 20px;
}

.course-category-modern {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--home-primary);
    margin-bottom: 8px;
    letter-spacing: 0.5px;
}

.course-title-modern {
    font-size: 1rem;
    font-weight: 700;
    margin-bottom: 8px;
    line-height: 1.4;
    color: var(--home-dark);
    text-decoration: none;
    display: block;
}

.course-title-modern:hover {
    color: var(--home-primary);
}

.course-instructor-modern {
    font-size: 0.8rem;
    color: #6b7280;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 5px;
}

.course-meta-modern {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.8rem;
    color: #6b7280;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--home-border);
    margin-bottom: 12px;
}

.course-meta-modern span {
    display: flex;
    align-items: center;
    gap: 4px;
}

.course-rating-modern {
    color: #f59e0b;
    font-weight: 600;
}

.course-footer-modern {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.course-price-modern {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--home-success);
}

.course-price-modern.free {
    background: rgba(16, 185, 129, 0.1);
    padding: 4px 10px;
    border-radius: 30px;
    font-size: 0.8rem;
}

.btn-enroll-modern {
    background: var(--home-primary);
    color: white;
    padding: 6px 16px;
    border-radius: 30px;
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-enroll-modern:hover {
    background: var(--home-primary-dark);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
}

/* How It Works */
.steps-grid-modern {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
}

.step-card-modern {
    background: white;
    border-radius: 30px;
    padding: 50px 30px;
    text-align: center;
    border: 1px solid var(--home-border);
    transition: all 0.3s ease;
    position: relative;
}

.step-card-modern:hover {
    transform: translateY(-10px);
    box-shadow: 0 30px 60px rgba(79, 70, 229, 0.1);
}

.step-number-modern {
    font-family: 'Syne', sans-serif;
    font-size: 4rem;
    font-weight: 800;
    color: var(--home-border);
    line-height: 1;
    margin-bottom: 10px;
}

.step-icon-modern {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--home-primary-light), var(--home-primary));
    border-radius: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 25px;
    color: white;
    font-size: 2rem;
}

.step-card-modern h4 {
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 15px;
    color: var(--home-dark);
}

.step-card-modern p {
    color: #6b7280;
    font-size: 0.95rem;
    line-height: 1.6;
}

/* Testimonials */
.testimonials-section {
    background: linear-gradient(135deg, #f8fafc, #f1f5f9);
    padding: 100px 0;
}

.testimonials-grid-modern {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
}

.testimonial-card-modern {
    background: white;
    border-radius: 30px;
    padding: 40px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.02);
    transition: all 0.3s ease;
}

.testimonial-card-modern:hover {
    transform: translateY(-10px);
    box-shadow: 0 30px 60px rgba(79, 70, 229, 0.1);
}

.testimonial-rating-modern {
    color: #f59e0b;
    font-size: 1.2rem;
    margin-bottom: 20px;
}

.testimonial-content-modern {
    font-size: 1rem;
    line-height: 1.7;
    color: var(--home-dark);
    margin-bottom: 25px;
    font-style: italic;
}

.testimonial-author-modern {
    display: flex;
    align-items: center;
    gap: 15px;
}

.author-avatar-modern {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--home-primary), var(--home-accent));
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.2rem;
}

.author-info-modern h5 {
    font-weight: 700;
    margin-bottom: 3px;
    color: var(--home-dark);
}

.author-info-modern p {
    font-size: 0.8rem;
    color: #6b7280;
}

/* CTA Section Modern */
.cta-section-modern {
    background: linear-gradient(135deg, var(--home-primary), var(--home-accent));
    padding: 120px 0;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.cta-section-modern::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    animation: rotate 60s linear infinite;
}

.cta-content-modern {
    position: relative;
    z-index: 10;
    max-width: 700px;
    margin: 0 auto;
}

.cta-content-modern h2 {
    font-family: 'Syne', sans-serif;
    font-size: 3.5rem;
    font-weight: 800;
    color: white;
    margin-bottom: 20px;
}

.cta-content-modern p {
    font-size: 1.2rem;
    color: rgba(255,255,255,0.9);
    margin-bottom: 35px;
}

.cta-buttons-modern {
    display: flex;
    gap: 15px;
    justify-content: center;
}

.btn-cta-primary-modern {
    background: white;
    color: var(--home-primary);
    padding: 16px 40px;
    border-radius: 60px;
    font-weight: 700;
    font-size: 1.1rem;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
}

.btn-cta-primary-modern:hover {
    transform: translateY(-3px);
    box-shadow: 0 30px 60px rgba(0,0,0,0.3);
}

.btn-cta-secondary-modern {
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    border: 2px solid rgba(255,255,255,0.3);
    color: white;
    padding: 16px 40px;
    border-radius: 60px;
    font-weight: 600;
    font-size: 1.1rem;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-cta-secondary-modern:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-3px);
}

/* Responsive */
@media (max-width: 1200px) {
    .hero-title-modern {
        font-size: 3rem;
    }
    
    .courses-grid-modern {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 1024px) {
    .hero-content-modern {
        grid-template-columns: 1fr;
        gap: 40px;
    }
    
    .hero-image-modern {
        max-width: 600px;
        margin: 0 auto;
    }
    
    .courses-grid-modern {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .categories-grid-modern,
    .steps-grid-modern,
    .testimonials-grid-modern {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .hero-title-modern {
        font-size: 2.2rem;
    }
    
    .hero-buttons-modern {
        flex-direction: column;
    }
    
    .search-container-modern {
        flex-direction: column;
        background: transparent;
        gap: 10px;
    }
    
    .search-btn-modern {
        width: 100%;
        justify-content: center;
    }
    
    .hero-stats-modern {
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .courses-grid-modern,
    .categories-grid-modern,
    .steps-grid-modern,
    .testimonials-grid-modern {
        grid-template-columns: 1fr;
    }
    
    .section-header-modern h2 {
        font-size: 2rem;
    }
    
    .cta-content-modern h2 {
        font-size: 2.2rem;
    }
    
    .cta-buttons-modern {
        flex-direction: column;
    }
}
</style>

<!-- Hero Section Modern -->
<section class="hero-modern">
    <div class="floating-shape shape-1"></div>
    <div class="floating-shape shape-2"></div>
    <div class="floating-shape shape-3"></div>
    
    <div class="container">
        <div class="hero-content-modern">
            <div class="hero-text-modern">
                <div class="hero-badge-modern">
                    <i class="fas fa-bolt"></i> #1 Online Learning Platform
                </div>
                
                <div class="free-banner-modern">
                    <i class="fas fa-gift"></i>
                    <span>🎉 LIMITED TIME OFFER:</span>
                    <strong>ALL COURSES FREE</strong>
                </div>
                
                <h1 class="hero-title-modern">
                    Learn Without <span>Limits.</span> Grow Without Borders.
                </h1>
                
                <p class="hero-description-modern">
                    Access expert-led courses in web development, design, data science, business and more. Start your journey today with free access to all courses.
                </p>
                
                <div class="hero-buttons-modern">
                    <a href="courses.php" class="btn-hero-primary">
                        <i class="fas fa-search"></i> Explore Free Courses
                    </a>
                    <a href="register.php" class="btn-hero-secondary">
                        <i class="fas fa-user-plus"></i> Get Started
                    </a>
                </div>
                
                <!-- Search -->
                <div class="search-container-modern">
                    <input type="text" id="course-search" class="search-input-modern" placeholder="What do you want to learn today?">
                    <button id="search-btn" class="search-btn-modern">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
                
                <div class="hero-stats-modern">
                    <div class="stat-item-modern">
                        <div class="stat-number-modern"><?= number_format($total_courses) ?>+</div>
                        <div class="stat-label-modern">Courses</div>
                    </div>
                    <div class="stat-item-modern">
                        <div class="stat-number-modern"><?= number_format($total_students) ?>+</div>
                        <div class="stat-label-modern">Students</div>
                    </div>
                    <div class="stat-item-modern">
                        <div class="stat-number-modern"><?= number_format($total_instructors) ?>+</div>
                        <div class="stat-label-modern">Instructors</div>
                    </div>
                </div>
            </div>
            
            <div class="hero-image-modern">
                <div class="hero-card-float-modern">
                    <div class="category-grid-modern">
                        <?php
                        $icon_map = ['code'=>'💻','chart-bar'=>'📊','paint-brush'=>'🎨','briefcase'=>'💼','bullhorn'=>'📣','camera'=>'📷', 'book'=>'📚'];
                        $colors = ['#4F46E5','#06B6D4','#10B981','#F59E0B','#EF4444','#8B5CF6'];
                        $preview_cats = array_slice($categories, 0, 4);
                        foreach ($preview_cats as $i => $cat): ?>
                        <div class="category-item-modern">
                            <div class="category-icon-modern"><?= $icon_map[$cat['icon']] ?? '📚' ?></div>
                            <div class="category-name-modern"><?= htmlspecialchars($cat['name']) ?></div>
                            <div class="category-count-modern"><?= $cat['course_count'] ?> courses</div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="cert-badge-modern">
                        <div class="cert-icon-modern">🎯</div>
                        <div class="cert-text-modern">
                            <strong>Certificate on Completion</strong>
                            <span>Industry-recognized credentials</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section Modern -->
<section class="section-modern">
    <div class="container">
        <div class="section-header-modern">
            <span class="section-label-modern">Browse Topics</span>
            <h2>Learn by Category</h2>
            <p>Choose from our diverse range of course categories crafted by expert instructors.</p>
        </div>
        
        <div class="categories-grid-modern">
            <?php foreach ($categories as $cat): ?>
            <a href="courses.php?category=<?= urlencode($cat['slug']) ?>" class="category-card-modern">
                <div class="category-icon-modern-large">
                    <i class="fas fa-<?= htmlspecialchars($cat['icon']) ?>"></i>
                </div>
                <h4><?= htmlspecialchars($cat['name']) ?></h4>
                <p><?= $cat['course_count'] ?> Courses Available</p>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Courses Section Modern -->
<section class="section-modern" style="background: #f8fafc;">
    <div class="container">
        <div class="section-header-modern">
            <span class="section-label-modern">Top Picks</span>
            <h2>Featured Courses</h2>
            <p>Explore our most popular courses, taught by world-class instructors. All completely free!</p>
        </div>
        
        <div class="courses-grid-modern">
            <?php foreach ($courses as $course): 
                $is_new = (strtotime($course['created_at']) > strtotime('-30 days'));
            ?>
            <div class="course-card-modern">
                <a href="course.php?id=<?= $course['id'] ?>">
                    <div class="course-thumb-modern">
                        <?php if ($course['thumbnail']): ?>
                        <img src="uploads/thumbnails/<?= htmlspecialchars($course['thumbnail']) ?>" alt="<?= htmlspecialchars($course['title']) ?>">
                        <?php else: ?>
                        <div class="course-thumb-placeholder-modern">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <?php endif; ?>
                        <span class="course-badge-modern <?= $course['level'] ?>"><?= ucfirst($course['level']) ?></span>
                        <?php if ($is_new): ?>
                        <span class="new-badge-modern">NEW</span>
                        <?php endif; ?>
                    </div>
                </a>
                <div class="course-content-modern">
                    <div class="course-category-modern"><?= htmlspecialchars($course['category_name'] ?? 'General') ?></div>
                    <a href="course.php?id=<?= $course['id'] ?>" class="course-title-modern">
                        <?= htmlspecialchars($course['title']) ?>
                    </a>
                    <div class="course-instructor-modern">
                        <i class="fas fa-user-tie"></i> <?= htmlspecialchars($course['instructor_name']) ?>
                    </div>
                    <div class="course-meta-modern">
                        <?php if ($course['avg_rating']): ?>
                        <span class="course-rating-modern">
                            <i class="fas fa-star"></i> <?= number_format($course['avg_rating'], 1) ?>
                        </span>
                        <?php endif; ?>
                        <span><i class="fas fa-users"></i> <?= number_format($course['student_count']) ?></span>
                        <?php if ($course['duration_hours']): ?>
                        <span><i class="fas fa-clock"></i> <?= $course['duration_hours'] ?>h</span>
                        <?php endif; ?>
                    </div>
                    <div class="course-footer-modern">
                        <span class="course-price-modern free">
                            <i class="fas fa-gift"></i> FREE
                        </span>
                        <a href="course.php?id=<?= $course['id'] ?>" class="btn-enroll-modern">
                            Enroll Now <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div style="text-align: center;">
            <a href="courses.php" class="btn-hero-secondary" style="display: inline-flex; color: var(--home-primary); border-color: var(--home-primary);">
                View All Courses <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- How It Works Section Modern -->
<section class="section-modern">
    <div class="container">
        <div class="section-header-modern">
            <span class="section-label-modern">How It Works</span>
            <h2>Your Path to Success</h2>
            <p>Start learning in three simple steps - completely free!</p>
        </div>
        
        <div class="steps-grid-modern">
            <?php
            $steps = [
                ['icon'=>'user-plus','num'=>'01','title'=>'Create an Account','desc'=>'Sign up for free and set up your learner profile in just 60 seconds.'],
                ['icon'=>'search','num'=>'02','title'=>'Find Your Course','desc'=>'Browse hundreds of free courses across multiple categories and skill levels.'],
                ['icon'=>'certificate','num'=>'03','title'=>'Learn & Earn Certificate','desc'=>'Complete courses at your own pace and earn a recognized certificate.'],
            ];
            foreach ($steps as $step): ?>
            <div class="step-card-modern">
                <div class="step-number-modern"><?= $step['num'] ?></div>
                <div class="step-icon-modern">
                    <i class="fas fa-<?= $step['icon'] ?>"></i>
                </div>
                <h4><?= $step['title'] ?></h4>
                <p><?= $step['desc'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Testimonials Section Modern -->
<section class="testimonials-section">
    <div class="container">
        <div class="section-header-modern">
            <span class="section-label-modern">Success Stories</span>
            <h2>What Our Students Say</h2>
            <p>Join thousands of learners who transformed their careers with us.</p>
        </div>
        
        <div class="testimonials-grid-modern">
            <?php foreach ($testimonials as $testimonial): ?>
            <div class="testimonial-card-modern">
                <div class="testimonial-rating-modern">
                    <?php for ($i = 0; $i < $testimonial['rating']; $i++): ?>
                    <i class="fas fa-star"></i>
                    <?php endfor; ?>
                </div>
                <p class="testimonial-content-modern">"<?= $testimonial['content'] ?>"</p>
                <div class="testimonial-author-modern">
                    <div class="author-avatar-modern"><?= $testimonial['avatar'] ?></div>
                    <div class="author-info-modern">
                        <h5><?= $testimonial['name'] ?></h5>
                        <p><?= $testimonial['role'] ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA Banner Modern -->
<?php if (!isLoggedIn()): ?>
<section class="cta-section-modern">
    <div class="container">
        <div class="cta-content-modern">
            <h2>Ready to Start Learning?</h2>
            <p>Join thousands of students learning from world-class instructors. All courses are completely free for a limited time!</p>
            <div class="cta-buttons-modern">
                <a href="register.php" class="btn-cta-primary-modern">
                    <i class="fas fa-user-plus"></i> Get Started — It's Free
                </a>
                <a href="courses.php" class="btn-cta-secondary-modern">
                    <i class="fas fa-search"></i> Browse Free Courses
                </a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
// Search button functionality
document.getElementById('search-btn').addEventListener('click', function() {
    const searchValue = document.getElementById('course-search').value;
    if (searchValue.trim()) {
        window.location.href = 'courses.php?q=' + encodeURIComponent(searchValue);
    } else {
        window.location.href = 'courses.php';
    }
});

// Enter key in search input
document.getElementById('course-search').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        document.getElementById('search-btn').click();
    }
});

// Animated counters
function animateValue(element, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        element.innerHTML = Math.floor(progress * (end - start) + start) + '+';
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

// Animate stats on page load
document.addEventListener('DOMContentLoaded', function() {
    const statNumbers = document.querySelectorAll('.stat-number-modern');
    statNumbers.forEach(stat => {
        const value = parseInt(stat.innerText.replace('+', ''));
        animateValue(stat, 0, value, 2000);
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>