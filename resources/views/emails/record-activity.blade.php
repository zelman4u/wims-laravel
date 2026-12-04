<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $module }} · {{ $activity }}</title></head>
<body style="margin:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#102438;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding:28px 16px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;margin:auto;background:#ffffff;border:1px solid #dce5ee;border-radius:12px;overflow:hidden;">
<tr><td style="padding:24px;background:#145532;color:#ffffff;">
<div style="font-size:12px;letter-spacing:1px;color:#c8dfd2;font-weight:bold;">EMAIL NOTIFICATION</div>
<div style="font-size:23px;font-weight:bold;margin:6px 0;">WIMS</div>
<div style="font-size:14px;">{{ $module }} · {{ $activity }}</div>
</td></tr>
<tr><td style="padding:24px;">
<p style="font-size:14px;margin:0 0 16px;">Hello {{ $recipientName }},</p>
<h1 style="font-size:20px;margin:0 0 12px;">{{ $module }} · {{ $activity }}</h1>
@if ($activity === 'Below Minimum Stock')
<p style="font-size:14px;line-height:1.7;margin:0 0 20px;">{{ $details['Item'] }} ({{ $details['Document number'] }}) is below its minimum stock level. Please review the inventory and arrange replenishment.</p>
@else
<p style="font-size:14px;line-height:1.7;margin:0 0 20px;">Document {{ $details['Document number'] }} {{ $activity === 'Saved' ? 'has been saved' : 'has an updated status' }}. Its current status is {{ $details['Status'] }}.</p>
@endif
<table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #dce5ee;border-radius:8px;font-size:14px;">
@foreach ($details as $label => $value)
<tr><td style="padding:9px 12px;border-bottom:1px solid #dce5ee;color:#58708c;width:40%;vertical-align:top;">{{ $label }}</td><td style="padding:9px 12px;border-bottom:1px solid #dce5ee;font-weight:bold;overflow-wrap:anywhere;">{{ $value }}</td></tr>
@endforeach
</table>
<p style="font-size:12px;color:#58708c;margin:24px 0 0;">This is an automated WIMS notification. Please do not reply to this email. No document link is included.</p>
</td></tr></table>
</td></tr></table>
</body></html>
