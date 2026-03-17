<footer>
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <div style="display:flex;align-items:center;gap:10px">
                    <div class="logo-icon" style="background:linear-gradient(135deg,#4F46E5,#06B6D4)">
                        <i class="fas fa-graduation-cap" style="color:#fff;font-size:1rem"></i>
                    </div>
                    <span style="font-family:'Syne',sans-serif;font-size:1.2rem;font-weight:800;color:#fff">Learn<span style="color:#818CF8">Hub</span></span>
                </div>
                <p>Empowering learners worldwide with quality online education. Join thousands of students and instructors.</p>
            </div>
            <div class="footer-col">
                <h5>Learn</h5>
                <a href="courses.php">All Courses</a>
                <a href="courses.php?category=web-development">Web Development</a>
                <a href="courses.php?category=data-science">Data Science</a>
                <a href="courses.php?category=design">Design</a>
            </div>
            <div class="footer-col">
                <h5>Platform</h5>
                <a href="register.php">Sign Up Free</a>
                <a href="login.php">Login</a>
                <a href="instructor.php">Become Instructor</a>
                <a href="#">Help Center</a>
            </div>
            <div class="footer-col">
                <h5>Company</h5>
                <a href="#">About Us</a>
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="#">Contact</a>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> LearnHub LMS. All rights reserved.</span>
            <div style="display:flex;gap:16px">
                <a href="#" style="color:rgba(255,255,255,.4)"><i class="fab fa-twitter"></i></a>
                <a href="#" style="color:rgba(255,255,255,.4)"><i class="fab fa-facebook"></i></a>
                <a href="#" style="color:rgba(255,255,255,.4)"><i class="fab fa-instagram"></i></a>
                <a href="#" style="color:rgba(255,255,255,.4)"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
    </div>
</footer>
<script src="<?= $base_path ?? '' ?>js/main.js"></script>
</body>
</html>
