<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Models\Product;
use Agriva\Models\Order;
use Agriva\Models\Settlement;
use Agriva\Models\Review;

class FarmerController {
    public function dashboard(): void {
        $user = Auth::user();
        $farmerId = $user['farmer_profile']['id'] ?? 0;

        $products = Product::getByFarmer($farmerId);
        $orders = Order::getByFarmer($farmerId);
        $settlements = Settlement::getByFarmer($farmerId);
        $reviews = Review::getByFarmer($farmerId);

        Response::render('farmer/dashboard', [
            'products' => $products,
            'orders' => $orders,
            'settlements' => $settlements,
            'reviews' => $reviews,
            'farmer' => $user['farmer_profile']
        ]);
    }

    public function dailyAvailability(): void {
        $user = Auth::user();
        $farmerId = $user['farmer_profile']['id'] ?? 0;
        $products = Product::getByFarmer($farmerId);

        Response::render('farmer/daily-availability', [
            'products' => $products,
            'farmer' => $user['farmer_profile']
        ]);
    }

    public function products(): void {
        $user = Auth::user();
        $farmerId = $user['farmer_profile']['id'] ?? 0;
        $products = Product::getByFarmer($farmerId);
        $categories = Product::getCategories();

        Response::render('farmer/products', [
            'products' => $products,
            'categories' => $categories,
            'farmer' => $user['farmer_profile']
        ]);
    }

    public function orders(): void {
        $user = Auth::user();
        $farmerId = $user['farmer_profile']['id'] ?? 0;
        $orders = Order::getByFarmer($farmerId);

        Response::render('farmer/orders', [
            'orders' => $orders,
            'farmer' => $user['farmer_profile']
        ]);
    }

    public function settlements(): void {
        $user = Auth::user();
        $farmerId = $user['farmer_profile']['id'] ?? 0;
        $settlements = Settlement::getByFarmer($farmerId);

        Response::render('farmer/settlements', [
            'settlements' => $settlements,
            'farmer' => $user['farmer_profile']
        ]);
    }
}
