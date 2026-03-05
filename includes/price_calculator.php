<?php
/**
 * Smart Price Calculator for MehndiMaster
 */

class PriceCalculator {
    
    /**
     * Calculate estimated price for a booking
     */
    public static function calculatePrice($artist_id, $number_of_people, $design_type, $duration_hours) {
        global $conn;

        $base_rate = 200;
        $hourly_rate = 500;
        
        $design_charges = [
            'simple' => 1000,
            'bridal' => 3000,
            'heavy' => 5000,
            'custom' => 4000
        ];

        $base_price = 5000;
        $people_charge = $number_of_people * $base_rate;
        $duration_charge = $duration_hours * $hourly_rate;
        $design_complexity = $design_charges[$design_type] ?? 2000;

        $subtotal = $base_price + $people_charge + $duration_charge + $design_complexity;
        $discount = ($subtotal * 10) / 100;
        $final_price = $subtotal - $discount;

        return [
            'success' => true,
            'base_price' => $base_price,
            'people_charge' => $people_charge,
            'duration_charge' => $duration_charge,
            'design_complexity' => $design_complexity,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'final_price' => round($final_price, 2)
        ];
    }

    /**
     * Check if date is available for booking
     */
    public static function checkAvailability($artist_id, $event_date) {
        global $conn;
        
        if (strtotime($event_date) < strtotime('today')) {
            return ['available' => false, 'reason' => 'Cannot book past dates'];
        }

        $result = $conn->query("SELECT * FROM availability WHERE artist_id = $artist_id AND available_date = '$event_date'");
        
        if ($result && $result->num_rows > 0) {
            $avail = $result->fetch_assoc();
            if ($avail['booked_slots'] >= $avail['max_slots']) {
                return ['available' => false, 'reason' => 'Maximum bookings reached'];
            }
        }

        return ['available' => true, 'reason' => 'Date available'];
    }

    /**
     * Get recommendation score for an artist
     * Score = (Rating × 40%) + (Bookings × 30%) + (Experience × 20%) + (Reviews × 10%)
     */
    public static function getRecommendationScore($artist_id) {
        global $conn;

        $artist = $conn->query("SELECT * FROM artist_profiles WHERE artist_id = $artist_id");
        
        if (!$artist || $artist->num_rows === 0) {
            return 0;
        }

        $artist = $artist->fetch_assoc();

        // Calculate components
        $rating_score = ($artist['rating'] / 5) * 40;
        $bookings_score = min(($artist['total_bookings'] / 50) * 30, 30);
        $experience_score = min(($artist['experience_years'] / 10) * 20, 20);
        $reviews_score = min(($artist['total_reviews'] / 20) * 10, 10);

        $total_score = $rating_score + $bookings_score + $experience_score + $reviews_score;
        
        return round($total_score, 2);
    }
}
?>