<?php

namespace App\Services;

use App\Mail\RecordActivityMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class RecordEmailNotifications
{
    public function send(string $table, object $record, ?string $previousStatus, User $actor): void
    {
        $module = match ($table) {
            'complaints' => 'Maintenance Complaints',
            'tbl_neigbor_complaint' => 'Homeowner Complaints',
            'job_orders' => 'Job Orders',
            'tbl_monthly_fee' => 'Homeowners Fee',
        };
        $ids = match ($table) {
            'complaints', 'tbl_neigbor_complaint' => [$record->requester_id],
            'job_orders' => [$record->assigned_to, DB::table('complaints')->where('id', $record->complaint_id)->value('requester_id')],
            'tbl_monthly_fee' => [$record->user_id],
        };
        $label = fn ($status) => ucwords(str_replace('_', ' ', $status));
        $details = [
            'Notification type' => $module.' · '.($previousStatus === null ? 'Saved' : 'Status Updated'),
            'Document number' => $record->complaint_no ?? $record->job_no ?? 'FEE-'.$record->id,
            'Status' => $label($record->status),
        ];
        if ($previousStatus !== null) $details['Previous status'] = $label($previousStatus);
        if (isset($record->location)) $details['Location'] = $record->location;
        if ($table === 'tbl_monthly_fee') {
            $details['Billing month'] = substr($record->billing_month, 0, 7);
            $details['Amount'] = number_format((float) $record->amount, 2);
            $details['Due date'] = $record->due_date;
        }
        $details['Posted by'] = $actor->name;
        $details['Posted at'] = now()->format('M d, Y, h:i A T');

        $seen = [];
        foreach (User::whereIn('id', array_filter($ids))->get() as $recipient) {
            $email = trim((string) $recipient->email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seen[strtolower($email)])) continue;
            $seen[strtolower($email)] = true;
            Mail::to($email)->queue(new RecordActivityMail(
                $recipient->name, $module, $previousStatus === null ? 'Saved' : 'Status Updated', $details
            ));
        }
    }
}
