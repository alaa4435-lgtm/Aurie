{{--
    The Aurie wordmark at the top of the card, loaded from a public web address (never attached, so Gmail shows
    it in the email and not as an attachment). The address is MAIL_LOGO_URL when set (needed while the site only
    runs on this computer, as Gmail cannot reach localhost), otherwise the site's own public/images/email-logo.png.
--}}
<div class="email-logo" align="center" style="text-align: center;"><img src="{{ config('mail.logo_url') ?: asset('images/email-logo.png') }}" class="logo" width="140" height="54" alt="Aurie" style="display: inline-block; width: 140px; max-width: 140px; height: auto; border: 0;" data-email-logo></div>
