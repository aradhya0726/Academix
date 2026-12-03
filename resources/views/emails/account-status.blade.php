
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Account Status Update</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">

    <h2>LTU Academics</h2>

    <p>Hello {{ $user->name }},</p>

    @if ($status === 'graduated')
        <h3>Congratulations on Your Graduation!</h3>

        <p>
            We are pleased to inform you that your student status
            at Lumbini Technological University has been updated
            to <strong>Graduated</strong>.
        </p>

        <p>
            Your academic history has been preserved in LTU Academics.
            Thank you for being part of our academic community.
        </p>

    @elseif ($status === 'inactive')
        <h3>Account Deactivation Notice</h3>

        <p>
            Your LTU Academics account has been marked as
            <strong>Inactive</strong>.
        </p>

        <p>
            You may be unable to access certain system features
            while your account remains inactive.
        </p>

        <p>
            Please contact the university administration if you
            believe this change was made in error.
        </p>

    @elseif ($status === 'active')
        <h3>Account Reactivated</h3>

        <p>
            Your LTU Academics account has been successfully
            <strong>Reactivated</strong>.
        </p>

        <p>You can now log in and access the features available to your account.</p>
    @endif

    <p>
        <a href="{{ $loginUrl }}">Visit LTU Academics</a>
    </p>

    <p>
        Regards,<br>
        <strong>LTU Academics Administration</strong><br>
        Lumbini Technological University
    </p>

</body>
</html>
