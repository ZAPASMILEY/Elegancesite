<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\Order;
use App\Models\Setting;
use App\Models\StoreReview;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('Layouts.Admin')]
class OrderManager extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'orders'; // orders | appointments | reviews

    #[Url]
    public string $search = '';

    #[Url]
    public string $orderStatusFilter = 'all';

    #[Url]
    public string $appointmentStatusFilter = 'all';

    #[Url]
    public string $reviewStatusFilter = 'all'; // all | pending | approved | featured

    public ?int $expandedOrderId = null;

    public string $feedbackMessage = '';

    public function updatedSearch(): void
    {
        $this->resetPage('ordersPage');
        $this->resetPage('appointmentsPage');
        $this->resetPage('reviewsPage');
    }

    public function updatedOrderStatusFilter(): void
    {
        $this->resetPage('ordersPage');
    }

    public function updatedAppointmentStatusFilter(): void
    {
        $this->resetPage('appointmentsPage');
    }

    public function updatedReviewStatusFilter(): void
    {
        $this->resetPage('reviewsPage');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['orders', 'appointments', 'reviews'], true)) {
            $this->tab = $tab;
        }
    }

    public function toggleOrderDetails(int $orderId): void
    {
        $this->expandedOrderId = $this->expandedOrderId === $orderId ? null : $orderId;
    }

    public function updateOrderStatus(int $orderId, string $status): void
    {
        $allowed = ['pending', 'confirmed', 'completed', 'cancelled'];
        if (! in_array($status, $allowed, true)) {
            return;
        }

        $order = Order::findOrFail($orderId);
        $order->update(['status' => $status]);

        $this->feedbackMessage = "Statut de la commande {$order->order_number} mis à jour.";
    }

    public function updatePaymentStatus(int $orderId, string $paymentStatus): void
    {
        $allowed = ['pending', 'partial', 'paid', 'refunded'];
        if (! in_array($paymentStatus, $allowed, true)) {
            return;
        }

        $order = Order::findOrFail($orderId);
        $order->update(['payment_status' => $paymentStatus]);

        $this->feedbackMessage = "Paiement de la commande {$order->order_number} mis à jour.";
    }

    public function updateAppointmentStatus(int $appointmentId, string $status): void
    {
        $allowed = ['pending', 'confirmed', 'cancelled'];
        if (! in_array($status, $allowed, true)) {
            return;
        }

        $appointment = Appointment::findOrFail($appointmentId);
        $appointment->update(['status' => $status]);

        $this->feedbackMessage = 'Statut du rendez-vous mis à jour.';
    }

    public function toggleReviewApproval(int $reviewId): void
    {
        $review = StoreReview::findOrFail($reviewId);
        $nextApproved = ! $review->is_approved;

        $review->update([
            'is_approved' => $nextApproved,
            'is_featured' => $nextApproved ? $review->is_featured : false,
        ]);

        $this->feedbackMessage = $nextApproved
            ? "Avis de {$review->author_name} approuvé pour le diaporama."
            : "Avis de {$review->author_name} masqué du diaporama.";
    }

    public function toggleReviewFeatured(int $reviewId): void
    {
        $review = StoreReview::findOrFail($reviewId);
        $nextFeatured = ! $review->is_featured;

        $review->update([
            'is_featured' => $nextFeatured,
            'is_approved' => $nextFeatured ? true : $review->is_approved,
        ]);

        $this->feedbackMessage = $nextFeatured
            ? "Avis de {$review->author_name} mis en avant."
            : "Mise en avant retirée pour {$review->author_name}.";
    }

    public function deleteReview(int $reviewId): void
    {
        $review = StoreReview::findOrFail($reviewId);
        $author = $review->author_name;
        $review->delete();

        $this->feedbackMessage = "Avis de {$author} supprimé.";
    }

    public function render()
    {
        $currency = (string) Setting::get('currency', 'FCFA');
        $term = trim($this->search);

        $ordersQuery = Order::query()
            ->with('items')
            ->latest();

        if ($this->orderStatusFilter !== 'all') {
            $ordersQuery->where('status', $this->orderStatusFilter);
        }

        if ($term !== '') {
            $ordersQuery->where(function ($q) use ($term) {
                $q->where('order_number', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%");
            });
        }

        $appointmentsQuery = Appointment::query()
            ->with('product')
            ->orderBy('appointment_date')
            ->latest('id');

        if ($this->appointmentStatusFilter !== 'all') {
            $appointmentsQuery->where('status', $this->appointmentStatusFilter);
        }

        if ($term !== '') {
            $appointmentsQuery->where(function ($q) use ($term) {
                $q->where('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%");
            });
        }

        $reviewsQuery = StoreReview::query()
            ->orderByDesc('is_featured')
            ->latest();

        if ($this->reviewStatusFilter === 'pending') {
            $reviewsQuery->where('is_approved', false);
        } elseif ($this->reviewStatusFilter === 'approved') {
            $reviewsQuery->where('is_approved', true);
        } elseif ($this->reviewStatusFilter === 'featured') {
            $reviewsQuery->where('is_featured', true);
        }

        if ($term !== '') {
            $reviewsQuery->where(function ($q) use ($term) {
                $q->where('author_name', 'like', "%{$term}%")
                    ->orWhere('comment', 'like', "%{$term}%");
            });
        }

        return view('livewire.admin.order-manager', [
            'orders' => $ordersQuery->paginate(10, ['*'], 'ordersPage'),
            'appointments' => $appointmentsQuery->paginate(10, ['*'], 'appointmentsPage'),
            'reviews' => $reviewsQuery->paginate(10, ['*'], 'reviewsPage'),
            'currency' => $currency,
            'stats' => [
                'orders_count' => Order::count(),
                'pending_orders' => Order::where('status', 'pending')->count(),
                'appointments_count' => Appointment::count(),
                'pending_appointments' => Appointment::where('status', 'pending')->count(),
                'reviews_count' => StoreReview::count(),
                'pending_reviews' => StoreReview::where('is_approved', false)->count(),
            ],
        ]);
    }
}
