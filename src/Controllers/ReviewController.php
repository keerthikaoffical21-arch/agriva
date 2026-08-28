<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Models\Review;

class ReviewController {
    public function submit(): void {
        if (!Auth::isLoggedIn() || Auth::role() !== 'customer') {
            Response::error('Only verified customers can submit reviews.', 'வாடிக்கையாளர்கள் மட்டுமே மதிப்பீடு செய்ய முடியும்.', [], 403);
        }

        $user = Auth::user();
        $customerId = $user['customer_profile']['id'] ?? 0;

        $orderId = (int)($_POST['order_id'] ?? 0);
        $farmerId = (int)($_POST['farmer_id'] ?? 0);
        $productId = !empty($_POST['product_id']) ? (int)$_POST['product_id'] : null;
        $rating = (int)($_POST['rating'] ?? 5);
        $commentEn = trim($_POST['comment'] ?? $_POST['comment_en'] ?? 'Great fresh produce directly from farm!');
        $commentTa = trim($_POST['comment_ta'] ?? $commentEn);

        if (!$orderId || !$farmerId) {
            Response::error('Missing order or farmer details.', 'விவரங்கள் முழுமையாக இல்லை.');
        }

        $res = Review::create($orderId, $customerId, $farmerId, $productId, $rating, $commentEn, $commentTa);
        Response::success($res['message_en'], $res['message_ta']);
    }
}
