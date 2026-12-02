<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking request received</title>
</head>
<body style="margin:0; padding:0; background:#F5F7FA; font-family: Arial, Helvetica, sans-serif; color:#1f2933;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F0FAFD; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:600px; max-width:600px; background:#ffffff; border-radius:12px; overflow:hidden;">
                    <tr>
                        <td style="background:#043B4D; padding:24px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="vertical-align:middle; padding-right:14px;">
                                        <img src="{{ asset('images/word-of-life-logo.png') }}" width="56" height="56" alt="Word of Life Philippines" style="display:block; border:0; border-radius:8px;">
                                    </td>
                                    <td style="vertical-align:middle;">
                                        <h1 style="margin:0; color:#ffffff; font-size:20px;">Word of Life Camp</h1>
                                        <p style="margin:6px 0 0; color:#75D2EF; font-size:13px;">Booking request confirmation</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 8px; font-size:16px;">Hi {{ $booking->user->first_name ?? 'there' }},</p>
                            <p style="margin:0 0 24px; font-size:14px; color:#4E6C8A; line-height:1.6;">
                                Thanks for your reservation request. We have received it and it is now
                                <strong>pending admin approval</strong>. Here is a summary of what you asked for.
                            </p>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
                                <tr>
                                    <td style="background:#DDF4FB; color:#06647F; font-size:12px; font-weight:bold; letter-spacing:0.06em; text-transform:uppercase; padding:7px 14px; border-radius:999px;">
                                        &#9203; Pending approval
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px; font-size:13px; font-weight:bold; color:#064D62; text-transform:uppercase; letter-spacing:0.05em;">
                                Booking #{{ $booking->id }}
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; font-size:14px;">
                                <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A; width:180px;">Facility</td>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">
                                        {{ $booking->facility->name ?? '—' }}
                                        @if ($booking->facility?->facilityType)
                                            <span style="color:#4E6C8A;">({{ $booking->facility->facilityType->name }})</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A;">Location</td>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">
                                        {{ $booking->facility->address ?? ($booking->facility->location ?? '—') }}
                                        @if ($booking->facility?->map_url)
                                            &nbsp;<a href="{{ $booking->facility->map_url }}" style="color:#087F9F;">View map</a>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A;">Schedule</td>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">
                                        {{ $booking->start_time?->format('M d, Y h:i A') }}
                                        &nbsp;—&nbsp;
                                        {{ $booking->end_time?->format('M d, Y h:i A') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A;">Purpose</td>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">{{ $booking->purpose }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A;">Number of guests</td>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">{{ $booking->guest_count }}</td>
                                </tr>
                                @php
                                    $guestBreakdown = array_filter([
                                        $booking->pwd_count ? $booking->pwd_count.' PWD' : null,
                                        $booking->children_count ? $booking->children_count.' child'.($booking->children_count === 1 ? '' : 'ren') : null,
                                        $booking->senior_count ? $booking->senior_count.' senior'.($booking->senior_count === 1 ? '' : 's') : null,
                                    ]);
                                @endphp
                                @if ($guestBreakdown)
                                    <tr>
                                        <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A;">Guest breakdown</td>
                                        <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">{{ implode(' &middot; ', $guestBreakdown) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A;">Facilitator</td>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">
                                        {{ $booking->facilitator->name ?? 'Not assigned' }}
                                        @if ($booking->facilitator?->specialization)
                                            <span style="color:#4E6C8A;">({{ $booking->facilitator->specialization }})</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A;">Food package</td>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">
                                        @if ($booking->foodPackage)
                                            {{ $booking->foodPackage->name }}
                                            <span style="color:#4E6C8A;">— &#8369;{{ number_format((float) $booking->foodPackage->price_per_head, 2) }} / head</span>
                                        @else
                                            None
                                        @endif
                                    </td>
                                </tr>
                                @if ($booking->foodOptions->isNotEmpty())
                                    <tr>
                                        <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A; vertical-align:top;">Meal choices</td>
                                        <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">
                                            @foreach ($booking->foodOptions as $option)
                                                <div>{{ $option->name }}</div>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endif
                                @if ($booking->allergies)
                                    <tr>
                                        <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A; vertical-align:top;">Food allergies</td>
                                        <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">{{ $booking->allergies }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB; color:#4E6C8A;">Payment method</td>
                                    <td style="padding:10px 0; border-bottom:1px solid #E4E7EB;">{{ $booking->paymentMethod->name ?? 'Not selected' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0; color:#4E6C8A; vertical-align:top;">Activities</td>
                                    <td style="padding:10px 0;">
                                        @forelse ($booking->activities as $activity)
                                            <div>{{ $activity->name }}@if ($activity->price) <span style="color:#4E6C8A;">— &#8369;{{ number_format((float) $activity->price, 2) }}</span>@endif</div>
                                        @empty
                                            None
                                        @endforelse
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:24px 0 0; font-size:13px; color:#4E6C8A; line-height:1.6;">
                                You can track the status of this request any time under
                                <strong>My Bookings</strong>. We will let you know once an administrator
                                reviews it.
                            </p>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 0;">
                                <tr>
                                    <td style="background:#087F9F; border-radius:10px;">
                                        <a href="{{ route('bookings.index') }}" style="display:inline-block; padding:12px 26px; color:#ffffff; font-size:14px; font-weight:bold; text-decoration:none;">
                                            View my bookings
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#F5F7FA; padding:20px 32px; text-align:center; color:#4E6C8A; font-size:12px;">
                            &copy; {{ date('Y') }} Word of Life Camp &amp; Conference Center. This is an automated message, please do not reply.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
