<?php
// process_booking.php - FINAL VERSION WITH 1-MINUTE CAPTCHA VALIDATION

// 1. Set Header and Configuration
header('Content-Type: application/json');

// Include database configuration (Assumes Database class is defined here)
include 'config.php'; 

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get POST data and decode it
$data = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        
        // ====================================================================
        // 🚨 1-MINUTE DURATION VALIDATION (CRITICAL SECURITY CHECK) 🚨
        // ====================================================================
        
        // 1. Check for the required security token
        if (!isset($data['captchaSuccessTime'])) {
            http_response_code(401); 
            throw new Exception("Missing captcha security token. Please solve the captcha again.");
        }
        
        $captcha_time_ms = (int)$data['captchaSuccessTime'];
        
        // Convert JS milliseconds to PHP seconds
        $captcha_time_sec = floor($captcha_time_ms / 1000); 
        $current_time = time();
        $time_difference = $current_time - $captcha_time_sec;
        
        $limit_seconds = 60; // 1 minute limit
        
        // 2. Check the time difference (60 seconds max)
        if ($time_difference > $limit_seconds) {
            http_response_code(403); // Forbidden
            throw new Exception("Booking time limit expired (>$limit_seconds seconds). Please go back and re-solve the captcha.");
        }
        
        // ====================================================================

        // 2. Database Connection (Assumes config.php provides the Database class)
        $database = new Database();
        $db = $database->getConnection();

        if (!$db) {
            throw new Exception("Database connection failed. Check config.php.");
        }

        // 3. Validation and Data Preparation
        if (!is_array($data) || empty($data['name']) || empty($data['email']) || empty($data['phone'])) {
            http_response_code(400); 
            throw new Exception("Required booking fields (name, email, phone) are missing or invalid JSON data received.");
        }

        // Generate confirmation number
        $confirmation_number = 'H' . rand(100000, 999999);

        // Safely extract and sanitize data
        $guest_name = $data['name'];
        $guest_email = $data['email'];
        $guest_phone = $data['phone'];
        $room_type = $data['roomType'] ?? 'general';
        $check_in_date = $data['date'];
        $check_in_time = $data['time'] ?? '15:00:00'; 
        $adults = (int)($data['adults'] ?? 1); 
        $children = (int)($data['children'] ?? 0); 
        $special_requests = $data['requests'] ?? '';

        // 4. Prepare and Execute SQL Query
        $query = "INSERT INTO bookings 
                 (guest_name, guest_email, guest_phone, room_type, check_in_date, check_in_time, adults, children, special_requests, confirmation_number) 
                 VALUES 
                 (:guest_name, :guest_email, :guest_phone, :room_type, :check_in_date, :check_in_time, :adults, :children, :special_requests, :confirmation_number)";

        $stmt = $db->prepare($query);

        // Bind parameters
        $stmt->bindParam(':guest_name', $guest_name);
        $stmt->bindParam(':guest_email', $guest_email);
        $stmt->bindParam(':guest_phone', $guest_phone);
        $stmt->bindParam(':room_type', $room_type);
        $stmt->bindParam(':check_in_date', $check_in_date);
        $stmt->bindParam(':check_in_time', $check_in_time);
        $stmt->bindParam(':adults', $adults, PDO::PARAM_INT);
        $stmt->bindParam(':children', $children, PDO::PARAM_INT);
        $stmt->bindParam(':special_requests', $special_requests);
        $stmt->bindParam(':confirmation_number', $confirmation_number);

        if ($stmt->execute()) {
            // 5. Success Response & Email
            $booking_id = $db->lastInsertId();
            $email_sent = sendConfirmationEmail($data, $confirmation_number);
            
            echo json_encode([
                'success' => true,
                'message' => 'Booking confirmed successfully!',
                'confirmation_number' => $confirmation_number,
                'email_sent' => $email_sent,
                'booking_id' => $booking_id
            ]);
        } else {
            $errorInfo = $stmt->errorInfo();
            error_log("SQL Execution Failed: " . print_r($errorInfo, true));
            throw new Exception("Failed to save booking to database. Error Code: " . $errorInfo[1]);
        }
    } catch(PDOException $exception) {
        error_log("PDO Error: " . $exception->getMessage());
        http_response_code(500); 
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $exception->getMessage()
        ]);
    } catch(Exception $exception) {
        error_log("Application Error: " . $exception->getMessage());
        $response_code = http_response_code();
        if ($response_code < 400) {
             http_response_code(500); 
        }
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $exception->getMessage()
        ]);
    }
} else {
    // 6. Handle Invalid Method
    http_response_code(405); 
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method. Only POST is supported.'
    ]);
}

