<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreReview;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('Layouts.Admin')]
class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.admin.dashboard', [
            'categoriesCount' => Category::count(),
            'activeCategoriesCount' => Category::where('is_active', true)->count(),
            'productsCount' => Product::count(),
            'featuredProductsCount' => Product::where('is_featured', true)->count(),
            'recentProducts' => Product::with('category')->latest()->take(6)->get(),
            'ordersCount' => Order::count(),
            'pendingOrdersCount' => Order::where('status', 'pending')->count(),
            'appointmentsCount' => Appointment::count(),
            'pendingReviewsCount' => StoreReview::where('is_approved', false)->count(),
        ]);
    }
}
