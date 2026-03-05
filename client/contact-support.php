<?php
require_once('../config/db.php');

// Check if user is logged in and is a client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../auth/login.php');
    exit;
}

$client_id = $_SESSION['user_id'];
$client_name = $_SESSION['name'];
$client_email = $_SESSION['email'];

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = htmlspecialchars(trim($_POST['subject']));
    $category = htmlspecialchars(trim($_POST['category']));
    $message_text = htmlspecialchars(trim($_POST['message']));
    $priority = htmlspecialchars(trim($_POST['priority']));

    if (empty($subject) || empty($category) || empty($message_text)) {
        $message = 'Please fill in all fields.';
        $message_type = 'danger';
    } else {
        // Insert support ticket into database
        $sql = "INSERT INTO support_tickets (user_id, subject, category, message, priority, status, created_at) 
                VALUES ('$client_id', '$subject', '$category', '$message_text', '$priority', 'open', NOW())";

        if ($conn->query($sql)) {
            $message = '✅ Your support ticket has been submitted successfully! We\'ll respond within 24 hours.';
            $message_type = 'success';
            
            // Clear form
            $subject = '';
            $category = '';
            $message_text = '';
            $priority = 'medium';
        } else {
            $message = '❌ Error: ' . $conn->error;
            $message_type = 'danger';
        }
    }
}