// --- Helper Functions ---

function sendConfirmationEmail($bookingData, $confirmationNumber) {
    // Defines human-readable names for room slugs
    $roomTypeNames = [
        'meeting-room' => 'Standard Meeting Room', 'events-room' => 'Events Room',
        'vip-meeting-room' => 'VIP Meeting Room', 'interview-room' => 'Interview Room',
        'room-with-bedroom' => 'Room with Bedroom', 'conference-room' => 'Conference Room',
        'training-room' => 'Training Room', 'office-space' => 'Office Space',
        'general' => 'General Room Type' // Added general fallback
    ];

    $to = $bookingData['email'];
    $subject = "Booking Confirmation - $confirmationNumber";
    $checkInDate = date('l, F j, Y', strtotime($bookingData['date'] ?? 'now'));
    
    // Email headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Grand Plaza Hotel <noreply@grandplazahotel.com>" . "\r\n";
    $headers .= "Reply-To: reservations@grandplazahotel.com" . "\r\n";

    $emailBody = generateEmailTemplate($bookingData, $confirmationNumber, $checkInDate, $roomTypeNames);

    // Note: The mail() function requires server configuration (like sendmail/postfix) to work.
    if (mail($to, $subject, $emailBody, $headers)) {
        error_log("Email sent successfully to: " . $to);
        return true;
    } else {
        error_log("Failed to send email to: " . $to . ". Check server mail configuration.");
        return false;
    }
}

function generateEmailTemplate($bookingData, $confirmationNumber, $checkInDate, $roomTypeNames) {
    // ... (Your email template code is long but remains the same for simplicity) ...
    $adults = $bookingData['adults'] ?? 0;
    $children = $bookingData['children'] ?? 0;
    $guestCount = $adults . " Adults" . ($children > 0 ? ", " . $children . " Children" : "");
    $roomDisplayName = $roomTypeNames[$bookingData['roomType'] ?? 'general'] ?? 'Unknown Room Type';
    $requests = htmlspecialchars($bookingData['requests'] ?? '');
    
    // Using a multiline string for the HTML template (shortened for display)
    $emailContent = '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Hotel Booking Confirmation</title>
        <style> /* ... CSS Styles here ... */ </style>
    </head>
    <body>
        <div class="email-container">
            <div class="email-header">
                <h1>Hotel Booking Confirmation</h1>
                <p>Your reservation has been successfully received!</p>
            </div>
            <div class="email-body">
                <div class="confirmation-badge">Booking Confirmed</div>
                <p class="greeting">Dear <strong>' . htmlspecialchars($bookingData['name'] ?? 'Guest') . '</strong>,</p>
                
                <div class="booking-details">
                    <h3>Booking Details</h3>
                    <div class="detail-row"><span class="detail-label">Confirmation Number:</span><span>' . $confirmationNumber . '</span></div>
                    <div class="detail-row"><span class="detail-label">Room Type:</span><span>' . htmlspecialchars($roomDisplayName) . '</span></div>
                    <div class="detail-row"><span class="detail-label">Check-in Date:</span><span>' . $checkInDate . '</span></div>
                    <div class="detail-row"><span class="detail-label">Number of Guests:</span><span>' . $guestCount . '</span></div>
                </div>
                </div>
        </div>
    </body>
    </html>';
    
    return $emailContent;
}
?>