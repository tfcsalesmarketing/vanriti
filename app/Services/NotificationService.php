<?php

namespace App\Services;

use App\Jobs\GenerateOrderInvoicePdf;
use App\Jobs\SendWhatsAppOrderConfirmation;
use App\Jobs\SendWhatsAppOrderStatusNotification;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Notifications\AdminAlert;
use App\Notifications\OrderStatusNotification;
use App\Notifications\RefundStatusNotification;
use App\Notifications\ReturnStatusNotification;

class NotificationService
{
    public function orderStatusChanged(Order $order, string $status): void
    {
        if ($order->user) {
            $order->user->notify(new OrderStatusNotification($order, $status));
        }

        if (strtolower($status) === 'delivered') {
            GenerateOrderInvoicePdf::dispatchSync($order);
            SendWhatsAppOrderStatusNotification::dispatchSync($order, $status);
        } elseif (in_array(strtolower($status), ['shipped', 'out_for_delivery'], true)) {
            SendWhatsAppOrderStatusNotification::dispatchSync($order, $status);
        }
    }

    public function orderPlaced(Order $order): void
    {
        $this->orderStatusChanged($order, 'pending');

        // Only send WhatsApp order confirmation once the order is actually confirmed:
        // - Prepaid orders wait for paymentSuccessful()
        // - Unconfirmed COD orders wait until the customer confirms COD via WhatsApp
        if (! in_array($order->payment_method, ['razorpay', 'cod', 'partial_cod'], true) || $order->order_status === 'confirmed') {
            SendWhatsAppOrderConfirmation::dispatchSync($order);
        }
    }

    public function paymentSuccessful(Order $order): void
    {
        $this->orderStatusChanged($order, 'payment_confirmed');

        SendWhatsAppOrderConfirmation::dispatchSync($order);
    }

    public function paymentFailed(Order $order): void
    {
        $this->orderStatusChanged($order, 'payment_failed');
    }

    public function returnRequested(ReturnRequest $returnRequest): void
    {
        $returnRequest->user->notify(new ReturnStatusNotification($returnRequest));
    }

    public function returnStatusChanged(ReturnRequest $returnRequest, string $status): void
    {
        $returnRequest->user->notify(new ReturnStatusNotification($returnRequest, $status));
    }

    public function refundStatusChanged(Refund $refund): void
    {
        $refund->user->notify(new RefundStatusNotification($refund));
    }

    public function notifyAdmins(string $title, string $message, array $channels = ['database']): void
    {
        foreach (Admin::where('status', 'active')->get() as $admin) {
            $admin->notify(new AdminAlert($title, $message));
        }
    }
}