// Get user's support tickets
$tickets_result = $conn->query("SELECT * FROM support_tickets WHERE user_id = '$client_id' ORDER BY created_at DESC");
$tickets = [];
if ($tickets_result) {
    while ($row = $tickets_result->fetch_assoc()) {
        $tickets[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Support - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding-top: 80px;
        }

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
        }

        .nav-link {
            color: rgba(255,255,255,0.8) !important;
            transition: 0.3s;
        }

        .nav-link:hover {
            color: white !important;
        }

        .container-main {
            background: white;
            border-radius: 15px;
            padding: 40px;
            margin-bottom: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }

        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            text-align: center;
            border-radius: 15px;
            margin-bottom: 40px;
        }

        .page-header h1 {
            font-weight: 700;
            margin-bottom: 10px;
        }

        .page-header p {
            font-size: 1.1rem;
            margin: 0;
        }

        .support-section {
            margin-bottom: 50px;
        }

        .section-title {
            font-weight: 700;
            color: #333;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid #667eea;
        }

        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .form-control, .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 10px 15px;
            font-size: 1rem;
            transition: 0.3s;
        }

        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 40px;
            font-weight: 600;
            border-radius: 8px;
            transition: 0.3s;
            font-size: 1rem;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .ticket-card {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            transition: 0.3s;
        }

        .ticket-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .ticket-id {
            font-weight: 700;
            color: #667eea;
            font-size: 1.1rem;
        }

        .badge-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .badge-open {
            background: #ffc107;
            color: white;
        }

        .badge-in-progress {
            background: #0dcaf0;
            color: white;
        }

        .badge-resolved {
            background: #198754;
            color: white;
        }

        .badge-closed {
            background: #6c757d;
            color: white;
        }

        .ticket-subject {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .ticket-meta {
            display: flex;
            gap: 20px;
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 15px;
        }

        .ticket-message {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            color: #555;
            line-height: 1.6;
        }

        .faq-item {
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 15px;
            overflow: hidden;
        }

        .faq-question {
            padding: 20px;
            cursor: pointer;
            background: #f8f9fa;
            transition: 0.3s;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: #333;
        }

        .faq-question:hover {
            background: #e9ecef;
        }

        .faq-answer {
            padding: 20px;
            display: none;
            background: white;
            border-top: 1px solid #dee2e6;
            color: #555;
            line-height: 1.8;
        }

        .faq-answer.show {
            display: block;
        }

        .faq-icon {
            transition: 0.3s;
        }

        .faq-icon.active {
            transform: rotate(180deg);
        }

        .contact-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .contact-info-item {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .contact-info-icon {
            font-size: 1.8rem;
        }

        .contact-info-text h5 {
            margin-bottom: 5px;
            font-weight: 600;
        }

        .contact-info-text p {
            margin: 0;
            font-size: 0.95rem;
        }

        .alert {
            border-radius: 8px;
            border: none;
            margin-bottom: 30px;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #ddd;
        }

        @media (max-width: 768px) {
            .container-main {
                padding: 20px;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .ticket-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .ticket-meta {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="search-artists.php">Find Artists</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my-bookings.php">My Bookings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contact-support.php">Support</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../auth/logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="container mt-5">
        <div class="page-header">
            <h1><i class="bi bi-headset"></i> Contact & Support</h1>
            <p>We're here to help! Get assistance with your bookings and account</p>
        </div>
    </div>

    <div class="container">
        <!-- Alert Message -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Contact Information -->
        <div class="row mb-5">
            <div class="col-md-4">
                <div class="contact-info">
                    <div class="contact-info-item">
                        <div class="contact-info-icon">
                            <i class="bi bi-telephone-fill"></i>
                        </div>
                        <div class="contact-info-text">
                            <h5>Call Us</h5>
                            <p>+91 (800) 123-4567</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="contact-info">
                    <div class="contact-info-item">
                        <div class="contact-info-icon">
                            <i class="bi bi-envelope-fill"></i>
                        </div>
                        <div class="contact-info-text">
                            <h5>Email Us</h5>
                            <p>support@mehndimaster.com</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="contact-info">
                    <div class="contact-info-item">
                        <div class="contact-info-icon">
                            <i class="bi bi-chat-dots-fill"></i>
                        </div>
                        <div class="contact-info-text">
                            <h5>Live Chat</h5>
                            <p>Available Mon-Sat, 9AM-6PM</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="row">
            <!-- Support Form -->
            <div class="col-lg-8">
                <div class="container-main">
                    <h2 class="section-title"><i class="bi bi-chat-square-dots"></i> Send us a Message</h2>

                    <form method="POST" action="">
                        <div class="form-group mb-3">
                            <label for="subject">Subject <span style="color: red;">*</span></label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="subject" 
                                name="subject" 
                                placeholder="Brief description of your issue"
                                value="<?php echo isset($subject) ? $subject : ''; ?>"
                                required
                            >
                        </div>

                        <div class="form-group mb-3">
                            <label for="category">Category <span style="color: red;">*</span></label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">-- Select Category --</option>
                                <option value="booking">Booking Issues</option>
                                <option value="payment">Payment Issues</option>
                                <option value="artist">Artist Related</option>
                                <option value="profile">Profile & Account</option>
                                <option value="technical">Technical Issues</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label for="priority">Priority <span style="color: red;">*</span></label>
                            <select class="form-select" id="priority" name="priority" required>
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>

                        <div class="form-group mb-4">
                            <label for="message">Message <span style="color: red;">*</span></label>
                            <textarea 
                                class="form-control" 
                                id="message" 
                                name="message" 
                                rows="5"
                                placeholder="Please provide details about your issue..."
                                required
                            ><?php echo isset($message_text) ? $message_text : ''; ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-submit">
                            <i class="bi bi-send"></i> Submit Support Ticket
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="container-main">
                    <h5 class="section-title" style="border-bottom: 2px solid #667eea; padding-bottom: 10px;">
                        <i class="bi bi-info-circle"></i> Quick Tips
                    </h5>
                    <div style="font-size: 0.95rem; color: #555; line-height: 1.8;">
                        <p>
                            <strong>📌 Response Time:</strong> We respond within 24 hours.
                        </p>
                        <p>
                            <strong>⚡ Quick Solutions:</strong> Check our FAQ section below first.
                        </p>
                        <p>
                            <strong>🔔 Status Updates:</strong> You'll receive email updates on your ticket status.
                        </p>
                        <p>
                            <strong>📱 Booking Help:</strong> For urgent booking issues, call us directly.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Support Tickets History -->
        <?php if (count($tickets) > 0): ?>
            <div class="container-main mt-5">
                <h2 class="section-title"><i class="bi bi-ticket-detailed"></i> Your Support Tickets</h2>

                <?php foreach ($tickets as $ticket): ?>
                    <div class="ticket-card">
                        <div class="ticket-header">
                            <div class="ticket-id">Ticket #<?php echo htmlspecialchars($ticket['ticket_id']); ?></div>
                            <span class="badge-status badge-<?php echo htmlspecialchars($ticket['status']); ?>">
                                <?php echo ucfirst(htmlspecialchars($ticket['status'])); ?>
                            </span>
                        </div>

                        <div class="ticket-subject">
                            <?php echo htmlspecialchars($ticket['subject']); ?>
                        </div>

                        <div class="ticket-meta">
                            <span><i class="bi bi-tag"></i> <?php echo ucfirst(htmlspecialchars($ticket['category'])); ?></span>
                            <span><i class="bi bi-exclamation-circle"></i> <?php echo ucfirst(htmlspecialchars($ticket['priority'])); ?> Priority</span>
                            <span><i class="bi bi-calendar"></i> <?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></span>
                        </div>

                        <div class="ticket-message">
                            <?php echo nl2br(htmlspecialchars($ticket['message'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- FAQ Section -->
        <div class="container-main mt-5 mb-5">
            <h2 class="section-title"><i class="bi bi-question-circle"></i> Frequently Asked Questions</h2>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I book a mehndi artist?</span>
                    <i class="bi bi-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <p>To book an artist, simply:</p>
                    <ol>
                        <li>Search for artists using filters (location, rating, price)</li>
                        <li>Click on an artist's profile to see their portfolio</li>
                        <li>Click "Book Now" and fill in your event details</li>
                        <li>Complete the payment</li>
                        <li>Receive confirmation with artist details</li>
                    </ol>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>What payment methods are accepted?</span>
                    <i class="bi bi-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <p>We accept the following payment methods:</p>
                    <ul>
                        <li>Credit & Debit Cards (Visa, Mastercard)</li>
                        <li>Digital Wallets (PayTM, Google Pay)</li>
                        <li>Bank Transfers</li>
                        <li>UPI (Google Pay, PhonePe)</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>Can I cancel or reschedule my booking?</span>
                    <i class="bi bi-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <p><strong>Cancellation Policy:</strong></p>
                    <ul>
                        <li>Cancellations 7+ days before: 100% refund</li>
                        <li>Cancellations 3-7 days before: 50% refund</li>
                        <li>Cancellations less than 3 days: No refund</li>
                    </ul>
                    <p>To cancel or reschedule, go to "My Bookings" and click the booking to manage it.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>What if the artist doesn't show up?</span>
                    <i class="bi bi-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <p>We understand how important this is! If an artist fails to show up:</p>
                    <ul>
                        <li>Contact us immediately through this support form</li>
                        <li>Provide booking details and evidence</li>
                        <li>We'll investigate and provide a full refund within 24 hours</li>
                        <li>We'll help you find an alternative artist urgently</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I contact the artist directly?</span>
                    <i class="bi bi-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <p>You can contact your booked artist through:</p>
                    <ul>
                        <li>Message box in your booking details</li>
                        <li>Phone number provided in the booking confirmation</li>
                        <li>Artist's profile page (for future bookings)</li>
                    </ul>
                    <p>We recommend discussing event details directly with the artist.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How are artists verified on MehndiMaster?</span>
                    <i class="bi bi-chevron-down faq-icon"></i>
                </div>
                <div class="faq-answer">
                    <p>All artists on our platform are verified through:</p>
                    <ul>
                        <li>ID verification and background check</li>
                        <li>Phone number verification</li>
                        <li>Portfolio review</li>
                        <li>Customer reviews and ratings</li>
                    </ul>
                    <p>Artists with low ratings or complaints can be suspended or removed.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer style="background: #333; color: white; padding: 30px 0; text-align: center; margin-top: 50px;">
        <div class="container">
            <p>&copy; 2026 MehndiMaster. All rights reserved.</p>
            <p>
                <a href="../index.php" style="color: #fff; text-decoration: none;">Home</a> |
                <a href="contact-support.php" style="color: #fff; text-decoration: none;">Support</a> |
                <a href="#" style="color: #fff; text-decoration: none;">Privacy Policy</a> |
                <a href="#" style="color: #fff; text-decoration: none;">Terms</a>
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleFaq(element) {
            const answer = element.nextElementSibling;
            const icon = element.querySelector('.faq-icon');
            
            // Close all other FAQs
            document.querySelectorAll('.faq-answer').forEach(item => {
                if (item !== answer) {
                    item.classList.remove('show');
                }
            });
            
            document.querySelectorAll('.faq-icon').forEach(item => {
                if (item !== icon) {
                    item.classList.remove('active');
                }
            });
            
            // Toggle current FAQ
            answer.classList.toggle('show');
            icon.classList.toggle('active');
        }
    </script>
</body>
</html>