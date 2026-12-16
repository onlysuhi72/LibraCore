<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $isOverdue ? 'Overdue book reminder' : 'Book due soon' }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f5f3ee; font-family: Arial, Helvetica, sans-serif; color: #272727;">
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0; color: transparent;">
        {{ $isOverdue ? 'Please return' : 'Your book is due in 2 days:' }} {{ $bookTitle }}.
    </div>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width: 100%; background-color: #f5f3ee;">
        <tr>
            <td align="center" style="padding: 40px 16px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width: 100%; max-width: 560px; background-color: #ffffff; border: 1px solid #e8e3da; border-radius: 16px;">
                    <tr>
                        <td align="center" style="padding: 32px 32px 24px; border-bottom: 1px solid #eeeae3;">
                            <img src="{{ asset('images/libracore-logo.png') }}" width="150" alt="LibraCore" style="display: block; width: 150px; max-width: 100%; height: auto; border: 0;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 32px 32px 36px;">
                            <p style="margin: 0 0 12px; color: #8a6234; font-size: 12px; font-weight: 700; letter-spacing: 1.6px; text-align: center; text-transform: uppercase;">
                                {{ $isOverdue ? 'Return reminder' : 'Due date reminder' }}
                            </p>
                            <h1 style="margin: 0 0 16px; color: #272727; font-size: 26px; font-weight: 700; line-height: 1.3; text-align: center;">
                                {{ $isOverdue ? 'Your book is overdue' : 'Your book is due in 2 days' }}
                            </h1>
                            <p style="margin: 0 0 24px; color: #625f59; font-size: 16px; line-height: 1.6; text-align: center;">
                                Hello {{ $borrowerName }}, {{ $isOverdue ? 'please return this book as soon as possible.' : 'please return or renew this book by its due date.' }}
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 24px; background-color: #f5f3ee; border: 1px solid #e8e3da; border-radius: 12px;">
                                <tr>
                                    <td style="padding: 18px 20px;">
                                        <p style="margin: 0 0 6px; color: #77736b; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">Book</p>
                                        <p style="margin: 0 0 16px; color: #272727; font-size: 17px; font-weight: 700; line-height: 1.4;">{{ $bookTitle }}</p>
                                        <p style="margin: 0 0 6px; color: #77736b; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">Due date</p>
                                        <p style="margin: 0; color: #272727; font-size: 16px; font-weight: 700;">{{ $dueDate->format('F j, Y') }}</p>
                                    </td>
                                </tr>
                            </table>

                            @if ($isOverdue)
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 24px; border-left: 4px solid #b77936; background-color: #faf9f6;">
                                    <tr>
                                        <td style="padding: 14px 16px; color: #625f59; font-size: 14px; line-height: 1.6;">
                                            <strong style="color: #272727;">{{ $daysOverdue }} overdue day(s)</strong><br>
                                            Estimated fine so far: <strong style="color: #272727;">₱{{ number_format($estimatedFine, 2) }}</strong>
                                            (₱{{ number_format($finePerDay, 2) }} per chargeable day; {{ $gracePeriodDays }} grace day(s)).
                                            The final fine is assessed when the book is returned.
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <table role="presentation" align="center" cellspacing="0" cellpadding="0" border="0" style="margin: 0 auto 24px;">
                                <tr>
                                    <td align="center" style="border-radius: 8px; background-color: #8a6234;">
                                        <a href="{{ $borrowingsUrl }}" style="display: inline-block; padding: 14px 24px; border: 1px solid #8a6234; border-radius: 8px; color: #ffffff; font-size: 15px; font-weight: 700; text-decoration: none;">View my borrowings</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 0; color: #625f59; font-size: 14px; line-height: 1.6; text-align: center;">
                                {{ $isOverdue ? 'Returning it promptly can help avoid additional fines.' : 'Thank you for taking care of your library books.' }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 20px 32px; background-color: #faf9f6; border-top: 1px solid #eeeae3; border-radius: 0 0 16px 16px;">
                            <p style="margin: 0; color: #77736b; font-size: 12px; line-height: 1.6; text-align: center;">LibraCore Library Management System</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
