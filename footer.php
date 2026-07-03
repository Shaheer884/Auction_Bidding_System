</div> <!-- End of container opened in header.php -->

<!-- Footer -->
<footer>
    <div class="container">
        <div class="row g-4">
            <!-- About Section -->
            <div class="col-lg-4 col-md-6">
                <h5 class="text-white mb-3"><i class="fa-solid fa-gavel text-info me-2"></i>About Us</h5>
                <p class="small text-muted">
                    We offer a secure, real-time auction platform connecting sellers and bidders worldwide. Experience transparent bidding, premium items, and instant winner determination.
                </p>
            </div>
            
            <!-- Quick Links -->
            <div class="col-lg-2 col-md-6">
                <h5 class="text-white mb-3">Quick Links</h5>
                <ul class="list-unstyled text-small">
                    <li><a href="<?php echo $base_url; ?>index.php">Home</a></li>
                    <li><a href="<?php echo $base_url; ?>available_auctions.php">Available Auctions</a></li>
                    <li><a href="<?php echo $base_url; ?>register.php">Create Account</a></li>
                </ul>
            </div>
            
            <!-- Terms & Legal -->
            <div class="col-lg-2 col-md-6">
                <h5 class="text-white mb-3">Legal</h5>
                <ul class="list-unstyled text-small">
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms & Conditions</a></li>
                    <li><a href="#">Bidding Rules</a></li>
                </ul>
            </div>
            
            <!-- Contact Info -->
            <div class="col-lg-4 col-md-6">
                <h5 class="text-white mb-3">Contact</h5>
                <ul class="list-unstyled small text-muted">
                    <li><i class="fa-solid fa-envelope me-2 text-info"></i>support@auctionbidsystem.com</li>
                    <li><i class="fa-solid fa-phone me-2 text-info"></i>+1 (555) 019-2834</li>
                    <li><i class="fa-solid fa-location-dot me-2 text-info"></i>100 Auction Way, Tech City, USA</li>
                </ul>
            </div>
        </div>
        
        <hr class="my-4 border-secondary opacity-25">
        
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start small">
                &copy; <?php echo date('Y'); ?> Auction Bidding System. All rights reserved.
            </div>
            <div class="col-md-6 text-center text-md-end mt-2 mt-md-0">
                <a href="#" class="text-secondary me-3"><i class="fa-brands fa-facebook fa-lg"></i></a>
                <a href="#" class="text-secondary me-3"><i class="fa-brands fa-twitter fa-lg"></i></a>
                <a href="#" class="text-secondary me-3"><i class="fa-brands fa-instagram fa-lg"></i></a>
                <a href="#" class="text-secondary"><i class="fa-brands fa-linkedin fa-lg"></i></a>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 Bundle JS with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JavaScript -->
<script src="<?php echo $base_url; ?>main.js"></script>
</body>
</html>
