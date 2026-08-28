<?php
namespace Agriva\Core;

class I18n {
    public static function t(string $en, string $ta): string {
        return Session::getLang() === 'ta' ? $ta : $en;
    }

    public static function formatCurrency(float|int $amount): string {
        return '₹' . number_format($amount, 2);
    }

    public static function formatOrderStatus(string $status): array {
        $statuses = [
            'placed' => ['en' => 'Order Placed', 'ta' => 'ஆர்டர் செய்யப்பட்டது', 'badge' => 'badge-info'],
            'confirmed' => ['en' => 'Confirmed by Farmer', 'ta' => 'விவசாயி உறுதி செய்தார்', 'badge' => 'badge-primary'],
            'ready_for_dispatch' => ['en' => 'Packed & Ready', 'ta' => 'பேக் செய்யப்பட்டு தயாராக உள்ளது', 'badge' => 'badge-warning'],
            'out_for_delivery' => ['en' => 'Out for Delivery', 'ta' => 'டெலிவரிக்கு புறப்பட்டது', 'badge' => 'badge-warning'],
            'ready_for_pickup' => ['en' => 'Ready for Farm Pickup', 'ta' => 'பண்ணை பிக்கப்பிற்கு தயார்', 'badge' => 'badge-success'],
            'completed' => ['en' => 'Delivered / Completed', 'ta' => 'டெலிவரி முடிந்தது', 'badge' => 'badge-success'],
            'cancelled' => ['en' => 'Cancelled', 'ta' => 'ரத்து செய்யப்பட்டது', 'badge' => 'badge-danger'],
        ];

        return $statuses[$status] ?? ['en' => ucfirst($status), 'ta' => ucfirst($status), 'badge' => 'badge-secondary'];
    }

    public static function formatDeliveryStatus(string $status): array {
        $statuses = [
            'searching_partner' => ['en' => 'Finding Delivery Partner', 'ta' => 'டெலிவரி கூட்டாளரைத் தேடுகிறது', 'class' => 'status-searching'],
            'assigned' => ['en' => 'Partner Assigned', 'ta' => 'கூட்டாளர் ஒதுக்கப்பட்டார்', 'class' => 'status-assigned'],
            'partner_accepted' => ['en' => 'Partner Accepted', 'ta' => 'கூட்டாளர் ஏற்றுக்கொண்டார்', 'class' => 'status-accepted'],
            'going_to_farm' => ['en' => 'Heading to Farm', 'ta' => 'பண்ணைக்கு செல்கிறார்', 'class' => 'status-transit'],
            'picked_up_from_farm' => ['en' => 'Picked Up from Farm', 'ta' => 'பண்ணையிலிருந்து பெறப்பட்டது', 'class' => 'status-picked'],
            'out_for_delivery' => ['en' => 'Out for Delivery', 'ta' => 'டெலிவரிக்கு புறப்பட்டது', 'class' => 'status-out'],
            'delivered' => ['en' => 'Delivered Successfully', 'ta' => 'வெற்றிகரமாக டெலிவரி செய்யப்பட்டது', 'class' => 'status-delivered'],
            'failed' => ['en' => 'Delivery Failed', 'ta' => 'டெலிவரி தோல்வியடைந்தது', 'class' => 'status-failed'],
            'cancelled' => ['en' => 'Cancelled', 'ta' => 'ரத்து செய்யப்பட்டது', 'class' => 'status-cancelled'],
        ];

        return $statuses[$status] ?? ['en' => ucfirst($status), 'ta' => ucfirst($status), 'class' => 'status-default'];
    }
}
