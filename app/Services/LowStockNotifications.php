<?php

namespace App\Services;

use App\Mail\RecordActivityMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class LowStockNotifications
{
    public function send(object $item, ?float $previousQuantity, int $actorId): void
    {
        if (! $item->is_active || (float) $item->quantity >= (float) $item->reorder_level
            || ($previousQuantity !== null && $previousQuantity < (float) $item->reorder_level)) {
            return;
        }

        $details = [
            'Notification type' => 'Inventory · Below Minimum Stock',
            'Document number' => $item->sku,
            'Status' => 'Below Minimum Stock',
            'Item' => $item->name,
            'Current stock' => number_format((float) $item->quantity, 2).' '.$item->unit,
            'Minimum stock' => number_format((float) $item->reorder_level, 2).' '.$item->unit,
            'Storage Location' => $item->location ?: 'Not specified',
            'Posted by' => User::find($actorId)?->name ?? 'WIMS',
            'Posted at' => now()->format('M d, Y, h:i A T'),
        ];
        $seen = [];
        foreach (User::where('role', 'inventory')->where('is_active', true)->get() as $recipient) {
            $email = trim((string) $recipient->email);
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seen[strtolower($email)])) {
                continue;
            }
            $seen[strtolower($email)] = true;
            Mail::to($email)->queue(new RecordActivityMail(
                $recipient->name, 'Inventory', 'Below Minimum Stock', $details
            ));
        }
    }
}
