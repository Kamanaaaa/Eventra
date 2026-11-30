<?php
function sendBookingConfirmation($user_email, $user_name, $event_title, $booking_id, $quantity, $total_amount, $ticket_code) {
    $to = $user_email;
    $subject = "Booking Confirmed - $event_title | Eventra";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #C1121F 0%, #8B0000 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .ticket-code { background: #fff; border: 2px dashed #DAA520; padding: 20px; text-align: center; margin: 20px 0; border-radius: 8px; }
            .ticket-code h2 { color: #C1121F; font-size: 32px; letter-spacing: 3px; margin: 0; }
            .details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
            .details table { width: 100%; }
            .details td { padding: 10px; border-bottom: 1px solid #eee; }
            .details td:first-child { font-weight: bold; color: #666; }
            .footer { text-align: center; color: #999; font-size: 12px; margin-top: 30px; }
            .btn { background: #C1121F; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🎉 Booking Confirmed!</h1>
                <p>Thank you for booking with Eventra</p>
            </div>
            
            <div class='content'>
                <p>Hi <strong>$user_name</strong>,</p>
                
                <p>Your booking has been confirmed! We're excited to see you at the event.</p>
                
                <div class='ticket-code'>
                    <p style='margin: 0; color: #666; font-size: 14px;'>Your Ticket Code</p>
                    <h2>$ticket_code</h2>
                    <p style='margin: 0; color: #666; font-size: 12px;'>Show this at the venue entrance</p>
                </div>
                
                <div class='details'>
                    <h3 style='color: #C1121F; margin-top: 0;'>Booking Details</h3>
                    <table>
                        <tr>
                            <td>Event:</td>
                            <td>$event_title</td>
                        </tr>
                        <tr>
                            <td>Booking ID:</td>
                            <td>#" . str_pad($booking_id, 6, '0', STR_PAD_LEFT) . "</td>
                        </tr>
                        <tr>
                            <td>Tickets:</td>
                            <td>$quantity</td>
                        </tr>
                        <tr>
                            <td>Total Paid:</td>
                            <td><strong style='color: #DAA520;'>$$total_amount</strong></td>
                        </tr>
                    </table>
                </div>
                
                <center>
                    <a href='http://localhost/event-discovery/pages/booking-confirmation.php?booking_id=$booking_id' class='btn'>
                        View Your Ticket
                    </a>
                </center>
                
                <p style='margin-top: 30px; color: #666; font-size: 14px;'>
                    <strong>Important:</strong> Please bring a valid ID and this confirmation to the event.
                </p>
            </div>
            
            <div class='footer'>
                <p>&copy; 2024 Eventra. All rights reserved.</p>
                <p>This is an automated email. Please do not reply.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Eventra <noreply@eventra.com>" . "\r\n";
    
    // For local development, we'll just log it
    // In production, use mail() or a service like SendGrid/Mailgun
    error_log("Email would be sent to: $to");
    error_log("Subject: $subject");
    
    // Uncomment this for production (requires mail server configured)
    // return mail($to, $subject, $message, $headers);
    
    return true; // For development
}

function sendEventReminderEmail($user_email, $user_name, $event_title, $event_date, $event_time, $venue) {
    // Similar structure for event reminders
    // Can be used with a cron job to send 24h before event
    return true;
}
?>